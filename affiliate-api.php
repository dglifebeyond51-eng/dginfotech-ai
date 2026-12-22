<?php
// affiliate-api.php — Dynamic AI Affiliate Manager (YouTube + Gemini Auto-Discovery, Products, Backups & Jobs)
ob_start();
@set_time_limit(45);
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

// Fetch channel videos via existing /api.php
function affFetchChannelData(string $handle): ?array
{
    // 1. Fast path: read local audit cache directly to avoid loopback HTTP timeouts
    $clean = strtolower(preg_replace('/[^a-zA-Z0-9@._-]/', '', trim($handle)));
    $cacheFiles = glob(__DIR__ . '/cache/yt_audit_*_' . md5($clean) . '.json');
    if (!empty($cacheFiles)) {
        usort($cacheFiles, static fn($a, $b) => filemtime($b) <=> filemtime($a));
        $cached = json_decode((string)@file_get_contents($cacheFiles[0]), true);
        if (is_array($cached) && !empty($cached['ok'])) {
            return $cached;
        }
    }

    // 2. Fallback: cURL request with strict timeout
    $base = defined('SITE_URL') ? rtrim(SITE_URL, '/') : 'https://dginfotech.ai';
    $url = $base . '/api.php?q=' . urlencode($handle);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        return (is_array($data) && !empty($data['ok'])) ? $data : null;
    }
    return null;
}

// Call Gemini API for dynamic high-converting affiliate suggestions
function affSuggestWithGemini(string $channelTitle, string $niche, array $videoTitles, ?string &$debugErr = null): array
{
    $affCacheFile = __DIR__ . '/cache/aff_suggest_' . md5(strtolower(trim($channelTitle . '|' . $niche))) . '.json';
    if (file_exists($affCacheFile) && (time() - filemtime($affCacheFile)) < 21600) {
        $cachedItems = json_decode((string)@file_get_contents($affCacheFile), true);
        if (is_array($cachedItems) && !empty($cachedItems)) {
            return $cachedItems;
        }
    }
    $key = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : '';
    if ($key === '' || strpos($key, 'REPLACE_WITH') !== false || !function_exists('curl_init')) {
        $debugErr = 'GEMINI_API_KEY missing or cURL disabled.';
        return [];
    }

    $configuredModel = defined('GEMINI_MODEL') ? trim((string)GEMINI_MODEL) : '';
    $models = [];
    if ($configuredModel !== '') $models[] = $configuredModel;

    // Auto-discover currently available generateContent Flash models from Google API (cached 24h)
    $modelCache = __DIR__ . '/cache/gemini_models_cache_v2.json';
    $discovered = [];
    if (file_exists($modelCache) && (time() - filemtime($modelCache)) < 86400) {
        $discovered = json_decode((string)@file_get_contents($modelCache), true) ?: [];
    } else {
        $lmCh = curl_init('https://generativelanguage.googleapis.com/v1beta/models?key=' . urlencode($key));
        curl_setopt_array($lmCh, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 3]);
        $lmRaw = curl_exec($lmCh);
        curl_close($lmCh);
        $lmDec = is_string($lmRaw) ? json_decode($lmRaw, true) : null;
        if (!empty($lmDec['models']) && is_array($lmDec['models'])) {
            foreach ($lmDec['models'] as $mObj) {
                $methods = $mObj['supportedGenerationMethods'] ?? [];
                $mName = preg_replace('~^models/~', '', (string)($mObj['name'] ?? ''));
                if ($mName !== '' && in_array('generateContent', $methods, true) && stripos($mName, 'flash') !== false && stripos($mName, 'tts') === false && stripos($mName, 'image') === false && stripos($mName, 'lite') === false && stripos($mName, 'latest') === false) {
                    $discovered[] = $mName;
                }
            }
            if (!empty($discovered)) {
                @mkdir(__DIR__ . '/cache', 0755, true);
                @file_put_contents($modelCache, json_encode($discovered));
            }
        }
    }
    foreach ($discovered as $dm) { $models[] = $dm; }
    foreach (['gemini-2.5-flash', 'gemini-2.0-flash', 'gemini-2.5-flash-lite'] as $fb) { $models[] = $fb; }
    $models = array_slice(array_values(array_unique(array_filter($models))), 0, 3);

    $cleanTitles = array_map(static function ($t) {
        $s = @iconv('UTF-8', 'UTF-8//IGNORE', (string)$t);
        if ($s === false) $s = '';
        return '- ' . (function_exists('mb_substr') ? mb_substr($s, 0, 90, 'UTF-8') : substr($s, 0, 90));
    }, array_slice($videoTitles, 0, 15));
    $titlesList = implode("\n", $cleanTitles);
    $prompt = "You are a YouTube monetization & affiliate expert. Analyze this channel:\n"
        . "Channel: {$channelTitle}\n"
        . "Niche: {$niche}\n"
        . "Recent Videos:\n{$titlesList}\n\n"
        . "Return ONLY a valid JSON array (no markdown fences, no extra text) of 6 high-rated, high-converting affiliate product ideas that naturally fit these videos. Each object MUST have these exact keys:\n"
        . "category, product_name, keywords (comma-separated lowercase match words), promo_text_en (short CTA line), promo_text_hi (short Hindi CTA line), promo_text_mr (short Marathi CTA line), avg_rating (e.g. '4.6/5'), search_hint (short Amazon/Flipkart search term).";

    $safePrompt = @iconv('UTF-8', 'UTF-8//IGNORE', $prompt);
    if (!is_string($safePrompt) || trim($safePrompt) === '') {
        $safePrompt = "Suggest 6 high-rated YouTube affiliate products for niche: {$niche}. Return ONLY a JSON array with keys: category, product_name, keywords, promo_text_en, promo_text_hi, promo_text_mr, avg_rating, search_hint.";
    }
    $payload = json_encode([
        'contents' => [
            ['parts' => [['text' => $safePrompt]]]
        ],
        'generationConfig' => [
            'temperature' => 0.4,
            'maxOutputTokens' => 2048,
            'responseMimeType' => 'application/json',
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);

    if (!is_string($payload) || strlen($payload) < 20) {
        $debugErr = 'JSON encode failed: ' . json_last_error_msg();
        return [];
    }

    $lastErr = '';
    foreach ($models as $model) {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($model) . ':generateContent?key=' . urlencode($key);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Content-Length: ' . strlen($payload)],
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $code < 200 || $code >= 300) {
            $errBody = is_string($raw) ? json_decode($raw, true) : null;
            $apiMsg = (string)($errBody['error']['message'] ?? $curlErr ?: 'Unknown error');
            $lastErr = "{$model} (HTTP {$code}): {$apiMsg}";
            if ($code === 503 || $code === 429) {
                usleep(800000);
            }
            continue;
        }

        $dec = json_decode((string)$raw, true);
        $text = (string)($dec['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $text = trim(preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text));
        $start = strpos($text, '[');
        $end   = strrpos($text, ']');
        if ($start !== false && $end !== false && $end > $start) {
            $text = substr($text, $start, $end - $start + 1);
        }
        $items = json_decode($text, true);
        if (is_array($items)) {
            if (isset($items['products']) && is_array($items['products'])) $items = $items['products'];
            if (isset($items['suggestions']) && is_array($items['suggestions'])) $items = $items['suggestions'];
            if (!empty($items) && isset($items[0]['product_name'])) {
                @mkdir(__DIR__ . '/cache', 0755, true);
                @file_put_contents($affCacheFile, json_encode($items, JSON_UNESCAPED_UNICODE));
                return $items;
            }
        }
        $lastErr = "{$model}: Returned non-JSON output.";
    }

    $debugErr = $lastErr ?: 'All Gemini models failed.';
    return [];
}

if ($action === 'list_products') {
    $stmt = $pdo->prepare('SELECT * FROM affiliate_products WHERE user_id = ? ORDER BY id DESC');
    $stmt->execute([$userId]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $catStmt = $pdo->prepare('SELECT DISTINCT category FROM affiliate_products WHERE user_id = ? ORDER BY category ASC');
    $catStmt->execute([$userId]);
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

    affJson(['ok' => true, 'products' => $products, 'categories' => $categories]);
}

if ($action === 'auto_discover') {
    $handle = trim((string)($input['handle'] ?? ''));
    if ($handle === '') {
        affJson(['ok' => false, 'error' => 'Enter a YouTube @handle to auto-detect best affiliate products.'], 400);
    }

    $data = affFetchChannelData($handle);
    if (!$data) {
        affJson(['ok' => false, 'error' => 'Could not fetch videos for ' . $handle . '.'], 404);
    }

    $chTitle = (string)($data['channel']['title'] ?? $handle);
    $niche   = (string)($data['channel']['niche'] ?? 'General');
    $videos  = is_array($data['videos'] ?? null) ? $data['videos'] : [];
    $titles  = array_column($videos, 'title');

    $geminiErr = null;
    $suggestions = affSuggestWithGemini($chTitle, $niche, $titles, $geminiErr);
    if (empty($suggestions)) {
        affJson(['ok' => false, 'error' => 'AI error: ' . ($geminiErr ?: 'No suggestions returned.')], 502);
    }

    affJson([
        'ok' => true,
        'channel' => $chTitle,
        'niche' => $niche,
        'videosScanned' => count($videos),
        'suggestions' => $suggestions,
    ]);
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
        affJson(['ok' => false, 'error' => 'Product name and a valid https:// affiliate link are required.'], 400);
    }

    $ins = $pdo->prepare('INSERT INTO affiliate_products (user_id, category, keywords, product_name, affiliate_url, promo_text_en, promo_text_hi, promo_text_mr) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    $ins->execute([$userId, $cat, $kw !== '' ? $kw : strtolower($cat), $name, $url, $en, $hi, $mr]);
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
        affJson(['ok' => false, 'error' => 'Save at least one affiliate product in Step 1 first.'], 400);
    }

    $data = affFetchChannelData($channelHandle);
    if (!$data || empty($data['videos'])) {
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
            ];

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

if ($action === '') {
    affJson(['ok' => true, 'service' => 'affiliate-api', 'status' => 'ready'], 200);
}
affJson(['ok' => false, 'error' => 'Invalid action.'], 400);
