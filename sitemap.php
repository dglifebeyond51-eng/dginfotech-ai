<?php
// sitemap.php — Dynamic XML Sitemap Generator for dginfotech.ai (Static Pages, Directory, Comparisons & All Audited /channel/@handle URLs)
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/xml; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=3600');

$baseUrl = 'https://dginfotech.ai';
$todayIso = date('Y-m-d');

// 1. Core static, directory, comparison & tool routes
$staticRoutes = [
    ['loc' => $baseUrl . '/',                                  'lastmod' => $todayIso, 'changefreq' => 'daily',  'priority' => '1.0'],
    ['loc' => $baseUrl . '/directory',                         'lastmod' => $todayIso, 'changefreq' => 'daily',  'priority' => '0.9'],
    ['loc' => $baseUrl . '/compare',                           'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/revenue-estimator',                 'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/outliers-seo',                      'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/growth-forecaster',                 'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.9'],
    ['loc' => $baseUrl . '/top-channels',                      'lastmod' => $todayIso, 'changefreq' => 'daily',  'priority' => '0.8'],
    ['loc' => $baseUrl . '/niche-benchmarks',                  'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['loc' => $baseUrl . '/top-websites',                      'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['loc' => $baseUrl . '/pricing',                           'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.7'],
    ['loc' => $baseUrl . '/compare/@MrBeast-vs-@TSeries',      'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.7'],
    ['loc' => $baseUrl . '/compare/@mkbhd-vs-@LinusTechTips',  'lastmod' => $todayIso, 'changefreq' => 'weekly', 'priority' => '0.7'],
];

// 2. Build a channel_id => @handle lookup map from local audit cache files (zero API quota used)
$cachedHandlesById = [];
$cacheDir = __DIR__ . '/cache';
if (is_dir($cacheDir)) {
    $files = @glob($cacheDir . '/*.json') ?: [];
    foreach ($files as $file) {
        $raw = @file_get_contents($file);
        if (!is_string($raw) || $raw === '') continue;
        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['channel'])) continue;

        $cid = trim((string)($data['channel']['id'] ?? ''));
        $handle = trim((string)($data['channel']['handle'] ?? $data['channel']['customUrl'] ?? ''));
        if ($cid !== '' && $handle !== '') {
            if ($handle[0] !== '@' && strpos($handle, 'UC') !== 0) {
                $handle = '@' . ltrim($handle, '@');
            }
            $cachedHandlesById[$cid] = $handle;
        }
    }
}

// 3. Query channel_daily_snapshots from MySQL for all audited channels
$channelEntries = []; // slug => lastmod (YYYY-MM-DD)

if (file_exists(__DIR__ . '/db.php')) {
    try {
        require_once __DIR__ . '/db.php';
        if (function_exists('getDB')) {
            $pdo = getDB();

            // Check whether channel_handle column exists yet
            $hasHandleCol = false;
            try {
                $colCheck = $pdo->query("SHOW COLUMNS FROM channel_daily_snapshots LIKE 'channel_handle'");
                $hasHandleCol = ($colCheck && $colCheck->fetch() !== false);
            } catch (Throwable $e) {
                $hasHandleCol = false;
            }

            if ($hasHandleCol) {
                $sql = "
                    SELECT
                        channel_id,
                        MAX(NULLIF(channel_handle, '')) AS channel_handle,
                        MAX(snapshot_date) AS last_seen
                    FROM channel_daily_snapshots
                    GROUP BY channel_id
                    ORDER BY last_seen DESC
                    LIMIT 10000
                ";
            } else {
                $sql = "
                    SELECT
                        channel_id,
                        '' AS channel_handle,
                        MAX(snapshot_date) AS last_seen
                    FROM channel_daily_snapshots
                    GROUP BY channel_id
                    ORDER BY last_seen DESC
                    LIMIT 10000
                ";
            }

            $stmt = $pdo->query($sql);
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $cid     = trim((string)($row['channel_id'] ?? ''));
                    $dbHdl   = trim((string)($row['channel_handle'] ?? ''));
                    $lastMod = trim((string)($row['last_seen'] ?? $todayIso));

                    if ($cid === '') continue;

                    // Prefer DB handle, then local cache handle, then fallback to channel ID (UC...)
                    $slug = $dbHdl !== '' ? $dbHdl : ($cachedHandlesById[$cid] ?? $cid);
                    if ($slug !== $cid && $slug[0] !== '@') {
                        $slug = '@' . ltrim($slug, '@');
                    }

                    // Sanitize slug for clean URL path
                    $slug = preg_replace('/[^a-zA-Z0-9@._-]/', '', $slug);
                    if ($slug === '') continue;

                    if (!isset($channelEntries[$slug]) || $lastMod > $channelEntries[$slug]) {
                        $channelEntries[$slug] = $lastMod;
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Keep static routes valid even if DB is temporarily unreachable
    }
}

// 4. Also merge any cached channels not yet in channel_daily_snapshots
foreach ($cachedHandlesById as $cid => $handle) {
    $slug = preg_replace('/[^a-zA-Z0-9@._-]/', '', $handle);
    if ($slug !== '' && !isset($channelEntries[$slug])) {
        $channelEntries[$slug] = $todayIso;
    }
}

if (ob_get_level() > 0) {
    ob_clean();
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($staticRoutes as $item) {
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($item['loc'], ENT_XML1, 'UTF-8') . "</loc>\n";
    echo "    <lastmod>" . htmlspecialchars($item['lastmod'], ENT_XML1, 'UTF-8') . "</lastmod>\n";
    echo "    <changefreq>" . htmlspecialchars($item['changefreq'], ENT_XML1, 'UTF-8') . "</changefreq>\n";
    echo "    <priority>" . htmlspecialchars($item['priority'], ENT_XML1, 'UTF-8') . "</priority>\n";
    echo "  </url>\n";
}

foreach ($channelEntries as $slug => $lastMod) {
    $encodedSlug = str_replace('%40', '@', rawurlencode($slug));
    $loc = $baseUrl . '/channel/' . $encodedSlug;
    echo "  <url>\n";
    echo "    <loc>" . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
    echo "    <lastmod>" . htmlspecialchars($lastMod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
    echo "    <changefreq>daily</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
    echo "  </url>\n";
}

echo '</urlset>';
