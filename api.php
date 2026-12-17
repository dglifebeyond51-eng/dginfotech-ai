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

$requestedAction = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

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

    // Attempt live Meta Graph API business_discovery when credentials are configured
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

    // Interactive Preview Mode (deterministic model when META_IG_ACCESS_TOKEN is not yet set)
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
