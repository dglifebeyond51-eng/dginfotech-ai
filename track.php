<?php
// public_html/track.php — Bot-Filtered Email Open & Human Click Tracker for auto_leads
require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$lid    = (int)($_GET['lid'] ?? 0);
$type   = (string)($_GET['t'] ?? 'click');
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$ua     = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
$pdo    = getDB();

// Detect common email security link scanners & headless prefetchers
function isEmailSecurityBot(string $ua, string $method): bool {
    if ($method === 'HEAD' || $ua === '') {
        return true;
    }
    return (bool)preg_match(
        '/(mimecast|proofpoint|barracuda|safelinks|microsoft\s*office|symantec|forcepoint|fortimail|trend\s*micro|sophos|spamassassin|cisco|ironport|messagelabs|mailscanner|bot|crawl|spider|preview|curl\/|python-requests|go-http-client|wget\/|headlesschrome)/i',
        $ua
    );
}

$isBot = isEmailSecurityBot($ua, $method);

if ($lid > 0 && !$isBot) {
    try {
        if ($type === 'open') {
            $pdo->prepare("
                UPDATE auto_leads
                SET opened_at = COALESCE(opened_at, NOW()),
                    open_count = open_count + 1
                WHERE id = ?
            ")->execute([$lid]);
        } elseif ($type === 'human_click') {
            // Only fired via real browser JavaScript beacon on geo-audit.php
            $pdo->prepare("
                UPDATE auto_leads
                SET clicked_at = COALESCE(clicked_at, NOW()),
                    click_count = click_count + 1
                WHERE id = ?
            ")->execute([$lid]);
            header('Content-Type: application/json; charset=utf-8');
            echo '{"ok":true}';
            exit;
        }
    } catch (Throwable $e) {
        // fail silently so redirect/pixel never breaks
    }
}

if ($type === 'open') {
    header('Content-Type: image/gif');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    exit;
}

if ($type === 'human_click') {
    header('Content-Type: application/json; charset=utf-8');
    echo '{"ok":false,"bot":true}';
    exit;
}

// Redirect to GEO audit page (human click is recorded only after JS beacon fires there)
$url  = trim((string)($_GET['url'] ?? ''));
$dest = (defined('SITE_URL') ? SITE_URL : '') . '/geo-audit?url=' . urlencode($url) . ($lid > 0 ? '&lid=' . $lid : '');
header('Location: ' . $dest, true, 302);
exit;
