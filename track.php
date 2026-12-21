<?php
// public_html/track.php — Tracks email opens & link clicks for auto_leads
require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$lid  = (int)($_GET['lid'] ?? 0);
$type = (string)($_GET['t'] ?? 'click');
$pdo  = getDB();

if ($lid > 0) {
    try {
        if ($type === 'open') {
            $pdo->prepare("
                UPDATE auto_leads
                SET opened_at = COALESCE(opened_at, NOW()),
                    open_count = open_count + 1
                WHERE id = ?
            ")->execute([$lid]);
        } else {
            $pdo->prepare("
                UPDATE auto_leads
                SET clicked_at = COALESCE(clicked_at, NOW()),
                    click_count = click_count + 1
                WHERE id = ?
            ")->execute([$lid]);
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

// Redirect to the GEO audit page (passing lid so geo-audit.php knows who they are)
$url = trim((string)($_GET['url'] ?? ''));
$dest = (defined('SITE_URL') ? SITE_URL : '') . '/geo-audit?url=' . urlencode($url) . ($lid > 0 ? '&lid=' . $lid : '');
header('Location: ' . $dest, true, 302);
exit;
