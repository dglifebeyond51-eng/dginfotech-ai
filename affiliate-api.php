<?php
// affiliate-api.php — Backend API for DG Affiliate Manager (Products, Matching, Backups & Restore)
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

function affJson(array $data, int $code = 200): void
{
    if (ob_get_level() > 0) ob_clean();
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$user = currentUser();
if (!$user) {
    affJson(['ok' => false, 'auth_required' => true, 'error' => 'Please sign in to use Affiliate Manager.'], 401);
}
$userId = (int)$user['id'];
$pdo = getDB();

// Ensure tables exist
$pdo->exec("
    CREATE TABLE IF NOT EXISTS affiliate_products (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        category VARCHAR(80) NOT NULL DEFAULT 'General',
        keywords VARCHAR(255) NOT NULL DEFAULT '',
        product_name VARCHAR(180) NOT NULL,
        affiliate_url VARCHAR(500) NOT NULL,
        promo_text_en VARCHAR(300) NOT NULL DEFAULT '',
        promo_text_hi VARCHAR(300) NOT NULL DEFAULT '',
        promo_text_mr VARCHAR(300) NOT NULL DEFAULT '',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_aff_prod_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS video_description_backups (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        video_id VARCHAR(32) NOT NULL,
        original_title VARCHAR(255) NOT NULL DEFAULT '',
        original_description TEXT NULL,
        original_tags_json TEXT NULL,
        original_category_id VARCHAR(16) NOT NULL DEFAULT '',
        backed_up_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_user_video_backup (user_id, video_id),
        INDEX idx_aff_bkp_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS affiliate_update_jobs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        video_id VARCHAR(32) NOT NULL,
        video_title VARCHAR(255) NOT NULL DEFAULT '',
        matched_product_id BIGINT UNSIGNED NULL,
        matched_product_name VARCHAR(180) NOT NULL DEFAULT '',
        proposed_description TEXT NULL,
        status VARCHAR(32) NOT NULL DEFAULT 'preview',
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_user_video_job (user_id, video_id),
        INDEX idx_aff_job_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$action = strtolower(trim((string)($_GET['action'] ?? $_POST['action'] ?? '')));
$input = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($input)) $input = $_POST;

if ($action === 'list_products') {
    $stmt = $pdo->prepare('SELECT * FROM affiliate_products WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$userId]);
    affJson(['ok' => true, 'products' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'add_product') {
    $cat   = substr(trim((string)($input['category'] ?? 'General')), 0, 80);
    $kw    = substr(trim((string)($input['keywords'] ?? '')), 0, 255);
    $name  = substr(trim((string)($input['product_name'] ?? '')), 0, 180);
    $url   = substr(trim((string)($input['affiliate_url'] ?? '')), 0, 500);
    $en    = substr(trim((string)($input['promo_text_en'] ?? '')), 0, 300);
    $hi    = substr(trim((string)($input['promo_text_hi'] ?? '')), 0, 300);
    $mr    = substr(trim((string)($input['promo_text_mr'] ?? '')), 0, 300);

    if ($name === '' || $url === '' || !preg_match('~^https?://~i', $url)) {
        affJson(['ok' => false, 'error' => 'Product name and a valid https:// affiliate URL are required.'], 400);
    }

    $ins = $pdo->prepare('INSERT INTO affiliate_products (user_id, category, keywords, product_name, affiliate_url, promo_text_en, promo_text_hi, promo_text_mr) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $ins->execute([$userId, $cat, $kw, $name, $url, $en, $hi, $mr]);
    affJson(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
}

if ($action === 'delete_product') {
    $pid = (int)($input['id'] ?? 0);
    $del = $pdo->prepare('DELETE FROM affiliate_products WHERE id = ? AND user_id = ?');
    $del->execute([$pid, $userId]);
    affJson(['ok' => true]);
}

if ($action === 'preview_matches') {
    $channelHandle = trim((string)($input['handle'] ?? ''));
    if ($channelHandle === '') {
        affJson(['ok' => false, 'error' => 'Enter a YouTube @handle to scan videos.'], 400);
    }

    $stmt = $pdo->prepare('SELECT * FROM affiliate_products WHERE user_id = ? AND is_active = 1');
    $stmt->execute([$userId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($products)) {
        affJson(['ok' => false, 'error' => 'Add at least one affiliate product first.'], 400);
    }

    // Reuse existing /api.php audit engine over HTTP for the channel's recent videos
    $apiUrl = (defined('SITE_URL') ? SITE_URL : 'https://dginfotech.ai') . '/api.php?q=' . urlencode($channelHandle);
    $ctx = stream_context_create(['http' => ['timeout' => 15, 'ignore_errors' => true]]);
    $raw = @file_get_contents($apiUrl, false, $ctx);
    $data = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($data) || empty($data['ok']) || empty($data['videos'])) {
        affJson(['ok' => false, 'error' => 'Could not fetch videos for ' . $channelHandle . '.'], 404);
    }

    $matches = [];
    foreach ($data['videos'] as $v) {
        $vidId = (string)($v['id'] ?? '');
        $vTitle = (string)($v['title'] ?? '');
        $vTags = implode(' ', is_array($v['tags'] ?? null) ? $v['tags'] : []);
        $haystack = mb_strtolower($vTitle . ' ' . $vTags, 'UTF-8');

        $bestProd = null;
        foreach ($products as $prod) {
            $kws = array_filter(array_map('trim', explode(',', mb_strtolower($prod['keywords'] . ',' . $prod['category'], 'UTF-8'))));
            foreach ($kws as $kw) {
                if (mb_strlen($kw, 'UTF-8') >= 3 && mb_strpos($haystack, $kw, 0, 'UTF-8') !== false) {
                    $bestProd = $prod;
                    break 2;
                }
            }
        }

        if ($bestProd) {
            $block = "\n\n--- Recommended Resource ---\n"
                   . ($bestProd['promo_text_en'] !== '' ? $bestProd['promo_text_en'] . "\n" : '')
                   . ($bestProd['promo_text_hi'] !== '' ? $bestProd['promo_text_hi'] . "\n" : '')
                   . ($bestProd['promo_text_mr'] !== '' ? $bestProd['promo_text_mr'] . "\n" : '')
                   . $bestProd['product_name'] . ': ' . $bestProd['affiliate_url'];

            $matches[] = [
                'video_id' => $vidId,
                'video_title' => $vTitle,
                'product_id' => (int)$bestProd['id'],
                'product_name' => $bestProd['product_name'],
                'affiliate_url' => $bestProd['affiliate_url'],
                'append_block' => $block,
                'already_exists' => false,
            ];

            // Save backup & preview job record safely
            $bkp = $pdo->prepare('INSERT IGNORE INTO video_description_backups (user_id, video_id, original_title, original_description) VALUES (?, ?, ?, ?)');
            $bkp->execute([$userId, $vidId, $vTitle, '']);

            $job = $pdo->prepare('INSERT INTO affiliate_update_jobs (user_id, video_id, video_title, matched_product_id, matched_product_name, proposed_description, status) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE matched_product_id = VALUES(matched_product_id), matched_product_name = VALUES(matched_product_name), proposed_description = VALUES(proposed_description)');
            $job->execute([$userId, $vidId, $vTitle, (int)$bestProd['id'], $bestProd['product_name'], $block, 'pending_preview']);
        }
    }

    affJson(['ok' => true, 'channel' => $data['channel']['title'] ?? $channelHandle, 'totalScanned' => count($data['videos']), 'matches' => $matches]);
}

if ($action === 'list_backups') {
    $stmt = $pdo->prepare('SELECT * FROM affiliate_update_jobs WHERE user_id = ? ORDER BY updated_at DESC LIMIT 100');
    $stmt->execute([$userId]);
    affJson(['ok' => true, 'jobs' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

affJson(['ok' => false, 'error' => 'Invalid action.'], 400);
