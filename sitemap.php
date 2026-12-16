<?php
// sitemap.php — Dynamic XML Sitemap Generator for Google Search Console (/sitemap.xml)
require_once __DIR__ . '/db.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex'); // Prevent sitemap.xml itself from appearing as a search snippet while allowing full URL discovery

$baseUrl = 'https://dginfotech.ai';
$today   = gmdate('Y-m-d');

// 1. Core public pages with priority & changefreq
$staticPages = [
    ['loc' => '/',                  'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '1.0'],
    ['loc' => '/revenue-estimator', 'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.9'],
    ['loc' => '/outliers-seo',      'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.9'],
    ['loc' => '/growth-forecaster', 'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.9'],
    ['loc' => '/top-channels',      'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '0.9'],
    ['loc' => '/compare',           'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.8'],
    ['loc' => '/directory',         'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '0.9'],
    ['loc' => '/niche-benchmarks',  'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.8'],
    ['loc' => '/top-websites',      'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.8'],
    ['loc' => '/pricing',           'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.6'],
    ['loc' => '/privacy-policy',    'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.3'],
    ['loc' => '/terms',             'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.3'],
    ['loc' => '/methodology', 'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.7'],
];

// 2. Collect unique audited channel handles from cache/yt_audit_v17_*.json + DB logs + flagship seeds
$channels = []; // normalized_key => ['slug' => '@handle', 'lastmod' => 'YYYY-MM-DD']

$registerChannel = static function (string $rawHandle, string $lastmod) use (&$channels): void {
    $clean = preg_replace('/[^a-zA-Z0-9@._-]/', '', trim($rawHandle));
    if ($clean === '' || strlen($clean) < 2) {
        return;
    }
    if (strpos($clean, 'UC') !== 0 && $clean[0] !== '@') {
        $clean = '@' . ltrim($clean, '@');
    }
    $key = strtolower(ltrim($clean, '@'));
    if (!isset($channels[$key]) || $lastmod > $channels[$key]['lastmod']) {
        $channels[$key] = [
            'slug'    => $clean,
            'lastmod' => $lastmod,
        ];
    }
};

// Flagship seed channels
foreach (['@dgbhaktideep', '@LifeBeyond51', '@TSeries', '@dhruvrathee', '@MrBeast', '@OshoOriginalSpeech', '@Fireship'] as $seed) {
    $registerChannel($seed, $today);
}

// Scan cached audit JSON files (matches seo-channel-meta.php cache format)
$cacheDir = __DIR__ . '/cache';
if (is_dir($cacheDir)) {
    $files = @glob($cacheDir . '/yt_audit_v17_*.json') ?: [];
    foreach ($files as $file) {
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (!is_array($decoded) || empty($decoded['ok']) || empty($decoded['channel'])) {
            continue;
        }
        $ch = $decoded['channel'];
        $slug = trim((string)($ch['handle'] ?? ($ch['id'] ?? '')));
        if ($slug !== '') {
            $mtime = @filemtime($file) ?: time();
            $registerChannel($slug, gmdate('Y-m-d', $mtime));
        }
    }
}

// Also pull any audited channel handles from user_activity_logs
try {
    $pdo = getDB();
    $rows = $pdo->query("
        SELECT page_path, action_detail, MAX(DATE(created_at)) AS last_seen
        FROM user_activity_logs
        WHERE page_path LIKE '/channel/%'
           OR action_detail LIKE 'Queried: @%'
        GROUP BY page_path, action_detail
        ORDER BY last_seen DESC
        LIMIT 500
    ")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $d = (string)($r['last_seen'] ?: $today);
        if (preg_match('~^/channel/([^/?#]+)~i', (string)$r['page_path'], $m)) {
            $registerChannel(rawurldecode($m[1]), $d);
        } elseif (preg_match('/Queried:\s*(@[a-zA-Z0-9._-]+)/i', (string)$r['action_detail'], $m)) {
            $registerChannel($m[1], $d);
        }
    }
} catch (Throwable $e) {
    // Continue gracefully with cache + seed channels if DB is temporarily unavailable
}

// 3. Popular head-to-head comparison pages
$comparePairs = [
    '@MrBeast-vs-@TSeries',
    '@lifebeyond51-vs-@dgbhaktideep',
    '@mkbhd-vs-@LinusTechTips',
];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

foreach ($staticPages as $p) {
    $loc = htmlspecialchars($baseUrl . $p['loc'], ENT_QUOTES, 'UTF-8');
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$p['lastmod']}</lastmod>\n";
    echo "    <changefreq>{$p['changefreq']}</changefreq>\n";
    echo "    <priority>{$p['priority']}</priority>\n";
    echo "  </url>\n";
}

foreach ($comparePairs as $pair) {
    $encodedPair = str_replace('%40', '@', rawurlencode($pair));
    $loc = htmlspecialchars($baseUrl . '/compare/' . $encodedPair, ENT_QUOTES, 'UTF-8');
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$today}</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.7</priority>\n";
    echo "  </url>\n";
}

foreach ($channels as $item) {
    $encodedSlug = str_replace('%40', '@', rawurlencode($item['slug']));
    $loc = htmlspecialchars($baseUrl . '/channel/' . $encodedSlug, ENT_QUOTES, 'UTF-8');
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$item['lastmod']}</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
    echo "  </url>\n";
}

echo "</urlset>\n";
