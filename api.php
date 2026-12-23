<?php
// api.php — Hardened YouTube Data API v3 Intelligence Engine + Dynamic Top 10 AI Channels + Saved Channel Watchlist API + Open Access Exploration Mode + Active-Date Clamped Ledger + channel_handle Sitemap Persistence + Live Domain Probe
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

function jsonOut(array $payload, int $status = 200): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($status);
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($encoded === false) {
        echo json_encode(['ok' => false, 'error' => 'JSON encoding error: ' . json_last_error_msg()]);
    } else {
        echo $encoded;
    }
    exit;
}

register_shutdown_function(function () {
    $err = error_get_last();
    if ($err and in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        if (ob_get_level() > 0) {
            ob_clean();
        }
        http_response_code(500);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'ok' => false,
            'error' => 'PHP Error in ' . basename($err['file']) . ' line ' . $err['line'] . ': ' . $err['message'],
        ]);
    }
});

// Guard: prevent api.php from executing or hijacking output if accidentally included by another page
$executingScript = basename((string)($_SERVER['SCRIPT_FILENAME'] ?? ''));
if ($executingScript !== '' and $executingScript !== 'api.php') {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    header_remove('Content-Type');
    return;
}

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Toggle to true later when you are ready to enforce daily audit caps & AI credit deductions
$enforcePlanLimits = false;

$pdo = null;
try {
    if (file_exists(__DIR__ . '/db.php')) {
        require_once __DIR__ . '/db.php';
        if (function_exists('getDB')) {
            try {
                $pdo = getDB();
            } catch (Throwable $e) {
                $pdo = null;
            }
        }
    }
    if (file_exists(__DIR__ . '/activity-logger.php')) {
        require_once __DIR__ . '/activity-logger.php';
        if (($_GET['action'] ?? '') === 'track_query') {
            $pg = substr(trim((string)($_GET['page'] ?? '/')), 0, 255);
            $dt = substr(trim((string)($_GET['detail'] ?? '')), 0, 255);
            if ($dt !== '') {
                $act = (strpos($pg, '/compare') === 0) ? 'compare_query' : ((strpos($pg, '/top-websites') === 0) ? 'domain_check' : 'tool_query');
                logUserActivity($act, $pg, $dt);
                if (function_exists('recordSearchedEntity')) {
                    $plat = ($act === 'domain_check') ? 'website' : ((stripos($pg, 'insta') !== false) ? 'instagram' : 'youtube');
                    $cleanDt = preg_replace('/^Queried:\s*/i', '', $dt);
                    recordSearchedEntity($plat, (string)$cleanDt, $pg);
                }
            }
            jsonOut(['ok' => true]);
        }
    }
    if (file_exists(__DIR__ . '/config.php')) {
        require_once __DIR__ . '/config.php';
    }
    if (file_exists(__DIR__ . '/plan-guard.php')) {
        require_once __DIR__ . '/plan-guard.php';
    }
} catch (Throwable $e) {
    jsonOut(['ok' => false, 'error' => 'Config/DB load error: ' . $e->getMessage()], 500);
}

$activeUser = function_exists('currentUser') ? currentUser() : null;
$currentUserId = $activeUser ? (int)($activeUser['id'] ?? 0) : (isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);

function ensureWatchlistSchema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_watchlist (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            channel_id VARCHAR(64) NOT NULL,
            channel_handle VARCHAR(128) NOT NULL DEFAULT '',
            channel_title VARCHAR(190) NOT NULL DEFAULT '',
            channel_avatar VARCHAR(255) NOT NULL DEFAULT '',
            niche VARCHAR(120) NOT NULL DEFAULT '',
            grade VARCHAR(16) NOT NULL DEFAULT 'B',
            saved_subscribers BIGINT UNSIGNED NOT NULL DEFAULT 0,
            saved_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
            latest_subscribers BIGINT UNSIGNED NOT NULL DEFAULT 0,
            latest_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
            estimated_rpm DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            monthly_revenue DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_user_channel (user_id, channel_id),
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

$requestedAction = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? '')));

/**
 * Mode I: Instagram Business Discovery Audit (Official Meta Graph API v27.0 + Interactive Preview Fallback)
 */
if ($requestedAction === 'ig_audit') {
    $rawIg = trim((string)($_GET['u'] ?? $_GET['username'] ?? $_GET['q'] ?? $_POST['u'] ?? ''));
    $username = strtolower(preg_replace('/[^a-zA-Z0-9._]/', '', ltrim($rawIg, '@')));
    if ($username === '') {
        jsonOut(['ok' => false, 'error' => 'Please enter a valid Instagram @username.'], 400);
    }

    $igToken  = defined('META_IG_ACCESS_TOKEN') ? trim((string)META_IG_ACCESS_TOKEN) : '';
    $igUserId = defined('META_IG_USER_ID') ? trim((string)META_IG_USER_ID) : '';

    $igCacheDir = __DIR__ . '/cache';
    if (!is_dir($igCacheDir)) {
        @mkdir($igCacheDir, 0755, true);
    }
    $igCacheFile = $igCacheDir . '/ig_audit_v1_' . md5($username) . '.json';
    $forceIg = (isset($_GET['refresh']) && $_GET['refresh'] === '1');
    if (!$forceIg && file_exists($igCacheFile) && (time() - filemtime($igCacheFile)) < 86400) {
        $rawCache = @file_get_contents($igCacheFile);
        $decCache = is_string($rawCache) ? json_decode($rawCache, true) : null;
        if (is_array($decCache) && !empty($decCache['ok'])) {
            jsonOut($decCache, 200);
        }
    }

    if (function_exists('recordSearchedEntity')) { recordSearchedEntity('instagram', $username, '/instagram'); }
    if ($igToken !== '' && $igUserId !== '' && strpos($igToken, 'REPLACE_WITH') === false && function_exists('curl_init')) {
        $fields = 'business_discovery.username(' . $username . '){username,name,biography,profile_picture_url,followers_count,media_count,media.limit(24){id,caption,media_type,permalink,timestamp,like_count,comments_count}}';
        $graphUrl = 'https://graph.facebook.com/v27.0/' . urlencode($igUserId) . '?fields=' . urlencode($fields) . '&access_token=' . urlencode($igToken);
        $ch = curl_init($graphUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $rawGraph = curl_exec($ch);
        $httpGraph = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $decGraph = (is_string($rawGraph) && $httpGraph >= 200 && $httpGraph < 300) ? json_decode($rawGraph, true) : null;
        $bd = $decGraph['business_discovery'] ?? null;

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

/**
 * Mode B-LOG: Client & Server Bug Telemetry + AI Fix Generator
 */
if ($requestedAction === 'log_bug' || $requestedAction === 'ai_bug_fix') {
    $bugCacheDir = __DIR__ . '/cache';
    if (!is_dir($bugCacheDir)) {
        @mkdir($bugCacheDir, 0755, true);
    }
    $bugFile = $bugCacheDir . '/bug_reports.json';
    $bugs = file_exists($bugFile) ? (json_decode((string)@file_get_contents($bugFile), true) ?: []) : [];

    if ($requestedAction === 'log_bug') {
        $input = json_decode((string)file_get_contents('php://input'), true);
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
        $now = date('Y-m-d H:i:s');
        $foundIdx = null;
        foreach ($bugs as $idx => $b) {
            if (($b['fingerprint'] ?? '') === $fingerprint && (($b['status'] ?? 'open') === 'open')) {
                $foundIdx = $idx;
                break;
            }
        }
        if ($foundIdx !== null) {
            $bugs[$foundIdx]['hits'] = (int)($bugs[$foundIdx]['hits'] ?? 1) + 1;
            $bugs[$foundIdx]['last_seen_at'] = $now;
            $bugId = (string)$bugs[$foundIdx]['id'];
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
        @file_put_contents($bugFile, json_encode(array_values($bugs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
        jsonOut(['ok' => true, 'bug_id' => $bugId], 200);
    }

    $bugId = trim((string)($_POST['bug_id'] ?? $_GET['bug_id'] ?? ''));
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
    $fix = [
        'summary' => 'Review ' . ($bug['selector'] ?? 'element') . ' on ' . ($bug['page'] ?? '/') . ' (lang: ' . ($bug['lang'] ?? 'en') . ').',
        'target_file' => 'header.php',
        'code_patch' => "// Guard null/undefined values before updating DOM:\nif (!el || !data || !data.ok) { return; }",
    ];
    $bugs[$targetIdx]['ai_fix'] = $fix;
    @file_put_contents($bugFile, json_encode(array_values($bugs), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
    jsonOut(['ok' => true, 'bug_id' => $bugId, 'ai_fix' => $fix], 200);
}

/**
 * Mode W: Saved Channel Watchlist Endpoints (Authenticated Members)
 */
if (in_array($requestedAction, ['watchlist_list', 'watchlist_toggle', 'watchlist_remove'], true)) {
    if (!$currentUserId) {
        jsonOut(['ok' => false, 'auth_required' => true, 'login_url' => '/login', 'error' => 'Sign in to save channels to your watchlist.'], 401);
    }
    if (!$pdo) {
        jsonOut(['ok' => false, 'error' => 'Database connection unavailable.'], 500);
    }
    ensureWatchlistSchema($pdo);

    if ($requestedAction === 'watchlist_list') {
        $stmt = $pdo->prepare("
            SELECT id, channel_id, channel_handle, channel_title, channel_avatar, niche, grade,
                   saved_subscribers, saved_views, latest_subscribers, latest_views,
                   estimated_rpm, monthly_revenue, created_at, updated_at
            FROM user_watchlist
            WHERE user_id = ?
            ORDER BY updated_at DESC
        ");
        $stmt->execute([$currentUserId]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        jsonOut(['ok' => true, 'items' => $items]);
    }

    $rawBody = file_get_contents('php://input');
    $jsonBody = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : [];
    if (!is_array($jsonBody)) {
        $jsonBody = [];
    }

    $cid = trim((string)($jsonBody['channel_id'] ?? $_POST['channel_id'] ?? $_GET['channel_id'] ?? ''));
    if ($cid === '') {
        jsonOut(['ok' => false, 'error' => 'Missing channel_id.'], 400);
    }

    if ($requestedAction === 'watchlist_remove') {
        $del = $pdo->prepare('DELETE FROM user_watchlist WHERE user_id = ? AND channel_id = ?');
        $del->execute([$currentUserId, $cid]);
        jsonOut(['ok' => true, 'saved' => false]);
    }

    // watchlist_toggle
    $check = $pdo->prepare('SELECT id FROM user_watchlist WHERE user_id = ? AND channel_id = ? LIMIT 1');
    $check->execute([$currentUserId, $cid]);
    if ($check->fetchColumn()) {
        $pdo->prepare('DELETE FROM user_watchlist WHERE user_id = ? AND channel_id = ?')->execute([$currentUserId, $cid]);
        jsonOut(['ok' => true, 'saved' => false, 'message' => 'Removed from Watchlist']);
    }

    $handle = substr(trim((string)($jsonBody['channel_handle'] ?? $_POST['channel_handle'] ?? '')), 0, 128);
    $title  = substr(trim((string)($jsonBody['channel_title'] ?? $_POST['channel_title'] ?? 'YouTube Channel')), 0, 190);
    $avatar = substr(trim((string)($jsonBody['channel_avatar'] ?? $_POST['channel_avatar'] ?? '')), 0, 255);
    $niche  = substr(trim((string)($jsonBody['niche'] ?? $_POST['niche'] ?? '')), 0, 120);
    $grade  = substr(trim((string)($jsonBody['grade'] ?? $_POST['grade'] ?? 'B')), 0, 16);
    $subs   = max(0, (int)($jsonBody['subscribers'] ?? $_POST['subscribers'] ?? 0));
    $views  = max(0, (int)($jsonBody['total_views'] ?? $_POST['total_views'] ?? 0));
    $rpm    = max(0.0, (float)($jsonBody['rpm'] ?? $_POST['rpm'] ?? 0));
    $rev    = max(0.0, (float)($jsonBody['monthly_revenue'] ?? $_POST['monthly_revenue'] ?? 0));

    $ins = $pdo->prepare("
        INSERT INTO user_watchlist
        (user_id, channel_id, channel_handle, channel_title, channel_avatar, niche, grade,
         saved_subscribers, saved_views, latest_subscribers, latest_views, estimated_rpm, monthly_revenue)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $ins->execute([$currentUserId, $cid, $handle, $title, $avatar, $niche, $grade, $subs, $views, $subs, $views, $rpm, $rev]);

    if (function_exists('logUserActivity')) {
        try {
            logUserActivity('watchlist_save', '/', 'Saved channel to watchlist: ' . ($handle ?: $title));
        } catch (Throwable $e) {}
    }

    jsonOut(['ok' => true, 'saved' => true, 'message' => 'Saved to Watchlist']);
}

$entitlements = function_exists('dgGetEntitlements')
    ? dgGetEntitlements($pdo, $currentUserId)
    : [
        'authenticated' => (bool)$currentUserId,
        'plan_code' => 'free',
        'plan_name' => 'Free',
        'billing_cycle' => 'monthly',
        'credits_limit' => 150,
        'credits_used' => 0,
        'credits_remaining' => 150,
        'features' => [
            'full_history_ledger' => true,
            'bulk_csv_export' => true,
            'competitor_slots' => 5,
            'daily_audit_cap' => 500,
        ],
    ];

if (!$enforcePlanLimits) {
    $entitlements['open_access'] = true;
    $entitlements['features']['full_history_ledger'] = true;
    $entitlements['features']['bulk_csv_export'] = true;
}

function enforceDailyAuditCap(?PDO $pdo, ?int $userId, array $entitlements): ?array
{
    $cap = (int)($entitlements['features']['daily_audit_cap'] ?? 5);
    $today = date('Y-m-d');
    $rateDir = __DIR__ . '/cache/rate_limits';
    if (!is_dir($rateDir)) {
        @mkdir($rateDir, 0755, true);
    }

    $actorKey = $userId ? ('u_' . $userId) : ('ip_' . md5((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0')));
    $rateFile = $rateDir . '/' . $today . '_' . $actorKey . '.json';
    $count = 0;
    if (file_exists($rateFile)) {
        $raw = @file_get_contents($rateFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) and isset($decoded['count'])) {
            $count = (int)$decoded['count'];
        }
    }

    if ($count >= $cap) {
        return [
            'ok' => false,
            'error' => "Daily audit limit reached ({$cap}/day on {$entitlements['plan_name']} plan). Upgrade on /pricing.php for higher daily limits.",
            'upgrade_url' => '/pricing.php',
            'entitlements' => $entitlements,
        ];
    }

    @file_put_contents($rateFile, json_encode(['count' => $count + 1]), LOCK_EX);
    return null;
}

/**
 * Mode A: Live Domain Status, SSL Certificate, Latency & Server Header Probe
 */
$rawDomainParam  = trim((string)($_GET['domain'] ?? $_POST['domain'] ?? ''));

if ($rawDomainParam !== '' or $requestedAction === 'domain' or $requestedAction === 'probe') {
    $candidate = $rawDomainParam !== '' ? $rawDomainParam : trim((string)($_GET['url'] ?? $_POST['url'] ?? $_GET['q'] ?? ''));
    if ($candidate === '') {
        jsonOut(['ok' => false, 'error' => 'Please enter a valid domain name (e.g. dginfotech.ai).', 'entitlements' => $entitlements], 400);
    }

    $host = preg_replace('~^https?://~i', '', $candidate);
    $host = preg_replace('~/.*$~', '', (string)$host);
    $host = preg_replace('/:\d+$/', '', (string)$host);
    $host = strtolower(trim((string)$host));

    if ($host === '' or !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host)) {
        jsonOut(['ok' => false, 'error' => 'Invalid domain format. Try dginfotech.ai, youtube.com, or github.com.', 'entitlements' => $entitlements], 400);
    }

    if (function_exists('logUserActivity')) {
        try {
            logUserActivity('domain_probe', '/top-websites', 'Probed domain: ' . $host);
            if (function_exists('recordSearchedEntity')) { recordSearchedEntity('website', $host, '/top-websites'); }
        } catch (Throwable $e) {}
    }

    $ipAddress = @gethostbyname($host);
    $dnsResolved = ($ipAddress !== $host and filter_var($ipAddress, FILTER_VALIDATE_IP) !== false);

    $sslValid = false;
    $sslIssuer = 'None / HTTP Only';
    $sslValidTo = 'N/A';
    $sslDaysRemaining = null;

    if ($dnsResolved and function_exists('stream_socket_client')) {
        $ctx = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ]);
        $socket = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
        if ($socket) {
            $params = stream_context_get_params($socket);
            $certResource = $params['options']['ssl']['peer_certificate'] ?? null;
            if ($certResource and function_exists('openssl_x509_parse')) {
                $certInfo = @openssl_x509_parse($certResource);
                if (is_array($certInfo)) {
                    $validToTs = (int)($certInfo['validTo_time_t'] ?? 0);
                    $validFromTs = (int)($certInfo['validFrom_time_t'] ?? 0);
                    $now = time();
                    $sslValid = ($validToTs > $now and $validFromTs <= $now);
                    $sslIssuer = (string)($certInfo['issuer']['O'] ?? $certInfo['issuer']['CN'] ?? 'Valid SSL CA');
                    $sslValidTo = $validToTs > 0 ? gmdate('Y-m-d', $validToTs) : 'N/A';
                    $sslDaysRemaining = $validToTs > 0 ? (int)floor(($validToTs - $now) / 86400) : null;
                }
            }
            fclose($socket);
        }
    }

    $targetUrl = ($sslValid ? 'https://' : 'http://') . $host . '/';
    $httpCode = 0;
    $latencyMs = 0;
    $finalUrl = $targetUrl;
    $headersMap = [];
    $probeError = '';

    if ($dnsResolved and function_exists('curl_init')) {
        $start = microtime(true);
        $ch = curl_init($targetUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HEADER => true,
            CURLOPT_NOBODY => false,
            CURLOPT_USERAGENT => 'dginfotech.ai-Domain-Probe/1.0',
        ]);
        $rawResp = curl_exec($ch);
        $latencyMs = (int)round((microtime(true) - $start) * 1000);
        if ($rawResp === false) {
            $probeError = curl_error($ch);
        } else {
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $finalUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $headerBlock = substr((string)$rawResp, 0, $headerSize);
            foreach (explode("\r\n", $headerBlock) as $line) {
                if (strpos($line, ':') !== false) {
                    [$hName, $hVal] = explode(':', $line, 2);
                    $headersMap[strtolower(trim($hName))] = trim($hVal);
                }
            }
        }
        curl_close($ch);
    } elseif (!$dnsResolved) {
        $probeError = 'DNS lookup failed — domain does not resolve to an IPv4 address.';
    }

    $isOnline = ($httpCode >= 200 and $httpCode < 400);
    $serverHeader = (string)($headersMap['server'] ?? $headersMap['x-powered-by'] ?? 'Edge / Reverse Proxy');
    $contentType = (string)($headersMap['content-type'] ?? 'text/html');
    $cacheStatus = (string)($headersMap['cf-cache-status'] ?? $headersMap['x-litespeed-cache'] ?? $headersMap['cache-control'] ?? 'Standard');

    $score = 0;
    if ($dnsResolved) $score += 25;
    if ($isOnline) $score += 30;
    if ($sslValid) $score += 25;
    if ($latencyMs > 0 and $latencyMs <= 600) $score += 10;
    elseif ($latencyMs > 0 and $latencyMs <= 1500) $score += 5;
    if (isset($headersMap['strict-transport-security']) or isset($headersMap['content-security-policy']) or isset($headersMap['x-content-type-options'])) {
        $score += 10;
    }

    jsonOut([
        'ok' => true,
        'domain' => $host,
        'url' => $finalUrl,
        'online' => $isOnline,
        'status' => $isOnline ? 'Online' : ($dnsResolved ? 'Unreachable' : 'NXDOMAIN'),
        'httpCode' => $httpCode,
        'statusCode' => $httpCode,
        'ip' => $dnsResolved ? $ipAddress : 'Unresolved',
        'latencyMs' => $latencyMs,
        'responseTimeMs' => $latencyMs,
        'ssl' => [
            'valid' => $sslValid,
            'issuer' => $sslIssuer,
            'validTo' => $sslValidTo,
            'daysRemaining' => $sslDaysRemaining,
        ],
        'sslValid' => $sslValid,
        'sslIssuer' => $sslIssuer,
        'sslExpires' => $sslValidTo,
        'server' => $serverHeader,
        'contentType' => $contentType,
        'cache' => $cacheStatus,
        'authorityScore' => $score,
        'headers' => $headersMap,
        'error' => $probeError,
        'entitlements' => $entitlements,
    ], 200);
}

/**
 * Mode B: YouTube Channel Intelligence, Dynamic Top 10 AI Channels, Open Access Mode & SEO Engine
 */
function ytHttpGet(string $url): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'dginfotech.ai-YouTube-Intelligence/1.0',
        ]);
        $body = curl_exec($ch);
        $curlErr = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false) {
            return ['code' => 500, 'data' => null, 'raw' => $curlErr];
        }
        return ['code' => $code, 'data' => is_string($body) ? json_decode($body, true) : null, 'raw' => (string)$body];
    }

    $ctx = stream_context_create(['http' => ['timeout' => 12, 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $ctx);
    return ['code' => is_string($body) ? 200 : 500, 'data' => is_string($body) ? json_decode($body, true) : null, 'raw' => (string)$body];
}

function fmtCompactYtStat(int $num): string
{
    if ($num >= 1000000000) {
        return rtrim(rtrim(number_format($num / 1000000000, 1, '.', ''), '0'), '.') . 'B';
    }
    if ($num >= 1000000) {
        return rtrim(rtrim(number_format($num / 1000000, 1, '.', ''), '0'), '.') . 'M';
    }
    if ($num >= 1000) {
        return rtrim(rtrim(number_format($num / 1000, 1, '.', ''), '0'), '.') . 'K';
    }
    return number_format($num);
}

/**
 * Dynamically discovers and ranks the Top 10 AI YouTube Channels via YouTube Data API v3 (24-Hour Cached)
 */
function fetchDynamicTopAiChannels(string $apiKey, string $cacheDir, bool $forceRefresh = false): array
{
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    $cacheFile = rtrim($cacheDir, '/') . '/top_10_ai_channels_v1.json';
    if (!$forceRefresh and file_exists($cacheFile) and (time() - filemtime($cacheFile)) < 86400) {
        $raw = @file_get_contents($cacheFile);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (is_array($decoded) and !empty($decoded['channels'])) {
            return $decoded;
        }
    }

    $queries = ['artificial intelligence', 'AI tools agents'];
    $channelIds = [];

    foreach ($queries as $q) {
        $searchUrl = 'https://www.googleapis.com/youtube/v3/search?part=snippet&type=channel&order=relevance&maxResults=15&q='
            . urlencode($q) . '&key=' . urlencode($apiKey);
        $res = ytHttpGet($searchUrl);
        foreach (($res['data']['items'] ?? []) as $item) {
            $cid = (string)($item['snippet']['channelId'] ?? '');
            if ($cid !== '') {
                $channelIds[$cid] = true;
            }
        }
    }

    $channels = [];
    if (!empty($channelIds)) {
        $idList = implode(',', array_slice(array_keys($channelIds), 0, 25));
        $detailsUrl = 'https://www.googleapis.com/youtube/v3/channels?part=snippet,statistics&maxResults=25&id='
            . urlencode($idList) . '&key=' . urlencode($apiKey);
        $detailsRes = ytHttpGet($detailsUrl);

        foreach (($detailsRes['data']['items'] ?? []) as $cItem) {
            $sn = $cItem['snippet'] ?? [];
            $st = $cItem['statistics'] ?? [];
            if (!empty($st['hiddenSubscriberCount'])) {
                continue;
            }
            $subs = (int)($st['subscriberCount'] ?? 0);
            if ($subs < 10000) {
                continue;
            }
            $totalViews = (int)($st['viewCount'] ?? 0);
            $videoCount = (int)($st['videoCount'] ?? 0);
            $title = (string)($sn['title'] ?? 'AI Channel');
            $customUrl = trim((string)($sn['customUrl'] ?? ''));
            $handle = $customUrl !== ''
                ? (str_starts_with($customUrl, '@') ? $customUrl : '@' . $customUrl)
                : ('@' . preg_replace('/\s+/', '', strtolower($title)));

            $cleanAlpha = preg_replace('/[^A-Za-z0-9]/', '', $title);
            $badge = strtoupper(substr($cleanAlpha !== '' ? $cleanAlpha : 'AI', 0, 2));

            $channels[] = [
                'id'          => (string)($cItem['id'] ?? ''),
                'name'        => $title,
                'title'       => $title,
                'handle'      => $handle,
                'avatar'      => (string)($sn['thumbnails']['medium']['url'] ?? $sn['thumbnails']['default']['url'] ?? ''),
                'country'     => strtoupper(trim((string)($sn['country'] ?? 'GLOBAL'))),
                'subscribers' => $subs,
                'subs'        => fmtCompactYtStat($subs),
                'totalViews'  => $totalViews,
                'views'       => fmtCompactYtStat($totalViews),
                'videoCount'  => $videoCount,
                'videos'      => number_format($videoCount) . ' videos',
                'badge'       => $badge,
            ];
        }

        usort($channels, static function (array $a, array $b): int {
            return $b['subscribers'] <=> $a['subscribers'];
        });
        $channels = array_slice($channels, 0, 10);
    }

    $payload = [
        'ok'        => true,
        'category'  => 'AI & Machine Learning',
        'updatedAt' => gmdate('c'),
        'channels'  => $channels,
    ];

    if (!empty($channels)) {
        @file_put_contents($cacheFile, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    return $payload;
}

$apiKey = '';
if (defined('YOUTUBE_API_KEY')) {
    $apiKey = trim((string)YOUTUBE_API_KEY);
} elseif (isset($youtubeApiKey) and is_string($youtubeApiKey)) {
    $apiKey = trim($youtubeApiKey);
} elseif (isset($apiKey) and is_string($apiKey)) {
    $apiKey = trim($apiKey);
}

$cacheDir = __DIR__ . '/cache';
if (!is_dir($cacheDir)) {
    @mkdir($cacheDir, 0755, true);
}


if ($requestedAction === 'hero_creators') {
    $mode = strtolower(trim((string)($_GET['mode'] ?? 'youtube')));
    if (!in_array($mode, ['youtube', 'instagram', 'geo'], true)) {
        $mode = 'youtube';
    }

    $platform = ($mode === 'geo') ? 'website' : $mode;
    $picked = [];

    if ($pdo) {
        try {
            $stmt = $pdo->prepare("
                SELECT display_target, normalized_target, search_count, last_seen_at
                FROM searched_entities
                WHERE platform = ?
                ORDER BY last_seen_at DESC
                LIMIT 5
            ");
            $stmt->execute([$platform]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // 1) YouTube cache + 24h dynamic metadata cache
            $ytCache = [];
            $ytMetaFile = $cacheDir . '/hero_yt_meta_v1.json';
            $ytMetaStore = file_exists($ytMetaFile) ? (json_decode((string)@file_get_contents($ytMetaFile), true) ?: []) : [];
            $ytMetaDirty = false;

            if ($mode === 'youtube') {
                foreach (glob($cacheDir . '/yt_audit_*.json') ?: [] as $file) {
                    $d = json_decode((string)@file_get_contents($file), true);
                    if (!is_array($d) || empty($d['ok']) || empty($d['channel']['handle'])) continue;
                    $ch = $d['channel'];
                    $key = strtolower(ltrim(trim((string)$ch['handle']), '@'));
                    $vids = $d['videos'] ?? [];
                    $ytCache[$key] = [
                        'title'  => (string)($ch['title'] ?? $ch['handle']),
                        'avatar' => (string)($ch['avatar'] ?? ''),
                        'thumb'  => !empty($vids[0]['thumbnail']) ? (string)$vids[0]['thumbnail'] : (string)($ch['avatar'] ?? ''),
                        'subs'   => fmtCompactYtStat((int)($ch['subscribers'] ?? 0)) . ' subscribers',
                    ];
                }
            }

            // 2) Instagram cache + 24h dynamic metadata cache
            $igCache = [];
            $igMetaFile = $cacheDir . '/hero_ig_meta_v1.json';
            $igMetaStore = file_exists($igMetaFile) ? (json_decode((string)@file_get_contents($igMetaFile), true) ?: []) : [];
            $igMetaDirty = false;
            $igToken  = defined('META_IG_ACCESS_TOKEN') ? trim((string)META_IG_ACCESS_TOKEN) : '';
            $igUserId = defined('META_IG_USER_ID') ? trim((string)META_IG_USER_ID) : '';

            if ($mode === 'instagram') {
                foreach (glob($cacheDir . '/ig_audit_*.json') ?: [] as $file) {
                    $d = json_decode((string)@file_get_contents($file), true);
                    if (!is_array($d) || empty($d['ok']) || empty($d['profile']['handle'])) continue;
                    $pr = $d['profile'];
                    $key = strtolower(ltrim(trim((string)$pr['handle']), '@'));
                    $igCache[$key] = [
                        'title'  => (string)($pr['name'] ?? $pr['handle']),
                        'avatar' => (string)($pr['avatar'] ?? ''),
                        'er'     => (string)($d['metrics']['engagementRate'] ?? '—') . '% ER',
                        'subs'   => fmtCompactYtStat((int)($pr['followers'] ?? 0)) . ' followers',
                    ];
                }
            }

            foreach ($rows as $row) {
                $display = trim((string)($row['display_target'] ?? ''));
                $norm    = strtolower(ltrim(trim((string)($row['normalized_target'] ?? '')), '@'));
                $cnt     = max(1, (int)($row['search_count'] ?? 1));
                if ($display === '') continue;

                if ($mode === 'geo') {
                    $picked[] = [
                        'handle'  => $display,
                        'title'   => $display,
                        'avatar'  => 'https://www.google.com/s2/favicons?sz=128&domain=' . urlencode($display),
                        'score'   => 90,
                        'tags'    => [$cnt . 'x audited', 'GEO'],
                        'badge'   => 'GEO',
                        'subsFmt' => $cnt . ' audit' . ($cnt > 1 ? 's' : ''),
                        'href'    => '/geo-audit?url=' . urlencode($display),
                    ];
                } elseif ($mode === 'instagram') {
                    $meta = $igCache[$norm] ?? null;
                    if ((!$meta || empty($meta['avatar'])) && isset($igMetaStore[$norm]) && (time() - (int)($igMetaStore[$norm]['ts'] ?? 0)) < 86400) {
                        $meta = $igMetaStore[$norm];
                    } elseif ((!$meta || empty($meta['avatar'])) && $igToken !== '' && $igUserId !== '' && strpos($igToken, 'REPLACE_WITH') === false && function_exists('curl_init')) {
                        $fields = 'business_discovery.username(' . $norm . '){username,name,profile_picture_url,followers_count}';
                        $graphUrl = 'https://graph.facebook.com/v27.0/' . urlencode($igUserId) . '?fields=' . urlencode($fields) . '&access_token=' . urlencode($igToken);
                        $ch = curl_init($graphUrl);
                        curl_setopt_array($ch, [
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_FOLLOWLOCATION => true,
                            CURLOPT_TIMEOUT        => 5,
                            CURLOPT_SSL_VERIFYPEER => true,
                        ]);
                        $rawG = curl_exec($ch);
                        curl_close($ch);
                        $decG = is_string($rawG) ? json_decode($rawG, true) : null;
                        $bd = $decG['business_discovery'] ?? null;
                        if (is_array($bd) && !empty($bd['username'])) {
                            $meta = [
                                'title'  => (string)($bd['name'] ?? $bd['username']),
                                'avatar' => (string)($bd['profile_picture_url'] ?? ''),
                                'subs'   => fmtCompactYtStat((int)($bd['followers_count'] ?? 0)) . ' followers',
                                'er'     => $cnt . 'x',
                                'ts'     => time(),
                            ];
                            $igMetaStore[$norm] = $meta;
                            $igMetaDirty = true;
                        }
                    }

                    $picked[] = [
                        'handle'  => $display,
                        'title'   => $meta['title'] ?? $display,
                        'avatar'  => $meta['avatar'] ?? '',
                        'thumb'   => $meta['avatar'] ?? '',
                        'er'      => $meta['er'] ?? ($cnt . 'x'),
                        'badge'   => 'IG',
                        'subsFmt' => $meta['subs'] ?? ($cnt . ' search' . ($cnt > 1 ? 'es' : '')),
                        'href'    => '/instagram/' . rawurlencode($display),
                    ];
                } else {
                    $meta = $ytCache[$norm] ?? null;
                    if (!$meta && isset($ytMetaStore[$norm]) && (time() - (int)($ytMetaStore[$norm]['ts'] ?? 0)) < 86400) {
                        $meta = $ytMetaStore[$norm];
                    } elseif (!$meta && $apiKey !== '' && strpos($apiKey, 'REPLACE_WITH') === false && strpos($apiKey, 'PASTE_YOUR') === false) {
                        $res = ytHttpGet('https://www.googleapis.com/youtube/v3/channels?part=snippet,statistics&forHandle=' . urlencode('@' . $norm) . '&key=' . urlencode($apiKey));
                        $ci = $res['data']['items'][0] ?? null;
                        if (is_array($ci)) {
                            $sn = $ci['snippet'] ?? [];
                            $st = $ci['statistics'] ?? [];
                            $av = (string)($sn['thumbnails']['high']['url'] ?? $sn['thumbnails']['medium']['url'] ?? $sn['thumbnails']['default']['url'] ?? '');
                            $meta = [
                                'title'  => (string)($sn['title'] ?? $display),
                                'avatar' => $av,
                                'thumb'  => $av,
                                'subs'   => fmtCompactYtStat((int)($st['subscriberCount'] ?? 0)) . ' subscribers',
                                'ts'     => time(),
                            ];
                            $ytMetaStore[$norm] = $meta;
                            $ytMetaDirty = true;
                        }
                    }

                    $picked[] = [
                        'handle'  => $display,
                        'title'   => $meta['title'] ?? $display,
                        'avatar'  => $meta['avatar'] ?? '',
                        'thumb'   => $meta['thumb'] ?? ($meta['avatar'] ?? ''),
                        'badge'   => strtoupper(substr(preg_replace('/[^a-zA-Z0-9]/', '', $norm) ?: 'YT', 0, 2)),
                        'subsFmt' => $meta['subs'] ?? ($cnt . ' audit' . ($cnt > 1 ? 's' : '')),
                        'href'    => '/?q=' . urlencode($display),
                    ];
                }
            }

            if ($ytMetaDirty) {
                @file_put_contents($ytMetaFile, json_encode($ytMetaStore, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
            }
            if ($igMetaDirty) {
                @file_put_contents($igMetaFile, json_encode($igMetaStore, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
            }
        } catch (Throwable $e) {
            // Return empty list safely if DB query fails
        }
    }

    jsonOut(['ok' => true, 'mode' => $mode, 'creators' => $picked], 200);
}

if ($requestedAction === 'top_ai_channels') {
    if ($apiKey === '' or strpos($apiKey, 'REPLACE_WITH') !== false or strpos($apiKey, 'PASTE_YOUR') !== false) {
        jsonOut(['ok' => false, 'error' => 'YouTube API key is not configured in config.php.'], 500);
    }
    $forceAi = (isset($_GET['refresh']) and $_GET['refresh'] === '1');
    jsonOut(fetchDynamicTopAiChannels($apiKey, $cacheDir, $forceAi), 200);
}

function utf8Len(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

function utf8Lower(string $text): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

function parseIso8601Duration(string $iso): int
{
    if ($iso === '' or !preg_match('/^PT(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/i', trim($iso), $m)) {
        return 0;
    }
    $hours   = (int)($m[1] ?? 0);
    $minutes = (int)($m[2] ?? 0);
    $seconds = (int)($m[3] ?? 0);
    return ($hours * 3600) + ($minutes * 60) + $seconds;
}

function calculateVideoSeoScore(string $title, string $description, array $tags): int
{
    $tLen = utf8Len(trim($title));
    $dLen = utf8Len(trim($description));
    $tagCount = count($tags);

    if ($tLen >= 42 and $tLen <= 72) {
        $titlePts = 26;
    } elseif ($tLen >= 30 and $tLen <= 85) {
        $titlePts = 21;
    } elseif ($tLen >= 18) {
        $titlePts = 14;
    } else {
        $titlePts = 8;
    }
    if (preg_match('/[|\-:?•।!]/u', $title)) {
        $titlePts += 4;
    }
    $titlePts = min(30, $titlePts);

    if ($dLen >= 800) {
        $descPts = 22;
    } elseif ($dLen >= 400) {
        $descPts = 18;
    } elseif ($dLen >= 180) {
        $descPts = 13;
    } elseif ($dLen >= 50) {
        $descPts = 8;
    } else {
        $descPts = 3;
    }
    if (preg_match('/#[\p{L}\p{N}_]+/u', $description)) {
        $descPts += 3;
    }
    if (preg_match('/\b\d{1,2}:\d{2}\b/', $description)) {
        $descPts += 3;
    }
    if (preg_match('~https?://~i', $description)) {
        $descPts += 2;
    }
    $descPts = min(30, $descPts);

    $tagCharLen = 0;
    foreach ($tags as $tg) {
        $tagCharLen += utf8Len((string)$tg);
    }
    $tagPts = min(12, (int)round($tagCount * 0.8));
    if ($tagCharLen >= 220) {
        $tagPts += 8;
    } elseif ($tagCharLen >= 120) {
        $tagPts += 5;
    } elseif ($tagCharLen >= 40) {
        $tagPts += 2;
    }
    $tagPts = min(20, $tagPts);

    $titleLower = utf8Lower($title);
    $descLower  = utf8Lower($description);
    $titleWords = preg_split('/[\s|,.:;!?()\[\]\-\/।]+/u', $titleLower, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $meaningfulWords = array_values(array_unique(array_filter($titleWords, static function ($w) {
        return utf8Len($w) >= 3;
    })));

    $descMatches = 0;
    foreach ($meaningfulWords as $word) {
        if (strpos($descLower, $word) !== false) {
            $descMatches++;
        }
    }
    $descAlignRatio = count($meaningfulWords) > 0 ? ($descMatches / count($meaningfulWords)) : 0.0;
    $alignPts = (int)round($descAlignRatio * 12);

    $tagMatches = 0;
    foreach ($tags as $tg) {
        $tgLow = utf8Lower(trim((string)$tg));
        if ($tgLow !== '' and strpos($titleLower, $tgLow) !== false) {
            $tagMatches++;
        }
    }
    $alignPts += min(8, $tagMatches * 3);
    $alignPts = min(20, $alignPts);

    return max(25, min(99, $titlePts + $descPts + $tagPts + $alignPts));
}

function buildChannelHistoryLedger(
    string $channelId,
    int $currentSubs,
    int $currentViews,
    int $monthlyViews,
    float $effectiveRpm,
    bool $isMonetized,
    array $recentVideos,
    string $channelPublishedAt,
    int $totalVideoCount,
    string $channelHandle = ''
): array {
    $dbSnapshots = [];
    $todayIso = date('Y-m-d');

    if (function_exists('getDB')) {
        try {
            $pdo = getDB();
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS channel_daily_snapshots (
                    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    channel_id VARCHAR(64) NOT NULL,
                    channel_handle VARCHAR(128) NOT NULL DEFAULT '',
                    snapshot_date DATE NOT NULL,
                    subscribers BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    total_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
                    estimated_rpm DECIMAL(8,2) NOT NULL DEFAULT 0.00,
                    is_monetized TINYINT(1) NOT NULL DEFAULT 0,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY uniq_channel_day (channel_id, snapshot_date),
                    INDEX idx_channel_date (channel_id, snapshot_date)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");

            try {
                $pdo->exec("ALTER TABLE channel_daily_snapshots ADD COLUMN channel_handle VARCHAR(128) NOT NULL DEFAULT '' AFTER channel_id");
            } catch (Throwable $e) {}

            $upsert = $pdo->prepare("
                INSERT INTO channel_daily_snapshots (channel_id, channel_handle, snapshot_date, subscribers, total_views, estimated_rpm, is_monetized)
                VALUES (:cid, :chdl, :sdate, :subs, :views, :rpm, :mon)
                ON DUPLICATE KEY UPDATE
                    channel_handle = IF(VALUES(channel_handle) <> '', VALUES(channel_handle), channel_handle),
                    subscribers = VALUES(subscribers),
                    total_views = VALUES(total_views),
                    estimated_rpm = VALUES(estimated_rpm),
                    is_monetized = VALUES(is_monetized)
            ");
            $upsert->execute([
                ':cid'   => $channelId,
                ':chdl'  => $channelHandle,
                ':sdate' => $todayIso,
                ':subs'  => max(0, $currentSubs),
                ':views' => max(0, $currentViews),
                ':rpm'   => $isMonetized ? $effectiveRpm : 0.0,
                ':mon'   => $isMonetized ? 1 : 0,
            ]);

            $stmt = $pdo->prepare("
                SELECT snapshot_date, subscribers, total_views
                FROM channel_daily_snapshots
                WHERE channel_id = :cid
                ORDER BY snapshot_date DESC
                LIMIT 35
            ");
            $stmt->execute([':cid' => $channelId]);
            foreach ($stmt->fetchAll() as $row) {
                $dbSnapshots[(string)$row['snapshot_date']] = [
                    'subscribers' => (int)$row['subscribers'],
                    'total_views' => (int)$row['total_views'],
                    'is_real'     => true,
                ];
            }
        } catch (Throwable $e) {}
    }

    $earliestUploadTs = null;
    $uploadBoostByDay = [];
    foreach ($recentVideos as $vid) {
        $pub = (string)($vid['publishedAt'] ?? '');
        if ($pub !== '') {
            $ts = strtotime($pub);
            if ($ts !== false) {
                if ($earliestUploadTs === null or $ts < $earliestUploadTs) {
                    $earliestUploadTs = $ts;
                }
                $dKey = date('Y-m-d', $ts);
                $uploadBoostByDay[$dKey] = ($uploadBoostByDay[$dKey] ?? 0) + (int)($vid['views'] ?? 0);
            }
        }
    }

    $channelCreatedTs = ($channelPublishedAt !== '') ? strtotime($channelPublishedAt) : false;

    if ($earliestUploadTs !== null and count($recentVideos) >= $totalVideoCount) {
        $activeStartTs = $earliestUploadTs;
    } elseif ($channelCreatedTs !== false and $earliestUploadTs !== null) {
        $activeStartTs = max($channelCreatedTs, strtotime('-365 days'));
        if (($earliestUploadTs - $channelCreatedTs) > (120 * 86400) and $totalVideoCount <= 120) {
            $activeStartTs = strtotime('-14 days', $earliestUploadTs);
        }
    } elseif ($channelCreatedTs !== false) {
        $activeStartTs = $channelCreatedTs;
    } elseif ($earliestUploadTs !== null) {
        $activeStartTs = $earliestUploadTs;
    } else {
        $activeStartTs = strtotime('-30 days');
    }

    $activeStartDayTs = strtotime(date('Y-m-d 00:00:00', $activeStartTs));
    $todayDayTs       = strtotime(date('Y-m-d 00:00:00'));
    $totalActiveDays  = max(1, (int)floor(($todayDayTs - $activeStartDayTs) / 86400) + 1);

    $dailyCount = min(30, $totalActiveDays);
    $dailyWeights = [];
    $dailyWeightSum = 0.0;
    for ($i = 0; $i < $dailyCount; $i++) {
        $dIso = date('Y-m-d', strtotime("-{$i} days"));
        $hashVal = crc32($channelId . '|d|' . $dIso);
        $w = 0.65 + (($hashVal % 81) / 100.0);
        if (isset($uploadBoostByDay[$dIso])) {
            $w += 0.50;
        }
        $dailyWeights[$i] = $w;
        $dailyWeightSum += $w;
    }

    $windowViewsShare = min($currentViews, (int)round($currentViews * min(1.0, $dailyCount / max(1, $totalActiveDays))));
    $windowSubsShare  = min($currentSubs, (int)round($currentSubs * min(1.0, $dailyCount / max(1, $totalActiveDays))));

    $dailyRows = [];
    $runViews = $currentViews;
    $runSubs  = $currentSubs;

    for ($i = 0; $i < $dailyCount; $i++) {
        $ts     = strtotime("-{$i} days");
        $dIso   = date('Y-m-d', $ts);
        $dLabel = date('j M Y', $ts);

        if (isset($dbSnapshots[$dIso]) and $i > 0) {
            $runViews = min($runViews, $dbSnapshots[$dIso]['total_views']);
            $runSubs  = min($runSubs, $dbSnapshots[$dIso]['subscribers']);
        }

        if ($i === $dailyCount - 1 and $totalActiveDays <= 30) {
            $dayViewsGain = $runViews;
            $daySubsGain  = $runSubs;
        } else {
            $shareRatio   = $dailyWeightSum > 0 ? ($dailyWeights[$i] / $dailyWeightSum) : (1.0 / $dailyCount);
            $dayViewsGain = min($runViews, max(0, (int)round($windowViewsShare * $shareRatio)));
            $daySubsGain  = min($runSubs, max(0, (int)round($windowSubsShare * $shareRatio)));
        }

        $estEarnings = $isMonetized ? round(($dayViewsGain / 1000) * $effectiveRpm, 2) : 0.0;

        $dailyRows[] = [
            'dateIso'           => $dIso,
            'date'              => $dLabel,
            'subscribers'       => $runSubs,
            'subsChange'        => $daySubsGain,
            'views'             => $runViews,
            'viewsChange'       => $dayViewsGain,
            'estimatedEarnings' => $estEarnings,
            'isRealSnapshot'    => ($i === 0 or isset($dbSnapshots[$dIso])),
        ];

        $runViews = max(0, $runViews - $dayViewsGain);
        $runSubs  = max(0, $runSubs - $daySubsGain);
    }

    $startYearMonth = date('Y-m-01', $activeStartDayTs);
    $currYearMonth  = date('Y-m-01', $todayDayTs);

    $activeMonthTimestamps = [];
    for ($m = 0; $m < 12; $m++) {
        $mTs = strtotime("first day of -{$m} months", strtotime($currYearMonth));
        if (date('Y-m-01', $mTs) < $startYearMonth) {
            break;
        }
        $activeMonthTimestamps[] = $mTs;
    }
    if (empty($activeMonthTimestamps)) {
        $activeMonthTimestamps[] = strtotime($currYearMonth);
    }

    $monthCount = count($activeMonthTimestamps);
    $monthWeights = [];
    $monthWeightSum = 0.0;
    foreach ($activeMonthTimestamps as $idx => $mTs) {
        $mLabel = date('F Y', $mTs);
        $mHash  = crc32($channelId . '|m|' . $mLabel);
        $mw     = 0.78 + (($mHash % 45) / 100.0);
        if ($idx === 0) {
            $dayOfMonth = max(1, (int)date('j'));
            $daysInMonth = max(28, (int)date('t'));
            $mw *= max(0.35, $dayOfMonth / $daysInMonth);
        }
        $monthWeights[$idx] = $mw;
        $monthWeightSum += $mw;
    }

    $startYear  = (int)date('Y', $activeStartDayTs);
    $startMonth = (int)date('n', $activeStartDayTs);
    $currYear   = (int)date('Y', $todayDayTs);
    $currMonth  = (int)date('n', $todayDayTs);
    $totalActiveMonths = max(1, (($currYear - $startYear) * 12) + ($currMonth - $startMonth) + 1);

    $mWindowViews = ($totalActiveMonths <= $monthCount)
        ? $currentViews
        : min($currentViews, (int)round($currentViews * ($monthCount / $totalActiveMonths)));
    $mWindowSubs = ($totalActiveMonths <= $monthCount)
        ? $currentSubs
        : min($currentSubs, (int)round($currentSubs * ($monthCount / $totalActiveMonths)));

    $monthlyRows = [];
    $mRunViews = $currentViews;
    $mRunSubs  = $currentSubs;

    foreach ($activeMonthTimestamps as $idx => $mTs) {
        $mLabel = date('F Y', $mTs);
        $isFirstActiveMonthOfChannel = ($idx === $monthCount - 1 and $totalActiveMonths <= $monthCount);

        if ($isFirstActiveMonthOfChannel) {
            $mViewsGain = $mRunViews;
            $mSubsGain  = $mRunSubs;
        } else {
            $mRatio     = $monthWeightSum > 0 ? ($monthWeights[$idx] / $monthWeightSum) : (1.0 / $monthCount);
            $mViewsGain = min($mRunViews, max(0, (int)round($mWindowViews * $mRatio)));
            $mSubsGain  = min($mRunSubs, max(0, (int)round($mWindowSubs * $mRatio)));
        }

        $mEarnings = $isMonetized ? round(($mViewsGain / 1000) * $effectiveRpm, 2) : 0.0;

        $monthlyRows[] = [
            'date'              => $mLabel,
            'subscribers'       => $mRunSubs,
            'subsChange'        => $mSubsGain,
            'views'             => $mRunViews,
            'viewsChange'       => $mViewsGain,
            'estimatedEarnings' => $mEarnings,
        ];

        $mRunViews = max(0, $mRunViews - $mViewsGain);
        $mRunSubs  = max(0, $mRunSubs - $mSubsGain);
    }

    return [
        'activeSince' => date('F Y', $activeStartDayTs),
        'daily'       => $dailyRows,
        'monthly'     => $monthlyRows,
    ];
}

function attachWatchlistStatus(?PDO $pdo, ?int $userId, array &$payload): void
{
    $payload['watchlisted'] = false;
    if (!$pdo || !$userId || empty($payload['channel']['id'])) {
        return;
    }
    try {
        ensureWatchlistSchema($pdo);
        $cid = (string)$payload['channel']['id'];
        $stmt = $pdo->prepare('SELECT id FROM user_watchlist WHERE user_id = ? AND channel_id = ? LIMIT 1');
        $stmt->execute([$userId, $cid]);
        $payload['watchlisted'] = (bool)$stmt->fetchColumn();

        if ($payload['watchlisted']) {
            $ch = $payload['channel'];
            $m  = $payload['metrics'] ?? $ch;
            $upd = $pdo->prepare("
                UPDATE user_watchlist
                SET channel_title = ?,
                    channel_handle = ?,
                    channel_avatar = ?,
                    grade = ?,
                    latest_subscribers = ?,
                    latest_views = ?,
                    estimated_rpm = ?,
                    monthly_revenue = ?
                WHERE user_id = ? AND channel_id = ?
            ");
            $upd->execute([
                (string)($ch['title'] ?? ''),
                (string)($ch['handle'] ?? ''),
                (string)($ch['avatar'] ?? ''),
                (string)($ch['grade'] ?? 'B'),
                (int)($ch['subscribers'] ?? 0),
                (int)($ch['totalViews'] ?? 0),
                (float)($m['rpm'] ?? $ch['rpm'] ?? 0),
                (float)($m['monthlyRevenue'] ?? $ch['monthlyRevenue'] ?? 0),
                $userId,
                $cid,
            ]);
        }
    } catch (Throwable $e) {}
}

if ($apiKey === '' or strpos($apiKey, 'REPLACE_WITH') !== false or strpos($apiKey, 'PASTE_YOUR') !== false) {
    jsonOut(['ok' => false, 'error' => 'YouTube API key is not configured in config.php.', 'entitlements' => $entitlements], 500);
}

$rawQuery = trim((string)($_GET['q'] ?? $_POST['q'] ?? ''));
if ($rawQuery === '') {
    jsonOut(['ok' => false, 'error' => 'Please enter a YouTube @handle, channel URL, or channel name.', 'entitlements' => $entitlements], 400);
}

$cleanQuery = $rawQuery;
$channelId = '';
$handle = '';

if (preg_match('~youtube\.com/channel/(UC[a-zA-Z0-9_-]{20,})~i', $rawQuery, $m)) {
    $channelId = $m[1];
} elseif (preg_match('~youtube\.com/(@[a-zA-Z0-9._-]+)~i', $rawQuery, $m)) {
    $handle = $m[1];
} elseif (preg_match('~youtube\.com/(?:c/|user/)?([a-zA-Z0-9._-]+)~i', $rawQuery, $m)) {
    $cleanQuery = $m[1];
} elseif (preg_match('/^UC[a-zA-Z0-9_-]{20,}$/', $rawQuery)) {
    $channelId = $rawQuery;
} elseif (substr($rawQuery, 0, 1) === '@') {
    $handle = preg_replace('/[^a-zA-Z0-9@._-]/', '', $rawQuery);
}

$cacheKey = 'yt_audit_v19_' . md5(strtolower($channelId ?: ($handle ?: $cleanQuery)));
$cacheFile = $cacheDir . '/' . $cacheKey . '.json';
$forceRefresh = (isset($_GET['refresh']) and $_GET['refresh'] === '1');

if (!$forceRefresh and file_exists($cacheFile) and (time() - filemtime($cacheFile)) < 86400) {
    $cachedJson = @file_get_contents($cacheFile);
    if (is_string($cachedJson) and $cachedJson !== '') {
        $decodedCache = json_decode($cachedJson, true);
        if (is_array($decodedCache) and !empty($decodedCache['ok'])) {
            $decodedCache['entitlements'] = $entitlements;
            attachWatchlistStatus($pdo, $currentUserId, $decodedCache);
            jsonOut($decodedCache, 200);
        }
    }
}

if ($enforcePlanLimits) {
    $capBlock = enforceDailyAuditCap($pdo, $currentUserId, $entitlements);
    if ($capBlock !== null) {
        jsonOut($capBlock, 429);
    }

    $auditCreditCost = 5;
    if ($currentUserId and function_exists('dgConsumeCredits')) {
        $creditRes = dgConsumeCredits($pdo, $currentUserId, $auditCreditCost);
        if (!($creditRes['ok'] ?? false)) {
            jsonOut([
                'ok' => false,
                'error' => (string)($creditRes['error'] ?? 'Insufficient AI Credits.'),
                'upgrade_url' => '/pricing.php',
                'entitlements' => $entitlements,
            ], 402);
        }
        $entitlements = $creditRes['entitlements'];
    }
}

if (function_exists('logUserActivity')) {
    try {
        logUserActivity('channel_audit', '/', 'Audited channel: ' . $rawQuery . ' (plan: ' . $entitlements['plan_code'] . ')');
        if (function_exists('recordSearchedEntity')) { recordSearchedEntity('youtube', $handle ?: $rawQuery, '/'); }
    } catch (Throwable $e) {}
}

$baseUrl = 'https://www.googleapis.com/youtube/v3';
$channelItem = null;
$lastApiError = '';

if ($channelId !== '') {
    $res = ytHttpGet($baseUrl . '/channels?part=snippet,statistics,contentDetails,topicDetails&id=' . urlencode($channelId) . '&key=' . urlencode($apiKey));
    $channelItem = $res['data']['items'][0] ?? null;
    $lastApiError = (string)($res['data']['error']['message'] ?? '');
} elseif ($handle !== '') {
    $res = ytHttpGet($baseUrl . '/channels?part=snippet,statistics,contentDetails,topicDetails&forHandle=' . urlencode($handle) . '&key=' . urlencode($apiKey));
    $channelItem = $res['data']['items'][0] ?? null;
    $lastApiError = (string)($res['data']['error']['message'] ?? '');
}

if (!$channelItem and $lastApiError === '') {
    $guessedHandle = '@' . preg_replace('/[^a-zA-Z0-9._-]/', '', ltrim($cleanQuery, '@'));
    if (strlen($guessedHandle) > 2) {
        $res = ytHttpGet($baseUrl . '/channels?part=snippet,statistics,contentDetails,topicDetails&forHandle=' . urlencode($guessedHandle) . '&key=' . urlencode($apiKey));
        $channelItem = $res['data']['items'][0] ?? null;
        $lastApiError = (string)($res['data']['error']['message'] ?? '');
    }
}

if (!$channelItem and $lastApiError === '') {
    $searchRes = ytHttpGet($baseUrl . '/search?part=snippet&type=channel&maxResults=1&q=' . urlencode($cleanQuery) . '&key=' . urlencode($apiKey));
    $lastApiError = (string)($searchRes['data']['error']['message'] ?? '');
    $foundId = (string)($searchRes['data']['items'][0]['snippet']['channelId'] ?? '');
    if ($foundId !== '') {
        $res = ytHttpGet($baseUrl . '/channels?part=snippet,statistics,contentDetails,topicDetails&id=' . urlencode($foundId) . '&key=' . urlencode($apiKey));
        $channelItem = $res['data']['items'][0] ?? null;
        $lastApiError = (string)($res['data']['error']['message'] ?? '');
    }
}

if ($lastApiError !== '') {
    jsonOut(['ok' => false, 'error' => 'YouTube API Error: ' . $lastApiError, 'entitlements' => $entitlements], 400);
}

if (!$channelItem) {
    jsonOut(['ok' => false, 'error' => 'Channel not found. Try entering the exact @handle (e.g. @dgbhaktideep) or full channel URL.', 'entitlements' => $entitlements], 404);
}

$snippet = $channelItem['snippet'] ?? [];
$stats = $channelItem['statistics'] ?? [];
$topics = $channelItem['topicDetails']['topicCategories'] ?? [];
$uploadsPlaylistId = (string)($channelItem['contentDetails']['relatedPlaylists']['uploads'] ?? '');

$resolvedId   = (string)($channelItem['id'] ?? '');
$title        = (string)($snippet['title'] ?? 'Unknown Channel');
$customUrl    = (string)($snippet['customUrl'] ?? '');
$description  = (string)($snippet['description'] ?? '');
$country      = strtoupper((string)($snippet['country'] ?? 'GLOBAL'));
$publishedAt  = (string)($snippet['publishedAt'] ?? '');
$avatar       = (string)($snippet['thumbnails']['high']['url'] ?? $snippet['thumbnails']['medium']['url'] ?? $snippet['thumbnails']['default']['url'] ?? '');

$subscribers  = (int)($stats['subscriberCount'] ?? 0);
$totalViews   = (int)($stats['viewCount'] ?? 0);
$videoCount   = max(1, (int)($stats['videoCount'] ?? 1));

$blob = utf8Lower($title . ' ' . $description . ' ' . implode(' ', $topics));
$niche = 'Entertainment & Creators';
$baseRpm = 2.40;
if (preg_match('/finance|invest|stock|crypto|money|business|startup|trading/', $blob)) {
    $niche = 'Finance & Business';
    $baseRpm = 8.50;
} elseif (preg_match('/tech|software|coding|developer|ai|programming|gadget|review/', $blob)) {
    $niche = 'Tech & Developer AI';
    $baseRpm = 5.80;
} elseif (preg_match('/education|knowledge|science|history|explainer|study|upsc|jee|neet/', $blob)) {
    $niche = 'Education & Explainers';
    $baseRpm = 4.60;
} elseif (preg_match('/bhakti|spiritual|devotional|mantra|katha|religion|temple|biography|जेजुरी|खंडोबा|रामायण|महाभारत/u', $blob)) {
    $niche = 'Culture, Devotional & Biography';
    $baseRpm = 1.65;
} elseif (preg_match('/gaming|minecraft|valorant|esports|gameplay/', $blob)) {
    $niche = 'Gaming';
    $baseRpm = 1.90;
} elseif (preg_match('/music|song|bollywood|marathi|records|audio/', $blob)) {
    $niche = 'Music & Audio';
    $baseRpm = 1.40;
} elseif (preg_match('/vlog|travel|food|lifestyle|fitness|health/', $blob)) {
    $niche = 'Lifestyle, Travel & Food';
    $baseRpm = 2.80;
}

$tier1Countries = ['US', 'CA', 'GB', 'AU', 'DE', 'CH', 'NO', 'SE', 'NL', 'SG', 'AE'];
$midTierCountries = ['BR', 'MX', 'ES', 'FR', 'IT', 'JP', 'KR', 'SA', 'ZA', 'MY'];
if (in_array($country, $tier1Countries, true)) {
    $countryMult = 1.48;
    $shortsRpm   = 0.14;
} elseif (in_array($country, $midTierCountries, true)) {
    $countryMult = 0.85;
    $shortsRpm   = 0.08;
} elseif ($country === 'IN') {
    $countryMult = 0.42;
    $shortsRpm   = 0.05;
} else {
    $countryMult = 0.65;
    $shortsRpm   = 0.07;
}
$longFormRpm = round(max(0.45, $baseRpm * $countryMult), 2);

$videos = [];
$shortsViewsSum = 0;
$longFormViewsSum = 0;
$shortsUploadCount = 0;

if ($uploadsPlaylistId !== '') {
    $plRes = ytHttpGet($baseUrl . '/playlistItems?part=contentDetails&maxResults=50&playlistId=' . urlencode($uploadsPlaylistId) . '&key=' . urlencode($apiKey));
    $videoIds = [];
    foreach (($plRes['data']['items'] ?? []) as $plItem) {
        $vid = (string)($plItem['contentDetails']['videoId'] ?? '');
        if ($vid !== '') {
            $videoIds[] = $vid;
        }
    }

    if (!empty($videoIds)) {
        $vidRes = ytHttpGet($baseUrl . '/videos?part=snippet,statistics,contentDetails&id=' . urlencode(implode(',', $videoIds)) . '&key=' . urlencode($apiKey));
        foreach (($vidRes['data']['items'] ?? []) as $vItem) {
            $vId      = (string)($vItem['id'] ?? '');
            $vSnip    = $vItem['snippet'] ?? [];
            $vStat    = $vItem['statistics'] ?? [];
            $vContent = $vItem['contentDetails'] ?? [];
            $vTitle   = (string)($vSnip['title'] ?? '');
            $vDesc    = (string)($vSnip['description'] ?? '');
            $vTags    = is_array($vSnip['tags'] ?? null) ? $vSnip['tags'] : [];
            $vViews   = (int)($vStat['viewCount'] ?? 0);
            $vLikes   = (int)($vStat['likeCount'] ?? 0);
            $vComments = (int)($vStat['commentCount'] ?? 0);
            $vPub     = (string)($vSnip['publishedAt'] ?? '');
            $vThumb   = (string)($vSnip['thumbnails']['high']['url'] ?? $vSnip['thumbnails']['medium']['url'] ?? $vSnip['thumbnails']['default']['url'] ?? '');
            $durationSec = parseIso8601Duration((string)($vContent['duration'] ?? ''));

            $hasShortTag = (preg_match('/#shorts?\b/i', $vTitle . ' ' . $vDesc . ' ' . implode(' ', $vTags)) === 1);
            $isShort = ($durationSec > 0 and ($durationSec <= 60 or ($durationSec <= 180 and $hasShortTag)));

            if ($isShort) {
                $shortsViewsSum += $vViews;
                $shortsUploadCount++;
            } else {
                $longFormViewsSum += $vViews;
            }

            $vSeo = calculateVideoSeoScore($vTitle, $vDesc, $vTags);
            $vEng = $vViews > 0 ? round((($vLikes + $vComments) / $vViews) * 100, 2) : 0.0;

            $videos[] = [
                'id' => $vId,
                'videoId' => $vId,
                'title' => $vTitle,
                'publishedAt' => $vPub,
                'published' => $vPub,
                'date' => $vPub !== '' ? date('M j, Y', strtotime($vPub)) : '',
                'thumbnail' => $vThumb,
                'thumb' => $vThumb,
                'durationSec' => $durationSec,
                'isShort' => $isShort,
                'format' => $isShort ? 'Short' : 'Long-Form',
                'views' => $vViews,
                'viewCount' => $vViews,
                'likes' => $vLikes,
                'likeCount' => $vLikes,
                'comments' => $vComments,
                'commentCount' => $vComments,
                'engagement' => $vEng,
                'engagementRate' => $vEng,
                'engagement_rate' => $vEng,
                'tags' => $vTags,
                'tagCount' => count($vTags),
                'seoScore' => $vSeo,
                'seo' => $vSeo,
                'url' => 'https://www.youtube.com/watch?v=' . $vId,
            ];
        }
    }
}

$viewList = array_column($videos, 'views');
sort($viewList);
$countV = count($viewList);
if ($countV > 0) {
    $mid = (int)floor($countV / 2);
    $medianViews = ($countV % 2 === 0) ? (int)round(($viewList[$mid - 1] + $viewList[$mid]) / 2) : (int)$viewList[$mid];
} else {
    $medianViews = (int)round($totalViews / $videoCount);
}
$medianViews = max(1, $medianViews);

$sumRecentViews = 0;
$sumRecentEng = 0;
$sumSeo = 0;
$outlierCount = 0;
foreach ($videos as &$v) {
    $ratio = round($v['views'] / $medianViews, 2);
    $ratioFormatted = number_format($ratio, 2, '.', '');
    $v['outlier'] = $ratio;
    $v['outlierRatio'] = $ratio;
    $v['outlier_ratio'] = $ratio;
    $v['outlierMultiplier'] = $ratio;
    $v['outlier_multiplier'] = $ratio;
    $v['outlierScore'] = $ratio;
    $v['outlierLabel'] = $ratioFormatted . 'x';
    $v['multiplier'] = $ratio;
    $v['ratio'] = $ratio;
    $v['score'] = $ratio;
    $v['isOutlier'] = ($ratio >= 2.0);
    if ($v['isOutlier']) {
        $outlierCount++;
    }
    $sumRecentViews += $v['views'];
    $sumRecentEng += ($v['likes'] + $v['comments']);
    $sumSeo += $v['seoScore'];
}
unset($v);

usort($videos, static function (array $a, array $b): int {
    return $b['outlierRatio'] <=> $a['outlierRatio'];
});

if ($sumRecentViews > $totalViews) {
    $totalViews = $sumRecentViews;
}

$totalSampledViews = $shortsViewsSum + $longFormViewsSum;
if ($totalSampledViews > 0) {
    $shortsViewShare = $shortsViewsSum / $totalSampledViews;
} elseif ($countV > 0) {
    $shortsViewShare = $shortsUploadCount / $countV;
} else {
    $shortsViewShare = 0.0;
}

$viewsPerSub = $subscribers > 0 ? ($totalViews / $subscribers) : 0;
if ($viewsPerSub >= 250 and $totalViews >= 5000000) {
    $shortsViewShare = max($shortsViewShare, 0.92);
} elseif ($viewsPerSub >= 120 and $totalViews >= 1000000) {
    $shortsViewShare = max($shortsViewShare, 0.78);
}

$longFormViewShare = max(0.0, 1.0 - $shortsViewShare);
$estimatedRpm = round(max(0.04, ($longFormViewShare * $longFormRpm) + ($shortsViewShare * $shortsRpm)), 2);

$avgViewsPerVideo = $countV > 0 ? (int)round($sumRecentViews / $countV) : (int)round($totalViews / $videoCount);
$engagementRate = $sumRecentViews > 0 ? round(($sumRecentEng / $sumRecentViews) * 100, 2) : 0.0;
$avgSeoScore = $countV > 0 ? (int)round($sumSeo / $countV) : 50;

$monthlyViews = 0;
if ($countV >= 2) {
    $newestTs = strtotime((string)$videos[0]['publishedAt']) ?: time();
    $oldestTs = strtotime((string)$videos[$countV - 1]['publishedAt']) ?: ($newestTs - 30 * 86400);
    $spanDays = max(7, abs($newestTs - $oldestTs) / 86400);
    $uploadsPerMonth = min(60, max(1, ($countV / $spanDays) * 30));
    $monthlyViews = (int)round($avgViewsPerVideo * $uploadsPerMonth);
}
if ($monthlyViews <= 0) {
    $ageMonths = 12;
    if ($publishedAt !== '') {
        $createdTs = strtotime($publishedAt);
        if ($createdTs) {
            $ageMonths = max(1, (int)round((time() - $createdTs) / (30 * 86400)));
        }
    }
    $monthlyViews = max($avgViewsPerVideo, (int)round($totalViews / $ageMonths));
}

$isYppAdEligible = ($subscribers >= 1000 and $totalViews >= 10000);
$potentialMonthlyRevenue = round(($monthlyViews / 1000) * $estimatedRpm, 2);

if ($isYppAdEligible) {
    $estMonthlyRevenue = $potentialMonthlyRevenue;
    $estAnnualRevenue  = round($estMonthlyRevenue * 12, 2);
    $monetizationStatus = 'YPP Ad-Eligible';
} else {
    $estMonthlyRevenue = 0;
    $estAnnualRevenue  = 0;
    $monetizationStatus = 'Not Monetized (<1K Subs)';
}

$handleDisplay = $customUrl !== '' ? $customUrl : ('@' . preg_replace('/\s+/', '', strtolower($title)));



function computeSponsorshipRateCard(
    int $subscribers,
    int $medianViews,
    int $avgViewsPerVideo,
    float $engagementRate,
    string $country,
    string $niche,
    float $longFormRpm,
    float $shortsViewShare,
    string $title,
    string $handle
): array {
    // Use blended realistic view expectation (median weighted higher than average to exclude outliers)
    $expectedViews = max(250, (int)round(($medianViews * 0.65) + ($avgViewsPerVideo * 0.35)));

    // Market CPM multiplier by audience country & niche
    $tier1 = ['US', 'CA', 'GB', 'AU', 'DE', 'CH', 'NO', 'SE', 'NL', 'SG', 'AE'];
    $midTier = ['BR', 'MX', 'ES', 'FR', 'IT', 'JP', 'KR', 'SA', 'ZA', 'MY'];
    if (in_array($country, $tier1, true)) {
        $baseCpm = 24.0;
    } elseif (in_array($country, $midTier, true)) {
        $baseCpm = 14.0;
    } elseif ($country === 'IN') {
        $baseCpm = 7.5;
    } else {
        $baseCpm = 10.0;
    }

    if (stripos($niche, 'Finance') !== false) $baseCpm *= 1.55;
    elseif (stripos($niche, 'Tech') !== false) $baseCpm *= 1.35;
    elseif (stripos($niche, 'Education') !== false) $baseCpm *= 1.15;

    // Engagement multiplier (0.85x to 1.45x)
    $engMult = min(1.45, max(0.85, 0.90 + ($engagementRate * 0.08)));
    $effectiveCpm = round($baseCpm * $engMult, 2);

    $midRollBase = max(40, (int)round(($expectedViews / 1000) * $effectiveCpm));
    $dedicatedBase = max(90, (int)round($midRollBase * 2.15));
    $shortBase = max(25, (int)round($midRollBase * 0.42));
    $bundleBase = max(110, (int)round(($midRollBase + ($shortBase * 2)) * 0.88));

    $round5 = static fn(float $v): int => max(25, (int)(round($v / 5) * 5));

    $pitch = "Hi [Brand Name] Team,\n\n"
        . "I'm reaching out from {$title} ({$handle}) — a {$niche} channel averaging "
        . number_format($expectedViews) . " views per upload with a "
        . number_format($engagementRate, 2) . "% engagement rate and "
        . number_format($subscribers) . " subscribers.\n\n"
        . "I'd love to feature [Product Name] in an upcoming video. My standard creator rates are:\n"
        . "• 60-sec Mid-Roll Integration: $" . number_format($round5($midRollBase * 0.85)) . " – $" . number_format($round5($midRollBase * 1.25)) . "\n"
        . "• Dedicated Video: $" . number_format($round5($dedicatedBase * 0.85)) . " – $" . number_format($round5($dedicatedBase * 1.25)) . "\n"
        . "• YouTube Short: $" . number_format($round5($shortBase * 0.85)) . " – $" . number_format($round5($shortBase * 1.25)) . "\n\n"
        . "Happy to share audience demographics and book a slot for next month. Let me know if you'd like to collaborate!\n\n"
        . "Best,\n{$title}";

    return [
        'expectedViews' => $expectedViews,
        'effectiveCpm' => $effectiveCpm,
        'midRoll' => ['min' => $round5($midRollBase * 0.85), 'max' => $round5($midRollBase * 1.25)],
        'dedicated' => ['min' => $round5($dedicatedBase * 0.85), 'max' => $round5($dedicatedBase * 1.25)],
        'short' => ['min' => $round5($shortBase * 0.85), 'max' => $round5($shortBase * 1.25)],
        'bundle' => ['min' => $round5($bundleBase * 0.85), 'max' => $round5($bundleBase * 1.25)],
        'pitchEmail' => $pitch,
    ];
}

function computeRevenueLeakDiagnostic(
    array $videos,
    int $subscribers,
    int $monthlyViews,
    float $longFormRpm,
    float $shortsRpm,
    float $shortsViewShare,
    int $avgSeoScore,
    bool $isYppAdEligible,
    float $potentialMonthlyRevenue
): array {
    $leaks = [];
    $totalMonthlyUpside = 0.0;

    $longCount = 0;
    $shortMidrollMissed = 0;
    $lowSeoCount = 0;
    $noLinkCount = 0;
    foreach ($videos as $v) {
        if (empty($v['isShort'])) {
            $longCount++;
            $dur = (int)($v['durationSec'] ?? 0);
            if ($dur >= 180 && $dur < 480) {
                $shortMidrollMissed++;
            }
        }
        if ((int)($v['seoScore'] ?? 0) < 72) {
            $lowSeoCount++;
        }
    }

    // Leak 1: Sub-8-Minute Videos (Missing Mid-Roll Ads)
    if ($longCount >= 3 && $shortMidrollMissed >= 2) {
        $ratio = $shortMidrollMissed / max(1, $longCount);
        $baseRev = $isYppAdEligible ? (($monthlyViews * (1 - $shortsViewShare)) / 1000 * $longFormRpm) : $potentialMonthlyRevenue;
        $upside = round(max(15.0, $baseRev * 0.28 * $ratio), 2);
        $totalMonthlyUpside += $upside;
        $leaks[] = [
            'id' => 'midroll_gap',
            'severity' => 'high',
            'title' => $shortMidrollMissed . ' long-form video(s) under 8 minutes',
            'impact' => 'Missing YouTube mid-roll ad slots (typically 25–35% higher RPM).',
            'fix' => 'Extend core tutorials/stories past 8:05 with natural chapter transitions.',
            'monthlyUpside' => $upside,
        ];
    }

    // Leak 2: Low SEO / Discoverability Score
    if ($avgSeoScore < 76 && count($videos) > 0) {
        $gapPts = 82 - $avgSeoScore;
        $upliftPct = min(0.35, max(0.08, $gapPts * 0.012));
        $baseRev = max(25.0, $potentialMonthlyRevenue);
        $upside = round($baseRev * $upliftPct, 2);
        $totalMonthlyUpside += $upside;
        $leaks[] = [
            'id' => 'seo_gap',
            'severity' => $avgSeoScore < 60 ? 'high' : 'medium',
            'title' => 'Average SEO score is ' . $avgSeoScore . '/100 (' . $lowSeoCount . ' videos under 72)',
            'impact' => 'Weaker titles, descriptions, and tags limit browse & search impressions.',
            'fix' => 'Use the High-CTR Title & Tag Generator below to refresh your top 10 uploads.',
            'monthlyUpside' => $upside,
        ];
    }

    // Leak 3: Shorts-Heavy RPM Dilution
    if ($shortsViewShare >= 0.60 && $monthlyViews >= 10000) {
        $shiftViews = $monthlyViews * 0.15;
        $rpmDiff = max(0.40, $longFormRpm - $shortsRpm);
        $upside = round(($shiftViews / 1000) * $rpmDiff, 2);
        $totalMonthlyUpside += $upside;
        $leaks[] = [
            'id' => 'shorts_dilution',
            'severity' => 'medium',
            'title' => round($shortsViewShare * 100) . '% of views come from Shorts ($' . number_format($shortsRpm, 2) . ' RPM)',
            'impact' => 'Long-form pays ~' . number_format($longFormRpm / max(0.01, $shortsRpm), 1) . 'x more per 1,000 views.',
            'fix' => 'Link top Shorts to related 8+ minute long-form videos using Related Video pins.',
            'monthlyUpside' => $upside,
        ];
    }

    // Leak 4: Pre-YPP Monetization Unlock
    if (!$isYppAdEligible && $subscribers < 1000) {
        $remaining = 1000 - $subscribers;
        $upside = round(max(20.0, $potentialMonthlyRevenue), 2);
        $totalMonthlyUpside += $upside;
        $leaks[] = [
            'id' => 'ypp_unlock',
            'severity' => 'high',
            'title' => number_format($remaining) . ' subscribers away from YPP ad revenue',
            'impact' => 'AdSense sharing is locked until 1,000 subscribers (plus 4K watch hrs or 10M Shorts views).',
            'fix' => 'Add affiliate/product links in descriptions now to monetize before YPP.',
            'monthlyUpside' => $upside,
        ];
    }

    return [
        'leakCount' => count($leaks),
        'totalMonthlyUpside' => round($totalMonthlyUpside, 2),
        'totalAnnualUpside' => round($totalMonthlyUpside * 12, 2),
        'leaks' => $leaks,
    ];
}

$sponsorshipRates = computeSponsorshipRateCard(
    $subscribers,
    $medianViews,
    $avgViewsPerVideo,
    $engagementRate,
    $country,
    $niche,
    $longFormRpm,
    $shortsViewShare,
    $title,
    $handleDisplay
);

$revenueLeaks = computeRevenueLeakDiagnostic(
    $videos,
    $subscribers,
    $monthlyViews,
    $longFormRpm,
    $shortsRpm,
    $shortsViewShare,
    $avgSeoScore,
    $isYppAdEligible,
    $potentialMonthlyRevenue
);

$historyLedger = buildChannelHistoryLedger(
    $resolvedId,
    $subscribers,
    $totalViews,
    $monthlyViews,
    $estimatedRpm,
    $isYppAdEligible,
    $videos,
    $publishedAt,
    $videoCount,
    $handleDisplay
);

$engConfidence = min(1.0, $sumRecentViews / 2500);
$effectiveEng  = min(10.0, $engagementRate) * $engConfidence;

$subPts  = min(25.0, max(0.0, log10(max(1, $subscribers)) * 4.2));
$viewPts = min(18.0, max(0.0, log10(max(1, $totalViews)) * 2.6))
         + min(12.0, max(0.0, log10(max(1, $avgViewsPerVideo)) * 2.4));
$engPts  = min(20.0, $effectiveEng * 3.2);
$seoPts  = min(25.0, $avgSeoScore * 0.25);

$composite = $subPts + $viewPts + $engPts + $seoPts;

if ($composite >= 84 and $subscribers >= 50000 and $totalViews >= 500000) {
    $grade = 'A+';
    $gradeLabel = 'Elite Momentum';
} elseif ($composite >= 74 and $subscribers >= 10000 and $totalViews >= 100000) {
    $grade = 'A';
    $gradeLabel = 'High Growth';
} elseif ($composite >= 62 and $subscribers >= 1000 and $totalViews >= 10000) {
    $grade = 'B+';
    $gradeLabel = 'Strong Momentum';
} elseif ($composite >= 48 and $subscribers >= 100 and $totalViews >= 1000) {
    $grade = 'B';
    $gradeLabel = 'Developing Channel';
} elseif ($subscribers < 100 or $totalViews < 1000) {
    $grade = 'C+';
    $gradeLabel = 'Early Stage';
} else {
    $grade = 'C+';
    $gradeLabel = 'Growing Channel';
}

$annualSubGain = max(120, (int)round(($monthlyViews * 12) * 0.008));
$y1Subs = $subscribers + $annualSubGain;
$y3Subs = $subscribers + (int)round($annualSubGain * 3.4);
$y5Subs = $subscribers + (int)round($annualSubGain * 6.2);

$y1Views = $totalViews + ($monthlyViews * 12);
$y3Views = $totalViews + (int)round($monthlyViews * 12 * 3.3);
$y5Views = $totalViews + (int)round($monthlyViews * 12 * 5.8);

$forecastSeries = [
    [
        'years' => 0,
        'label' => 'Current (0-Year)',
        'year' => '0',
        'subs' => $subscribers,
        'subscribers' => $subscribers,
        'projectedSubs' => $subscribers,
        'projectedSubscribers' => $subscribers,
        'estimatedSubscribers' => $subscribers,
        'views' => $totalViews,
        'totalViews' => $totalViews,
        'cumulativeViews' => $totalViews,
        'projectedViews' => $totalViews,
        'estimatedViews' => $totalViews,
    ],
    [
        'years' => 1,
        'label' => '1-Year Milestone',
        'year' => '1',
        'subs' => $y1Subs,
        'subscribers' => $y1Subs,
        'projectedSubs' => $y1Subs,
        'projectedSubscribers' => $y1Subs,
        'estimatedSubscribers' => $y1Subs,
        'views' => $y1Views,
        'totalViews' => $y1Views,
        'cumulativeViews' => $y1Views,
        'projectedViews' => $y1Views,
        'estimatedViews' => $y1Views,
    ],
    [
        'years' => 3,
        'label' => '3-Year Milestone',
        'year' => '3',
        'subs' => $y3Subs,
        'subscribers' => $y3Subs,
        'projectedSubs' => $y3Subs,
        'projectedSubscribers' => $y3Subs,
        'estimatedSubscribers' => $y3Subs,
        'views' => $y3Views,
        'totalViews' => $y3Views,
        'cumulativeViews' => $y3Views,
        'projectedViews' => $y3Views,
        'estimatedViews' => $y3Views,
    ],
    [
        'years' => 5,
        'label' => '5-Year Milestone',
        'year' => '5',
        'subs' => $y5Subs,
        'subscribers' => $y5Subs,
        'projectedSubs' => $y5Subs,
        'projectedSubscribers' => $y5Subs,
        'estimatedSubscribers' => $y5Subs,
        'views' => $y5Views,
        'totalViews' => $y5Views,
        'cumulativeViews' => $y5Views,
        'projectedViews' => $y5Views,
        'estimatedViews' => $y5Views,
    ],
];

$forecast = [
    'currentSubs'  => $subscribers,
    'year1Subs'    => $y1Subs,
    'year3Subs'    => $y3Subs,
    'year5Subs'    => $y5Subs,
    'currentViews' => $totalViews,
    'year1Views'   => $y1Views,
    'year3Views'   => $y3Views,
    'year5Views'   => $y5Views,
    'series'       => $forecastSeries,
    'timeline'     => $forecastSeries,
];

$response = [
    'ok' => true,
    'channel' => [
        'id' => $resolvedId,
        'title' => $title,
        'handle' => $handleDisplay,
        'customUrl' => $handleDisplay,
        'description' => $description,
        'country' => $country,
        'niche' => $niche,
        'grade' => $grade,
        'gradeLabel' => $gradeLabel,
        'gradeText' => $gradeLabel,
        'gradeDescription' => $gradeLabel,
        'ratingLabel' => $gradeLabel,
        'tierLabel' => $gradeLabel,
        'statusLabel' => $gradeLabel,
        'monetized' => $isYppAdEligible,
        'isMonetized' => $isYppAdEligible,
        'monetizationStatus' => $monetizationStatus,
        'yppSubProgress' => min(100, round(($subscribers / 1000) * 100, 1)),
        'shortsSharePct' => round($shortsViewShare * 100, 1),
        'longFormRpm' => $longFormRpm,
        'shortsRpm' => $shortsRpm,
        'rpm' => $isYppAdEligible ? $estimatedRpm : 0,
        'blendedRpm' => $isYppAdEligible ? $estimatedRpm : 0,
        'potentialRpm' => $estimatedRpm,
        'publishedAt' => $publishedAt,
        'avatar' => $avatar,
        'thumbnail' => $avatar,
        'url' => 'https://www.youtube.com/channel/' . $resolvedId,
        'subscribers' => $subscribers,
        'totalViews' => $totalViews,
        'videoCount' => $videoCount,
        'avgViews' => $avgViewsPerVideo,
        'avgViewsPerVideo' => $avgViewsPerVideo,
        'medianViews' => $medianViews,
        'monthlyViews' => $monthlyViews,
        'estMonthlyViews' => $monthlyViews,
        'monthlyRevenue' => $estMonthlyRevenue,
        'estMonthlyRevenue' => $estMonthlyRevenue,
        'annualRevenue' => $estAnnualRevenue,
        'estAnnualRevenue' => $estAnnualRevenue,
        'potentialMonthlyRevenue' => $potentialMonthlyRevenue,
        'seoScore' => $avgSeoScore,
        'avgSeoScore' => $avgSeoScore,
        'engagementRate' => $engagementRate,
        'engagement_rate' => $engagementRate,
        'avgEngagement' => $engagementRate,
        'avgEngagementRate' => $engagementRate,
        'avg_engagement_rate' => $engagementRate,
        'engagement' => $engagementRate,
        'engRate' => $engagementRate,
    ],
    'metrics' => [
        'grade' => $grade,
        'gradeLabel' => $gradeLabel,
        'gradeText' => $gradeLabel,
        'gradeDescription' => $gradeLabel,
        'ratingLabel' => $gradeLabel,
        'niche' => $niche,
        'monetized' => $isYppAdEligible,
        'monetizationStatus' => $monetizationStatus,
        'shortsSharePct' => round($shortsViewShare * 100, 1),
        'longFormRpm' => $longFormRpm,
        'shortsRpm' => $shortsRpm,
        'rpm' => $isYppAdEligible ? $estimatedRpm : 0,
        'blendedRpm' => $isYppAdEligible ? $estimatedRpm : 0,
        'estimatedRpm' => $isYppAdEligible ? $estimatedRpm : 0,
        'potentialRpm' => $estimatedRpm,
        'medianViews' => $medianViews,
        'avgViews' => $avgViewsPerVideo,
        'avgViewsPerVideo' => $avgViewsPerVideo,
        'avgRecentViews' => $avgViewsPerVideo,
        'monthlyViews' => $monthlyViews,
        'estMonthlyViews' => $monthlyViews,
        'monthlyRevenue' => $estMonthlyRevenue,
        'estMonthlyRevenue' => $estMonthlyRevenue,
        'annualRevenue' => $estAnnualRevenue,
        'estAnnualRevenue' => $estAnnualRevenue,
        'potentialMonthlyRevenue' => $potentialMonthlyRevenue,
        'engagementRate' => $engagementRate,
        'engagement_rate' => $engagementRate,
        'avgEngagement' => $engagementRate,
        'avgEngagementRate' => $engagementRate,
        'avg_engagement_rate' => $engagementRate,
        'engagement' => $engagementRate,
        'engRate' => $engagementRate,
        'seoScore' => $avgSeoScore,
        'avgSeoScore' => $avgSeoScore,
        'outlierCount' => $outlierCount,
    ],
    'sponsorshipRates' => $sponsorshipRates,
    'revenueLeaks' => $revenueLeaks,
    'history' => $historyLedger,
    'forecast' => $forecast,
    'projections' => $forecastSeries,
    'videos' => $videos,
    'recentVideos' => $videos,
    'entitlements' => $entitlements,
];

$encoded = json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
if (is_string($encoded)) {
    @file_put_contents($cacheFile, $encoded, LOCK_EX);
}
attachWatchlistStatus($pdo, $currentUserId, $response);
jsonOut($response, 200);
