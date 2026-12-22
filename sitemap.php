<?php
// sitemap.php — Dynamic XML Sitemap Generator for Google Search Console (/sitemap.xml)
require_once __DIR__ . '/db.php';

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex');

$baseUrl = 'https://dginfotech.ai';
$today   = gmdate('Y-m-d');

$staticPages = [
    ['loc' => '/',                  'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '1.0'],
    ['loc' => '/instagram',         'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '0.9'],
    ['loc' => '/revenue-estimator', 'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.9'],
    ['loc' => '/outliers-seo',      'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.9'],
    ['loc' => '/growth-forecaster', 'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.9'],
    ['loc' => '/top-channels',      'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '0.9'],
    ['loc' => '/top-channels/ai',   'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '0.8'],
    ['loc' => '/compare',           'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.8'],
    ['loc' => '/directory',         'lastmod' => $today, 'changefreq' => 'daily',   'priority' => '0.9'],
    ['loc' => '/niche-benchmarks',  'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.8'],
    ['loc' => '/top-websites',      'lastmod' => $today, 'changefreq' => 'weekly',  'priority' => '0.8'],
    ['loc' => '/methodology',       'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.7'],
    ['loc' => '/pricing',           'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.6'],
    ['loc' => '/privacy-policy',    'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.3'],
    ['loc' => '/terms',             'lastmod' => $today, 'changefreq' => 'monthly', 'priority' => '0.3'],
];

$channels = [];
$registerChannel = static function (string $rawHandle, string $lastmod) use (&$channels): void {
    $clean = preg_replace('/[^a-zA-Z0-9@._-]/', '', trim($rawHandle));
    if ($clean === '' || strlen($clean) < 2) {
        return;
    }
    if (stripos($clean, 'search_term_string') !== false) {
        return;
    }
    if (strpos($clean, 'UC') !== 0 && $clean[0] !== '@') {
        $clean = '@' . ltrim($clean, '@');
    }
    $key = strtolower(ltrim($clean, '@'));
    if (!isset($channels[$key]) || $lastmod > $channels[$key]['lastmod']) {
        $channels[$key] = ['slug' => $clean, 'lastmod' => $lastmod];
    }
};

foreach (['@dgbhaktideep', '@LifeBeyond51', '@TSeries', '@dhruvrathee', '@MrBeast', '@OshoOriginalSpeech', '@Fireship'] as $seed) {
    $registerChannel($seed, $today);
}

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

$seoPages = [];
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

    $seoPages = $pdo->query("
        SELECT slug, DATE(updated_at) AS last_mod
        FROM seo_pages
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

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

foreach ($seoPages as $sp) {
    $loc = htmlspecialchars($baseUrl . '/youtube-rpm/' . $sp['slug'], ENT_QUOTES, 'UTF-8');
    $mod = !empty($sp['last_mod']) ? $sp['last_mod'] : $today;
    echo "  <url>\n";
    echo "    <loc>{$loc}</loc>\n";
    echo "    <lastmod>{$mod}</lastmod>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>0.8</priority>\n";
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
