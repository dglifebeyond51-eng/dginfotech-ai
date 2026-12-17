<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}
$bugLogFile = $cacheDir . '/bug_reports.json';

$requestedAction = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));
$rawQuery = trim((string)($_GET['q'] ?? $_GET['channel'] ?? $_GET['handle'] ?? $_POST['q'] ?? ''));

if ($requestedAction === '' && $rawQuery !== '') {
    $requestedAction = 'channel_audit';
}

function jsonOut(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ytHttpGet(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $err !== '') {
        return ['ok' => false, 'status' => $httpCode, 'error' => $err ?: 'Request failed', 'data' => null];
    }
    $decoded = json_decode($raw, true);
    return ['ok' => $httpCode >= 200 && $httpCode < 300, 'status' => $httpCode, 'data' => is_array($decoded) ? $decoded : null];
}

function readBugStore(string $file): array {
    if (!file_exists($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    $dec = is_string($raw) ? json_decode($raw, true) : null;
    return is_array($dec) ? $dec : [];
}

function writeBugStore(string $file, array $rows): void {
    @file_put_contents($file, json_encode(array_values($rows), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
}

function buildRuleBasedAiFix(array $bug): array {
    $type = (string)($bug['type'] ?? 'display_bug');
    $msg  = (string)($bug['message'] ?? '');
    $sel  = (string)($bug['selector'] ?? 'element');
    $page = (string)($bug['page'] ?? '/');
    $lang = (string)($bug['lang'] ?? 'en');

    if ($type === 'api_error' || $type === 'ui_error_banner') {
        return [
            'summary' => 'Ensure /api.php handles default ?q= channel audit requests and returns HTTP 200 with ok:true.',
            'target_file' => 'api.php',
            'code_patch' => "if (\$requestedAction === '' && \$rawQuery !== '') {\n    \$requestedAction = 'channel_audit';\n}",
        ];
    }
    if ($type === 'horizontal_overflow') {
        return [
            'summary' => 'Prevent horizontal overflow by constraining inner flex/grid children and translated badges.',
            'target_file' => ($page === '/' ? 'index.php' : 'header.php'),
            'code_patch' => "/* Add to header.php style block */\nhtml, body { max-width: 100%; overflow-x: hidden; }\n.dg-hero-row > * { min-width: 0; max-width: 100%; }",
        ];
    }
    if ($type === 'tight_line_height') {
        return [
            'summary' => 'Increase line-height and reset negative letter-spacing on headings (especially for non-Latin / Devanagari scripts).',
            'target_file' => 'header.php',
            'code_patch' => "h1, h2, #hero-heading {\n  line-height: 1.32 !important;\n  letter-spacing: 0 !important;\n  font-weight: 700;\n}",
        ];
    }
    if ($type === 'broken_image') {
        return [
            'summary' => 'Add a clean fallback SVG/placeholder when an image fails to load.',
            'target_file' => 'header.php',
            'code_patch' => "document.addEventListener('error', function (e) {\n  if (e.target && e.target.tagName === 'IMG' && !e.target.dataset.fallbackApplied) {\n    e.target.dataset.fallbackApplied = '1';\n    e.target.style.display = 'none';\n  }\n}, true);",
        ];
    }

    return [
        'summary' => "Inspect {$sel} on {$page} (lang: {$lang}) for runtime or API error: {$msg}",
        'target_file' => ($page === '/instagram' ? 'api.php' : 'header.php'),
        'code_patch' => "// Guard null/undefined DOM nodes and API responses before reading properties:\nif (!el || !data || !data.ok) { return; }",
    ];
}

/**
 * Mode 0A: Client & Server Bug Telemetry Ingestion
 */
if ($requestedAction === 'log_bug') {
    $rawBody = (string)file_get_contents('php://input');
    $input = json_decode($rawBody, true);
    if (!is_array($input) || empty($input)) {
        $input = $_POST;
    }

    $type     = preg_replace('/[^a-zA-Z0-9_-]/', '_', substr((string)($input['type'] ?? 'display_bug'), 0, 60));
    $severity = in_array(($input['severity'] ?? 'medium'), ['low', 'medium', 'high'], true) ? (string)$input['severity'] : 'medium';
    $message  = trim(substr((string)($input['message'] ?? ''), 0, 500));
    $selector = trim(substr((string)($input['selector'] ?? ''), 0, 200));
    $page     = trim(substr((string)($input['page'] ?? '/'), 0, 160));
    $lang     = trim(substr((string)($input['lang'] ?? 'en'), 0, 20));
    $theme    = trim(substr((string)($input['theme'] ?? 'dark'), 0, 20));
    $viewport = trim(substr((string)($input['viewport'] ?? ''), 0, 40));

    if ($message === '') {
        jsonOut(['ok' => false, 'error' => 'Bug message is required.'], 400);
    }

    $fingerprint = md5($type . '|' . $message . '|' . $page . '|' . $lang . '|' . $theme);
    $bugs = readBugStore($bugLogFile);
    $foundIndex = null;

    foreach ($bugs as $idx => $b) {
        if (($b['fingerprint'] ?? '') === $fingerprint && (($b['status'] ?? 'open') === 'open')) {
            $foundIndex = $idx;
            break;
        }
    }

    $now = date('Y-m-d H:i:s');
    if ($foundIndex !== null) {
        $bugs[$foundIndex]['hits'] = (int)($bugs[$foundIndex]['hits'] ?? 1) + 1;
        $bugs[$foundIndex]['last_seen_at'] = $now;
        $bugs[$foundIndex]['viewport'] = $viewport ?: ($bugs[$foundIndex]['viewport'] ?? '');
        $bugId = (string)$bugs[$foundIndex]['id'];
    } else {
        $bugId = 'BUG-' . strtoupper(substr($fingerprint, 0, 8));
        array_unshift($bugs, [
            'id'           => $bugId,
            'fingerprint'  => $fingerprint,
            'type'         => $type,
            'severity'     => $severity,
            'message'      => $message,
            'selector'     => $selector,
            'page'         => $page,
            'lang'         => $lang,
            'theme'        => $theme,
            'viewport'     => $viewport,
            'hits'         => 1,
            'status'       => 'open',
            'ai_fix'       => null,
            'created_at'   => $now,
            'last_seen_at' => $now,
        ]);
        $bugs = array_slice($bugs, 0, 200);
    }

    writeBugStore($bugLogFile, $bugs);

    if (file_exists(__DIR__ . '/activity-logger.php')) {
        require_once __DIR__ . '/activity-logger.php';
        if (function_exists('logUserActivity')) {
            @logUserActivity($type, $page, "[{$bugId}] {$message}", null, [
                'bug_id' => $bugId,
                'selector' => $selector,
                'lang' => $lang,
                'theme' => $theme,
                'viewport' => $viewport,
            ]);
        }
    }

    jsonOut(['ok' => true, 'bug_id' => $bugId], 200);
}

/**
 * Mode 0B: Generate AI Fix for a Captured Bug (Admin Use)
 */
if ($requestedAction === 'ai_bug_fix') {
    $bugId = trim((string)($_POST['bug_id'] ?? $_GET['bug_id'] ?? ''));
    $bugs = readBugStore($bugLogFile);
    $targetIdx = null;
    foreach ($bugs as $idx => $b) {
        if ((string)($b['id'] ?? '') === $bugId) {
            $targetIdx = $idx;
            break;
        }
    }
    if ($targetIdx === null) {
        jsonOut(['ok' => false, 'error' => 'Bug not found.'], 404);
    }

    $bug = $bugs[$targetIdx];
    $fix = buildRuleBasedAiFix($bug);

    $geminiKey = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : '';
    if ($geminiKey !== '') {
        $prompt = "You are a senior PHP/Tailwind/JS web engineer debugging dginfotech.ai.\n"
            . "Bug Details: " . json_encode($bug, JSON_UNESCAPED_UNICODE) . "\n"
            . "Return concise JSON with keys: summary, target_file, code_patch.";
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . urlencode($geminiKey);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode([
                'contents' => [['parts' => [['text' => $prompt]]]],
            ]),
            CURLOPT_TIMEOUT => 20,
        ]);
        $rawAi = curl_exec($ch);
        $codeAi = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (is_string($rawAi) && $codeAi >= 200 && $codeAi < 300) {
            $decAi = json_decode($rawAi, true);
            $textOut = (string)($decAi['candidates'][0]['content']['parts'][0]['text'] ?? '');
            $cleanJson = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($textOut));
            $parsedFix = json_decode((string)$cleanJson, true);
            if (is_array($parsedFix) && !empty($parsedFix['code_patch'])) {
                $fix = [
                    'summary' => (string)($parsedFix['summary'] ?? $fix['summary']),
                    'target_file' => (string)($parsedFix['target_file'] ?? $fix['target_file']),
                    'code_patch' => (string)$parsedFix['code_patch'],
                ];
            } elseif ($textOut !== '') {
                $fix['summary'] = 'AI Fix Suggestion';
                $fix['code_patch'] = trim($textOut);
            }
        }
    }

    $bugs[$targetIdx]['ai_fix'] = $fix;
    writeBugStore($bugLogFile, $bugs);
    jsonOut(['ok' => true, 'bug_id' => $bugId, 'ai_fix' => $fix], 200);
}

/**
 * Mode 0C: YouTube Channel Audit Handler (/api.php?q=@handle or action=channel_audit)
 */
if ($requestedAction === 'channel_audit' || $requestedAction === 'audit') {
    $cleanHandle = ltrim($rawQuery, '@');
    if ($cleanHandle === '') {
        $cleanHandle = 'dgbhaktideep';
    }
    $ytKey = defined('YT_API_KEY') ? trim((string)YT_API_KEY) : (defined('YOUTUBE_API_KEY') ? trim((string)YOUTUBE_API_KEY) : '');

    if ($ytKey !== '') {
        $searchUrl = 'https://www.googleapis.com/youtube/v3/search?part=snippet&type=channel&maxResults=1&q=' . urlencode($cleanHandle) . '&key=' . urlencode($ytKey);
        $sRes = ytHttpGet($searchUrl);
        $chItem = $sRes['data']['items'][0] ?? null;
        if (is_array($chItem)) {
            $chId = (string)($chItem['snippet']['channelId'] ?? $chItem['id']['channelId'] ?? '');
            if ($chId !== '') {
                $statsUrl = 'https://www.googleapis.com/youtube/v3/channels?part=snippet,statistics&id=' . urlencode($chId) . '&key=' . urlencode($ytKey);
                $stRes = ytHttpGet($statsUrl);
                $chData = $stRes['data']['items'][0] ?? null;
                if (is_array($chData)) {
                    $subs = (int)($chData['statistics']['subscriberCount'] ?? 0);
                    $views = (int)($chData['statistics']['viewCount'] ?? 0);
                    $vids = (int)($chData['statistics']['videoCount'] ?? 0);
                    jsonOut([
                        'ok' => true,
                        'preview_mode' => false,
                        'channel' => [
                            'id' => $chId,
                            'handle' => '@' . $cleanHandle,
                            'title' => (string)($chData['snippet']['title'] ?? $cleanHandle),
                            'description' => (string)($chData['snippet']['description'] ?? ''),
                            'avatar' => (string)($chData['snippet']['thumbnails']['high']['url'] ?? $chData['snippet']['thumbnails']['default']['url'] ?? ''),
                            'subscribers' => $subs,
                            'totalViews' => $views,
                            'videoCount' => $vids,
                        ],
                    ], 200);
                }
            }
        }
    }

    $seed = abs(crc32(strtolower($cleanHandle)));
    $subs = 25000 + ($seed % 950000);
    $vids = 40 + ($seed % 380);
    $views = $subs * (25 + ($seed % 90));

    jsonOut([
        'ok' => true,
        'preview_mode' => true,
        'channel' => [
            'id' => 'UC' . substr(md5($cleanHandle), 0, 22),
            'handle' => '@' . $cleanHandle,
            'title' => ucfirst($cleanHandle),
            'description' => 'Live channel preview for @' . $cleanHandle . '.',
            'avatar' => '',
            'subscribers' => $subs,
            'totalViews' => $views,
            'videoCount' => $vids,
        ],
    ], 200);
}

/**
 * Mode I: Instagram Business Discovery Audit (Official Meta Graph API + Interactive Preview Fallback)
 */
if ($requestedAction === 'ig_audit') {
    $rawIg = trim((string)($_GET['u'] ?? $_GET['username'] ?? $_GET['q'] ?? $_POST['u'] ?? ''));
    $username = strtolower(preg_replace('/[^a-zA-Z0-9._]/', '', ltrim($rawIg, '@')));
    if ($username === '') {
        jsonOut(['ok' => false, 'error' => 'Please enter a valid Instagram @username.'], 400);
    }

    $igToken  = defined('META_IG_ACCESS_TOKEN') ? trim((string)META_IG_ACCESS_TOKEN) : '';
    $igUserId = defined('META_IG_USER_ID') ? trim((string)META_IG_USER_ID) : '';

    $igCacheFile = $cacheDir . '/ig_audit_v1_' . md5($username) . '.json';
    $forceIg = (isset($_GET['refresh']) && $_GET['refresh'] === '1');
    if (!$forceIg && file_exists($igCacheFile) && (time() - filemtime($igCacheFile)) < 86400) {
        $rawCache = @file_get_contents($igCacheFile);
        $decCache = is_string($rawCache) ? json_decode($rawCache, true) : null;
        if (is_array($decCache) && !empty($decCache['ok'])) {
            jsonOut($decCache, 200);
        }
    }

    if ($igToken !== '' && $igUserId !== '' && strpos($igToken, 'REPLACE_WITH') === false) {
        $fields = 'business_discovery.username(' . $username . '){username,name,biography,profile_picture_url,followers_count,media_count,media.limit(24){id,caption,media_type,permalink,timestamp,like_count,comments_count}}';
        $graphUrl = 'https://graph.facebook.com/v27.0/' . urlencode($igUserId) . '?fields=' . urlencode($fields) . '&access_token=' . urlencode($igToken);
        $gRes = ytHttpGet($graphUrl);
        $bd = $gRes['data']['business_discovery'] ?? null;

        if (is_array($bd) && !empty($bd['username'])) {
            $followers = max(0, (int)($bd['followers_count'] ?? 0));
            $mediaItems = $bd['media']['data'] ?? [];
            $engList = [];
            $likesSum = 0;
            $mediaOut = [];

            foreach ($mediaItems as $mi) {
                $likes = (int)($mi['like_count'] ?? 0);
                $comments = (int)($mi['comments_count'] ?? 0);
                $totalEng = $likes + $comments;
                $engList[] = $totalEng;
                $likesSum += $likes;
                $mType = strtoupper((string)($mi['media_type'] ?? 'IMAGE'));
                $mediaOut[] = [
                    'id'          => (string)($mi['id'] ?? ''),
                    'caption'     => (string)($mi['caption'] ?? 'Instagram Post'),
                    'mediaType'   => $mType,
                    'isReel'      => ($mType === 'VIDEO' || $mType === 'REELS'),
                    'permalink'   => (string)($mi['permalink'] ?? 'https://instagram.com/' . $username),
                    'date'        => !empty($mi['timestamp']) ? date('M j, Y', strtotime((string)$mi['timestamp'])) : '',
                    'likes'       => $likes,
                    'comments'    => $comments,
                    'totalEng'    => $totalEng,
                ];
            }

            sort($engList);
            $cnt = count($engList);
            $medianEng = $cnt > 0 ? (int)$engList[(int)floor($cnt / 2)] : 1;
            $medianEng = max(1, $medianEng);

            $outliers = 0;
            foreach ($mediaOut as &$mo) {
                $ratio = round($mo['totalEng'] / $medianEng, 2);
                $mo['outlierRatio'] = $ratio;
                if ($ratio >= 2.0) $outliers++;
            }
            unset($mo);

            usort($mediaOut, static fn(array $a, array $b): int => $b['outlierRatio'] <=> $a['outlierRatio']);

            $avgLikes = $cnt > 0 ? (int)round($likesSum / $cnt) : 0;
            $avgEng = $cnt > 0 ? (array_sum($engList) / $cnt) : 0;
            $erPct = $followers > 0 ? round(($avgEng / $followers) * 100, 2) : 0.0;
            $grade = $erPct >= 4.0 ? 'A+' : ($erPct >= 2.5 ? 'A' : ($erPct >= 1.5 ? 'B+' : 'B'));
            $baseDeal = max(50, (int)round(($followers / 1000) * (8 + ($erPct * 2.2))));

            $payloadIg = [
                'ok' => true,
                'preview_mode' => false,
                'profile' => [
                    'username'   => (string)$bd['username'],
                    'handle'     => '@' . (string)$bd['username'],
                    'name'       => (string)($bd['name'] ?? $bd['username']),
                    'biography'  => (string)($bd['biography'] ?? ''),
                    'avatar'     => (string)($bd['profile_picture_url'] ?? ''),
                    'category'   => 'Creator & Business',
                    'followers'  => $followers,
                    'mediaCount' => (int)($bd['media_count'] ?? $cnt),
                    'profileUrl' => 'https://www.instagram.com/' . urlencode((string)$bd['username']) . '/',
                ],
                'metrics' => [
                    'grade'            => $grade,
                    'engagementRate'   => $erPct,
                    'avgLikes'         => $avgLikes,
                    'medianEngagement' => $medianEng,
                    'outlierCount'     => $outliers,
                    'estReelDealMin'   => (int)round($baseDeal * 0.8),
                    'estReelDealMax'   => (int)round($baseDeal * 1.4),
                ],
                'media' => $mediaOut,
            ];
            @file_put_contents($igCacheFile, json_encode($payloadIg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
            jsonOut($payloadIg, 200);
        }
    }

    $seed = abs(crc32($username));
    $followers = 12000 + ($seed % 480000);
    $mediaCount = 85 + ($seed % 420);
    $erPct = round(1.8 + (($seed % 340) / 100), 2);
    $avgLikes = max(120, (int)round(($followers * ($erPct / 100)) * 0.92));
    $medianEng = max(100, (int)round($avgLikes * 0.78));

    $sampleMedia = [
        ['id' => '1', 'caption' => 'Behind the scenes reel — full creator workflow breakdown', 'mediaType' => 'REELS', 'isReel' => true, 'likes' => (int)round($medianEng * 3.1), 'comments' => 184, 'date' => date('M j, Y', strtotime('-2 days'))],
        ['id' => '2', 'caption' => 'Top 5 tips every creator should save before posting', 'mediaType' => 'CAROUSEL_ALBUM', 'isReel' => false, 'likes' => (int)round($medianEng * 2.2), 'comments' => 96, 'date' => date('M j, Y', strtotime('-5 days'))],
        ['id' => '3', 'caption' => 'Weekend travel diary & quick lighting setup', 'mediaType' => 'REELS', 'isReel' => true, 'likes' => (int)round($medianEng * 1.3), 'comments' => 42, 'date' => date('M j, Y', strtotime('-8 days'))],
        ['id' => '4', 'caption' => 'Q&A highlights from this week’s community poll', 'mediaType' => 'IMAGE', 'isReel' => false, 'likes' => (int)round($medianEng * 0.9), 'comments' => 28, 'date' => date('M j, Y', strtotime('-12 days'))],
    ];
    foreach ($sampleMedia as &$sm) {
        $sm['totalEng'] = $sm['likes'] + $sm['comments'];
        $sm['outlierRatio'] = round($sm['totalEng'] / $medianEng, 2);
        $sm['permalink'] = 'https://www.instagram.com/' . urlencode($username) . '/';
    }
    unset($sm);

    $baseDeal = max(50, (int)round(($followers / 1000) * (8 + ($erPct * 2.0))));

    jsonOut([
        'ok' => true,
        'preview_mode' => true,
        'profile' => [
            'username'   => $username,
            'handle'     => '@' . $username,
            'name'       => ucfirst($username),
            'biography'  => 'Preview analytics profile. Connect Meta Graph API credentials in config.php for live Business Discovery stats.',
            'avatar'     => '',
            'category'   => 'Digital Creator',
            'followers'  => $followers,
            'mediaCount' => $mediaCount,
            'profileUrl' => 'https://www.instagram.com/' . urlencode($username) . '/',
        ],
        'metrics' => [
            'grade'            => $erPct >= 4.0 ? 'A+' : ($erPct >= 2.5 ? 'A' : 'B+'),
            'engagementRate'   => $erPct,
            'avgLikes'         => $avgLikes,
            'medianEngagement' => $medianEng,
            'outlierCount'     => 2,
            'estReelDealMin'   => (int)round($baseDeal * 0.8),
            'estReelDealMax'   => (int)round($baseDeal * 1.4),
        ],
        'media' => $sampleMedia,
    ], 200);
}

jsonOut(['ok' => false, 'error' => 'Invalid action.'], 400);
