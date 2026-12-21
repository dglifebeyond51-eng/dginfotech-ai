<?php
// public_html/cron-harvest-leads.php — Automated B2B Agency Lead Harvester
require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

// Protect endpoint when accessed via browser (CLI cron bypasses this)
$secretKey = defined('CRON_SECRET_KEY') ? CRON_SECRET_KEY : 'dg_geo_2026_test';
if (php_sapi_name() !== 'cli' && ($_GET['key'] ?? '') !== $secretKey) {
    http_response_code(403);
    die('Forbidden: invalid cron key.');
}

header('Content-Type: text/plain; charset=utf-8');

$pdo = getDB();

// Target queries rotated automatically each run (US, UK, UAE, India, Australia)
$queries = [
    'SEO agency New York contact',
    'web design agency London contact',
    'digital marketing agency Dubai contact',
    'SEO agency Austin Texas',
    'web development agency Toronto',
    'digital marketing agency Sydney',
    'SEO agency Chicago contact',
    'web design agency Manchester UK',
    'SEO company Pune contact',
    'digital marketing agency Mumbai contact',
];

// Pick 1 query per cron run (rotates daily based on day-of-year)
$customQuery = trim((string)($_GET['q'] ?? ''));
$query = $customQuery !== '' ? $customQuery : $queries[(int)date('z') % count($queries)];
$maxToInsert = 20;

$ignoreDomains = [
    'google.com', 'facebook.com', 'instagram.com', 'linkedin.com', 'twitter.com', 'x.com',
    'youtube.com', 'yelp.com', 'clutch.co', 'upcity.com', 'designrush.com', 'goodfirms.co',
    'sortlist.com', 'themanifest.com', 'glassdoor.com', 'indeed.com', 'wikipedia.org',
    'reddit.com', 'quora.com', 'medium.com', 'duckduckgo.com', 'justdial.com', 'sulekha.com',
    'indiamart.com', 'wix.com', 'squarespace.com', 'wordpress.com', (defined('SITE_DOMAIN') ? SITE_DOMAIN : ''),
];

function fetchUrl(string $url, int $timeout = 10): string {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $out = (string)curl_exec($ch);
    curl_close($ch);
    return $out;
}

function normalizeDomain(string $url): string {
    $url = trim($url);
    if ($url === '') return '';
    if (!preg_match('#^https?://#i', $url)) $url = 'https://' . $url;
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    $host = preg_replace('/^www\./', '', $host);
    return (strpos($host, '.') !== false) ? $host : '';
}

function isIgnoredDomain(string $domain, array $ignoreList): bool {
    foreach ($ignoreList as $bad) {
        if ($domain === $bad || substr($domain, -strlen('.' . $bad)) === '.' . $bad) {
            return true;
        }
    }
    return false;
}

function extractBestEmail(string $html, string $domain): string {
    if ($html === '') return '';
    preg_match_all('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,10}/', $html, $matches);
    if (empty($matches[0])) return '';

    $badExt = ['png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'css', 'js', 'woff', 'woff2'];
    $badLocal = ['noreply', 'no-reply', 'donotreply', 'privacy', 'abuse', 'postmaster', 'mailer-daemon', 'example', 'yourname', 'email'];
    $preferred = [];
    $fallback = [];

    foreach (array_unique($matches[0]) as $raw) {
        $email = strtolower(trim($raw, '.,;:()[]{}<>'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
        $ext = pathinfo($email, PATHINFO_EXTENSION);
        if (in_array($ext, $badExt, true)) continue;
        [$local, $edomain] = explode('@', $email, 2);
        if (in_array($local, $badLocal, true)) continue;
        if (strpos($edomain, 'sentry.io') !== false || strpos($edomain, 'wixpress.com') !== false || strpos($edomain, 'example.com') !== false) continue;

        if ($edomain === $domain || substr($edomain, -strlen('.' . $domain)) === '.' . $domain) {
            $preferred[] = $email;
        } else {
            $fallback[] = $email;
        }
    }

    return $preferred[0] ?? $fallback[0] ?? '';
}

function guessCompanyName(string $domain): string {
    $base = preg_replace('/\.[a-z]{2,}(\.[a-z]{2,})?$/i', '', $domain);
    $base = str_replace(['-', '_'], ' ', $base);
    return ucwords(trim($base));
}

echo "Harvesting query: {$query}\n";

$foundDomains = [];

if (defined('SERPER_API_KEY') && SERPER_API_KEY !== '') {
    $ch = curl_init('https://google.serper.dev/search');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => [
            'X-API-KEY: ' . SERPER_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode(['q' => $query, 'num' => 20]),
    ]);
    $json = json_decode((string)curl_exec($ch), true);
    curl_close($ch);
    foreach (($json['organic'] ?? []) as $item) {
        $domain = normalizeDomain((string)($item['link'] ?? ''));
        if ($domain && !isIgnoredDomain($domain, $ignoreDomains)) {
            $foundDomains[$domain] = true;
        }
    }
} else {
    $searchUrl = 'https://html.duckduckgo.com/html/?q=' . urlencode($query);
    $serpHtml  = fetchUrl($searchUrl, 12);
    if (preg_match_all('/class="result__a"[^>]+href="([^"]+)"/i', $serpHtml, $m)) {
        foreach ($m[1] as $href) {
            if (strpos($href, 'uddg=') !== false) {
                parse_str((string)parse_url(html_entity_decode($href), PHP_URL_QUERY), $qs);
                $href = $qs['uddg'] ?? $href;
            }
            $domain = normalizeDomain($href);
            if ($domain && !isIgnoredDomain($domain, $ignoreDomains)) {
                $foundDomains[$domain] = true;
            }
        }
    }
}

$domains = array_keys($foundDomains);
echo "Candidate domains found: " . count($domains) . "\n";

$checkStmt  = $pdo->prepare("SELECT id FROM auto_leads WHERE domain = ? LIMIT 1");
$insertStmt = $pdo->prepare("
    INSERT IGNORE INTO auto_leads (domain, email, company_name, status)
    VALUES (?, ?, ?, 'queued')
");

function ensureDb(PDO &$pdo): void {
    try {
        $pdo->query('SELECT 1');
    } catch (Throwable $e) {
        // Bypass static $pdo cache in db.php by opening a fresh PDO if constants exist
        if (defined('DB_HOST') && defined('DB_NAME') && defined('DB_USER')) {
            $pass = defined('DB_PASS') ? DB_PASS : '';
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } else {
            $pdo = getDB();
        }
    }
} catch (Throwable $e) {
        $pdo = getDB();
    }
}

$inserted = 0;
foreach ($domains as $domain) {
    if ($inserted >= $maxToInsert) break;

    ensureDb($pdo);
    $checkStmt = $pdo->prepare("SELECT id FROM auto_leads WHERE domain = ? LIMIT 1");
    $checkStmt->execute([$domain]);
    if ($checkStmt->fetchColumn()) {
        echo "[SKIP-DUP] {$domain}\n";
        continue;
    }

    // Check homepage, then /contact and /about for a public email
    $email = '';
    foreach (["https://{$domain}", "https://{$domain}/contact", "https://{$domain}/contact-us"] as $tryUrl) {
        $html = fetchUrl($tryUrl, 8);
        $email = extractBestEmail($html, $domain);
        if ($email !== '') break;
    }

    if ($email === '') {
        echo "[SKIP-NO-EMAIL] {$domain}\n";
        continue;
    }

    $company = guessCompanyName($domain);
    try {
        ensureDb($pdo);
        $insertStmt = $pdo->prepare("INSERT IGNORE INTO auto_leads (domain, email, company_name, status) VALUES (?, ?, ?, 'queued')");
        $insertStmt->execute([$domain, $email, $company]);
    } catch (Throwable $e) {
        $pdo = getDB();
        $insertStmt = $pdo->prepare("INSERT IGNORE INTO auto_leads (domain, email, company_name, status) VALUES (?, ?, ?, 'queued')");
        $insertStmt->execute([$domain, $email, $company]);
    }
    if ($insertStmt->rowCount() > 0) {
        $inserted++;
        echo "[QUEUED] {$domain} -> {$email} ({$company})\n";
    }
    sleep(1);
}

echo "Done. Newly queued leads: {$inserted}\n";
