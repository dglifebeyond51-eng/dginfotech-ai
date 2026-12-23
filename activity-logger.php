<?php
// activity-logger.php — Unified Guest + Member + Bot/Crawler Activity, Cached Multi-Tier Geolocation (IPv4/IPv6), Historical Backfill, Device & Error Telemetry Logger
require_once __DIR__ . '/db.php';

function ensureAdminSchema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_activity_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            visitor_uid VARCHAR(64) NOT NULL DEFAULT '',
            visitor_type VARCHAR(16) NOT NULL DEFAULT 'guest',
            user_id INT NULL,
            user_email VARCHAR(190) NOT NULL DEFAULT '',
            user_name VARCHAR(190) NOT NULL DEFAULT '',
            action_type VARCHAR(64) NOT NULL DEFAULT 'page_view',
            page_path VARCHAR(255) NOT NULL DEFAULT '/',
            action_detail TEXT NULL,
            country_code VARCHAR(8) NOT NULL DEFAULT '',
            country_name VARCHAR(100) NOT NULL DEFAULT '',
            region_name VARCHAR(100) NOT NULL DEFAULT '',
            city_name VARCHAR(100) NOT NULL DEFAULT '',
            isp_name VARCHAR(160) NOT NULL DEFAULT '',
            device_info VARCHAR(160) NOT NULL DEFAULT '',
            referrer_url VARCHAR(255) NOT NULL DEFAULT '',
            ip_address VARCHAR(64) NOT NULL DEFAULT '',
            context_json MEDIUMTEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_visitor_uid (visitor_uid),
            INDEX idx_visitor_type (visitor_type),
            INDEX idx_user_id (user_id),
            INDEX idx_action_type (action_type),
            INDEX idx_page_path (page_path),
            INDEX idx_created_at (created_at),
            INDEX idx_ip_address (ip_address)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ip_geo_cache (
            ip_address VARCHAR(64) PRIMARY KEY,
            country_code VARCHAR(8) NOT NULL DEFAULT '',
            country_name VARCHAR(100) NOT NULL DEFAULT '',
            region_name VARCHAR(100) NOT NULL DEFAULT '',
            city_name VARCHAR(100) NOT NULL DEFAULT '',
            isp_name VARCHAR(160) NOT NULL DEFAULT '',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");


    $pdo->exec("
        CREATE TABLE IF NOT EXISTS searched_entities (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            platform VARCHAR(24) NOT NULL DEFAULT 'youtube',
            normalized_target VARCHAR(190) NOT NULL,
            display_target VARCHAR(190) NOT NULL,
            search_count INT UNSIGNED NOT NULL DEFAULT 1,
            last_source_page VARCHAR(255) NOT NULL DEFAULT '/',
            first_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_platform_target (platform, normalized_target),
            INDEX idx_platform (platform),
            INDEX idx_last_seen (last_seen_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $cols = [];
    foreach ($pdo->query('SHOW COLUMNS FROM user_activity_logs')->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $cols[$c['Field']] = true;
    }
    $needed = [
        'visitor_uid'  => "ALTER TABLE user_activity_logs ADD COLUMN visitor_uid VARCHAR(64) NOT NULL DEFAULT '' AFTER id",
        'visitor_type' => "ALTER TABLE user_activity_logs ADD COLUMN visitor_type VARCHAR(16) NOT NULL DEFAULT 'guest' AFTER visitor_uid",
        'country_code' => "ALTER TABLE user_activity_logs ADD COLUMN country_code VARCHAR(8) NOT NULL DEFAULT '' AFTER action_detail",
        'country_name' => "ALTER TABLE user_activity_logs ADD COLUMN country_name VARCHAR(100) NOT NULL DEFAULT '' AFTER country_code",
        'region_name'  => "ALTER TABLE user_activity_logs ADD COLUMN region_name VARCHAR(100) NOT NULL DEFAULT '' AFTER country_name",
        'city_name'    => "ALTER TABLE user_activity_logs ADD COLUMN city_name VARCHAR(100) NOT NULL DEFAULT '' AFTER region_name",
        'isp_name'     => "ALTER TABLE user_activity_logs ADD COLUMN isp_name VARCHAR(160) NOT NULL DEFAULT '' AFTER city_name",
        'device_info'  => "ALTER TABLE user_activity_logs ADD COLUMN device_info VARCHAR(160) NOT NULL DEFAULT '' AFTER isp_name",
        'referrer_url' => "ALTER TABLE user_activity_logs ADD COLUMN referrer_url VARCHAR(255) NOT NULL DEFAULT '' AFTER device_info",
        'context_json' => "ALTER TABLE user_activity_logs ADD COLUMN context_json MEDIUMTEXT NULL AFTER ip_address",
    ];
    foreach ($needed as $colName => $alterSql) {
        if (!isset($cols[$colName])) {
            try {
                $pdo->exec($alterSql);
            } catch (Throwable $e) {}
        }
    }
}

function isBotOrServerTraffic(string $ua, string $ip): bool
{
    if ($ip !== '' && stripos($ip, '2a02:4780:') === 0) {
        return true;
    }
    if ($ua === '') {
        return true;
    }
    return (bool)preg_match(
        '/(bot|crawl|spider|slurp|mediapartners|adsbot|bingpreview|facebookexternalhit|whatsapp|telegrambot|twitterbot|linkedinbot|python-requests|curl\/|wget\/|go-http-client|headlesschrome|lighthouse|pingdom|uptimerobot|ahrefs|semrush|mj12bot|dotbot|yandex|baidu|applebot|duckduckbot)/i',
        $ua
    );
}

function getVisitorUid(bool $isBot = false): string
{
    if ($isBot) {
        $ip = getClientIpAddress();
        return 'BOT-' . strtoupper(substr(md5($ip . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 8));
    }
    if (!empty($_COOKIE['dg_vid']) and preg_match('/^GUEST-[A-Z0-9]{8,16}$/', (string)$_COOKIE['dg_vid'])) {
        return (string)$_COOKIE['dg_vid'];
    }
    $uid = 'GUEST-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
    if (!headers_sent()) {
        setcookie('dg_vid', $uid, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) and $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE['dg_vid'] = $uid;
    return $uid;
}

function parseDeviceInfo(string $ua, bool $isBot = false): string
{
    if ($isBot) {
        if (stripos($ua, 'Googlebot') !== false) return 'Crawler • Googlebot';
        if (stripos($ua, 'Bingbot') !== false) return 'Crawler • Bingbot';
        if (stripos($ua, 'Applebot') !== false) return 'Crawler • Applebot';
        if (stripos($ua, 'AhrefsBot') !== false) return 'Crawler • AhrefsBot';
        if (stripos($ua, 'SemrushBot') !== false) return 'Crawler • SemrushBot';
        return 'Server / Automated Bot';
    }

    $os = 'Unknown OS';
    if (stripos($ua, 'iPhone') !== false) $os = 'iPhone (iOS)';
    elseif (stripos($ua, 'iPad') !== false) $os = 'iPadOS';
    elseif (stripos($ua, 'Android') !== false) $os = 'Android';
    elseif (stripos($ua, 'Mac OS X') !== false or stripos($ua, 'Macintosh') !== false) $os = 'macOS';
    elseif (stripos($ua, 'Windows') !== false) $os = 'Windows';
    elseif (stripos($ua, 'Linux') !== false) $os = 'Linux';

    $browser = 'Browser';
    if (stripos($ua, 'Edg/') !== false) $browser = 'Edge';
    elseif (stripos($ua, 'Chrome/') !== false and stripos($ua, 'Chromium') === false) $browser = 'Chrome';
    elseif (stripos($ua, 'Safari/') !== false and stripos($ua, 'Chrome/') === false) $browser = 'Safari';
    elseif (stripos($ua, 'Firefox/') !== false) $browser = 'Firefox';

    return $os . ' • ' . $browser;
}

function getClientIpAddress(): string
{
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $parts = explode(',', (string)$_SERVER[$key]);
            foreach ($parts as $raw) {
                $ip = trim($raw);
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return $ip;
                }
            }
        }
    }
    $fallback = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return filter_var($fallback, FILTER_VALIDATE_IP) ? $fallback : '';
}

function fetchGeoJson(string $url): ?array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'dginfotech-geo/1.1',
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 and is_string($body) and $body !== '') {
            $decoded = json_decode($body, true);
            return is_array($decoded) ? $decoded : null;
        }
        return null;
    }

    $ctx = stream_context_create([
        'http' => [
            'timeout' => 3,
            'header'  => "User-Agent: dginfotech-geo/1.1\r\n",
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    $decoded = is_string($body) ? json_decode($body, true) : null;
    return is_array($decoded) ? $decoded : null;
}

function countryCodeToName(string $code): string
{
    static $map = [
        'IN' => 'India',
        'US' => 'United States',
        'GB' => 'United Kingdom',
        'CA' => 'Canada',
        'AU' => 'Australia',
        'AE' => 'United Arab Emirates',
        'DE' => 'Germany',
        'FR' => 'France',
        'SG' => 'Singapore',
        'NL' => 'Netherlands',
        'JP' => 'Japan',
        'BR' => 'Brazil',
    ];
    $upper = strtoupper(trim($code));
    if ($upper === '' or $upper === 'XX' or $upper === 'T1') {
        return '';
    }
    if (isset($map[$upper])) {
        return $map[$upper];
    }
    if (class_exists('Locale')) {
        $name = Locale::getDisplayRegion('-' . $upper, 'en');
        if (is_string($name) and $name !== '' and strtoupper($name) !== $upper) {
            return $name;
        }
    }
    return $upper;
}

function resolveIpGeolocation(PDO $pdo, string $ip, bool $useServerHeaders = true): array
{
    static $memCache = [];

    $headerCc     = $useServerHeaders ? strtoupper(trim((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['GEOIP_COUNTRY_CODE'] ?? ''))) : '';
    $headerCtry   = $useServerHeaders ? trim((string)($_SERVER['GEOIP_COUNTRY_NAME'] ?? '')) : '';
    $headerRegion = $useServerHeaders ? trim((string)($_SERVER['GEOIP_REGION_NAME'] ?? '')) : '';
    $headerCity   = $useServerHeaders ? trim((string)($_SERVER['HTTP_CF_IPCITY'] ?? $_SERVER['GEOIP_CITY'] ?? '')) : '';

    if ($headerCc === 'XX' or $headerCc === 'T1') {
        $headerCc = '';
    }
    if ($headerCtry === '' and $headerCc !== '') {
        $headerCtry = countryCodeToName($headerCc);
    }

    if ($ip === '' or !filter_var($ip, FILTER_VALIDATE_IP)) {
        return [
            'country_code' => substr($headerCc, 0, 8),
            'country_name' => substr($headerCtry, 0, 100),
            'region_name'  => substr($headerRegion, 0, 100),
            'city_name'    => substr($headerCity, 0, 100),
            'isp_name'     => '',
        ];
    }

    if (isset($memCache[$ip])) {
        return $memCache[$ip];
    }

    // Identify Hostinger internal/server IPv6 block (2a02:4780::/32)
    if (stripos($ip, '2a02:4780:') === 0) {
        $res = [
            'country_code' => 'IN',
            'country_name' => 'India',
            'region_name'  => 'Maharashtra',
            'city_name'    => 'Mumbai (Hostinger Edge)',
            'isp_name'     => 'Hostinger International Ltd',
        ];
        $memCache[$ip] = $res;
        return $res;
    }

    // 1. Check 30-day MySQL ip_geo_cache
    try {
        $cStmt = $pdo->prepare("
            SELECT country_code, country_name, region_name, city_name, isp_name
            FROM ip_geo_cache
            WHERE ip_address = ?
              AND updated_at >= (NOW() - INTERVAL 30 DAY)
            LIMIT 1
        ");
        $cStmt->execute([$ip]);
        $cached = $cStmt->fetch(PDO::FETCH_ASSOC);
        if ($cached and ($cached['city_name'] !== '' or $cached['country_name'] !== '')) {
            $res = [
                'country_code' => substr((string)$cached['country_code'], 0, 8),
                'country_name' => substr((string)$cached['country_name'], 0, 100),
                'region_name'  => substr((string)$cached['region_name'], 0, 100),
                'city_name'    => substr((string)$cached['city_name'], 0, 100),
                'isp_name'     => substr((string)$cached['isp_name'], 0, 160),
            ];
            $memCache[$ip] = $res;
            return $res;
        }
    } catch (Throwable $e) {}

    // 2. If server headers already provide full city + country, cache and return immediately
    if ($headerCity !== '' and $headerCtry !== '') {
        $res = [
            'country_code' => substr($headerCc, 0, 8),
            'country_name' => substr($headerCtry, 0, 100),
            'region_name'  => substr($headerRegion, 0, 100),
            'city_name'    => substr($headerCity, 0, 100),
            'isp_name'     => '',
        ];
        saveIpGeoCache($pdo, $ip, $res);
        $memCache[$ip] = $res;
        return $res;
    }

    // 3. Multi-tier external GeoIP lookup (IPv4 + IPv6)
    $resolved = null;

    // Tier 1: ipwho.is (HTTPS, supports IPv4 & IPv6, returns city, region, country, ISP)
    $d1 = fetchGeoJson('https://ipwho.is/' . rawurlencode($ip));
    if (is_array($d1) and !empty($d1['success']) and !empty($d1['country'])) {
        $cc     = strtoupper(trim((string)($d1['country_code'] ?? $headerCc)));
        $ctry   = trim((string)($d1['country'] ?? $headerCtry));
        $region = trim((string)($d1['region'] ?? $headerRegion));
        $city   = trim((string)($d1['city'] ?? $headerCity));
        $isp    = trim((string)($d1['connection']['isp'] ?? ($d1['connection']['org'] ?? '')));
        $resolved = [
            'country_code' => substr($cc, 0, 8),
            'country_name' => substr($ctry !== '' ? $ctry : countryCodeToName($cc), 0, 100),
            'region_name'  => substr($region, 0, 100),
            'city_name'    => substr($city, 0, 100),
            'isp_name'     => substr($isp, 0, 160),
        ];
    }

    // Tier 2: ipapi.co fallback
    if (!$resolved) {
        $d2 = fetchGeoJson('https://ipapi.co/' . rawurlencode($ip) . '/json/');
        if (is_array($d2) and empty($d2['error']) and !empty($d2['country_name'])) {
            $cc     = strtoupper(trim((string)($d2['country_code'] ?? $headerCc)));
            $ctry   = trim((string)($d2['country_name'] ?? $headerCtry));
            $region = trim((string)($d2['region'] ?? $headerRegion));
            $city   = trim((string)($d2['city'] ?? $headerCity));
            $isp    = trim((string)($d2['org'] ?? ''));
            $resolved = [
                'country_code' => substr($cc, 0, 8),
                'country_name' => substr($ctry !== '' ? $ctry : countryCodeToName($cc), 0, 100),
                'region_name'  => substr($region, 0, 100),
                'city_name'    => substr($city, 0, 100),
                'isp_name'     => substr($isp, 0, 160),
            ];
        }
    }

    // Tier 3: ip-api.com fallback
    if (!$resolved) {
        $d3 = fetchGeoJson('http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode,regionName,city,isp');
        if (is_array($d3) and ($d3['status'] ?? '') === 'success') {
            $cc     = strtoupper(trim((string)($d3['countryCode'] ?? $headerCc)));
            $ctry   = trim((string)($d3['country'] ?? $headerCtry));
            $region = trim((string)($d3['regionName'] ?? $headerRegion));
            $city   = trim((string)($d3['city'] ?? $headerCity));
            $isp    = trim((string)($d3['isp'] ?? ''));
            $resolved = [
                'country_code' => substr($cc, 0, 8),
                'country_name' => substr($ctry !== '' ? $ctry : countryCodeToName($cc), 0, 100),
                'region_name'  => substr($region, 0, 100),
                'city_name'    => substr($city, 0, 100),
                'isp_name'     => substr($isp, 0, 160),
            ];
        }
    }

    if (!$resolved) {
        $resolved = [
            'country_code' => substr($headerCc, 0, 8),
            'country_name' => substr($headerCtry, 0, 100),
            'region_name'  => substr($headerRegion, 0, 100),
            'city_name'    => substr($headerCity, 0, 100),
            'isp_name'     => '',
        ];
    }

    if ($resolved['city_name'] !== '' or $resolved['country_name'] !== '') {
        saveIpGeoCache($pdo, $ip, $resolved);
    }

    $memCache[$ip] = $resolved;
    return $resolved;
}

function saveIpGeoCache(PDO $pdo, string $ip, array $geo): void
{
    try {
        $stmt = $pdo->prepare("
            INSERT INTO ip_geo_cache (ip_address, country_code, country_name, region_name, city_name, isp_name)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                country_code = VALUES(country_code),
                country_name = VALUES(country_name),
                region_name  = VALUES(region_name),
                city_name    = VALUES(city_name),
                isp_name     = VALUES(isp_name),
                updated_at   = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            $ip,
            $geo['country_code'] ?? '',
            $geo['country_name'] ?? '',
            $geo['region_name'] ?? '',
            $geo['city_name'] ?? '',
            $geo['isp_name'] ?? '',
        ]);
    } catch (Throwable $e) {}
}

function backfillMissingGeoLocations(PDO $pdo): void
{
    $lockFile = sys_get_temp_dir() . '/dg_geo_backfill.lock';
    if (file_exists($lockFile) and (time() - (int)@filemtime($lockFile)) < 60) {
        return;
    }
    @touch($lockFile);

    try {
        // Reclassify historical Hostinger IPv6 internal requests as bot traffic
        $pdo->exec("
            UPDATE user_activity_logs
            SET visitor_type = 'bot',
                city_name    = CASE WHEN city_name = '' OR city_name = 'Unknown City' THEN 'Mumbai (Hostinger Edge)' ELSE city_name END,
                region_name  = CASE WHEN region_name = '' THEN 'Maharashtra' ELSE region_name END,
                country_name = CASE WHEN country_name = '' OR country_name = 'Unknown' THEN 'India' ELSE country_name END,
                country_code = CASE WHEN country_code = '' OR country_code = 'UN' THEN 'IN' ELSE country_code END,
                isp_name     = CASE WHEN isp_name = '' THEN 'Hostinger International Ltd' ELSE isp_name END
            WHERE ip_address LIKE '2a02:4780:%'
              AND visitor_type = 'guest'
        ");

        $ips = $pdo->query("
            SELECT DISTINCT ip_address
            FROM user_activity_logs
            WHERE ip_address <> ''
              AND (
                  city_name = ''
                  OR city_name = 'Unknown City'
                  OR city_name = 'Unknown Location'
                  OR country_name = ''
                  OR country_name = 'Unknown'
              )
            LIMIT 15
        ")->fetchAll(PDO::FETCH_COLUMN);

        if (!$ips) {
            return;
        }

        $upd = $pdo->prepare("
            UPDATE user_activity_logs
            SET country_code = CASE WHEN ? <> '' THEN ? ELSE country_code END,
                country_name = CASE WHEN ? <> '' THEN ? ELSE country_name END,
                region_name  = CASE WHEN ? <> '' THEN ? ELSE region_name END,
                city_name    = CASE WHEN ? <> '' THEN ? ELSE city_name END,
                isp_name     = CASE WHEN ? <> '' THEN ? ELSE isp_name END
            WHERE ip_address = ?
              AND (
                  city_name = ''
                  OR city_name = 'Unknown City'
                  OR city_name = 'Unknown Location'
                  OR country_name = ''
                  OR country_name = 'Unknown'
              )
        ");

        foreach ($ips as $ip) {
            $ip = trim((string)$ip);
            if ($ip === '') {
                continue;
            }
            $geo = resolveIpGeolocation($pdo, $ip, false);
            if (($geo['city_name'] ?? '') !== '' or ($geo['country_name'] ?? '') !== '') {
                $upd->execute([
                    $geo['country_code'], $geo['country_code'],
                    $geo['country_name'], $geo['country_name'],
                    $geo['region_name'],  $geo['region_name'],
                    $geo['city_name'],    $geo['city_name'],
                    $geo['isp_name'],     $geo['isp_name'],
                    $ip,
                ]);
            }
        }
    } catch (Throwable $e) {}
}

function resolveEffectivePagePath(string $pagePath): string
{
    $clean = trim($pagePath);
    if ($clean === '' || $clean === '/api.php' || $clean === '/api') {
        $ref = (string)($_SERVER['HTTP_REFERER'] ?? '');
        if ($ref !== '') {
            $refPath = (string)(parse_url($ref, PHP_URL_PATH) ?? '');
            if ($refPath !== '' && $refPath !== '/api.php') {
                return substr($refPath, 0, 255);
            }
        }
    }
    return substr($clean !== '' ? $clean : '/', 0, 255);
}

function logUserActivity(string $actionType, string $pagePath = '/', string $detail = '', ?array $user = null, array $extra = []): void
{

    // Deduplicate identical page_view events within 30 seconds
    if ($actionType === 'page_view' && session_status() === PHP_SESSION_ACTIVE) {
        $pvKey = md5($actionType . '|' . ($pagePath ?? '') . '|' . ($detail ?? ''));
        $nowTs = time();
        if (($_SESSION['dg_last_pv_dedupe_key'] ?? '') === $pvKey && ($nowTs - (int)($_SESSION['dg_last_pv_dedupe_ts'] ?? 0)) < 30) {
            return;
        }
        $_SESSION['dg_last_pv_dedupe_key'] = $pvKey;
        $_SESSION['dg_last_pv_dedupe_ts'] = $nowTs;
    }

    // Never log admin dashboard refreshes or internal admin endpoints as bot/crawler hits
    $reqPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? $pagePath), PHP_URL_PATH) ?? '');
    if (stripos($reqPath, '/admin') === 0 || stripos($pagePath, '/admin') === 0) {
        return;
    }
    // Skip Hostinger internal edge/uptime loopback probes (2a02:4780::/32)
    $checkIp = getClientIpAddress();
    if ($checkIp !== '' && stripos($checkIp, '2a02:4780:') === 0) {
        return;
    }
    try {
        $pdo = getDB();
        ensureAdminSchema($pdo);

        if ($user === null and function_exists('currentUser')) {
            $user = currentUser();
        }

        $ip          = getClientIpAddress();
        $ua          = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $isBot       = !$user && isBotOrServerTraffic($ua, $ip);

        $visitorUid  = getVisitorUid($isBot);
        $visitorType = $user
            ? ((($user['role'] ?? 'user') === 'admin') ? 'admin' : 'member')
            : ($isBot ? 'bot' : 'guest');
        $userId      = $user ? (int)($user['id'] ?? 0) : null;
        $userEmail   = $user ? (string)($user['email'] ?? '') : '';
        $userName    = $user ? (string)($user['full_name'] ?? '') : '';

        $deviceInfo  = parseDeviceInfo($ua, $isBot);
        $referrer    = substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 250);
        $effectivePage = resolveEffectivePagePath($pagePath);

        $geo         = resolveIpGeolocation($pdo, $ip, true);
        $countryCode = $geo['country_code'];
        $countryName = $geo['country_name'];
        $regionName  = $geo['region_name'];
        $cityName    = $geo['city_name'];
        $ispName     = $geo['isp_name'];

        $contextPayload = array_merge([
            'visitor_uid'  => $visitorUid,
            'visitor_type' => $visitorType,
            'action_type'  => $actionType,
            'page_path'    => $effectivePage,
            'detail'       => $detail,
            'ip'           => $ip,
            'country'      => $countryName,
            'region'       => $regionName,
            'city'         => $cityName,
            'isp'          => $ispName,
            'device'       => $deviceInfo,
            'referrer'     => $referrer,
            'timestamp'    => gmdate('c'),
        ], $extra);

        $stmt = $pdo->prepare("
            INSERT INTO user_activity_logs
            (visitor_uid, visitor_type, user_id, user_email, user_name, action_type, page_path, action_detail,
             country_code, country_name, region_name, city_name, isp_name, device_info, referrer_url, ip_address, context_json)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $visitorUid,
            $visitorType,
            $userId ?: null,
            $userEmail,
            $userName,
            substr($actionType, 0, 64),
            $effectivePage,
            $detail,
            $countryCode,
            $countryName,
            $regionName,
            $cityName,
            $ispName,
            $deviceInfo,
            $referrer,
            $ip,
            json_encode($contextPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);

        backfillMissingGeoLocations($pdo);
    } catch (Throwable $e) {
        // Never break frontend rendering if logging fails
    }
}

function recordSearchedEntity(string $platform, string $rawTarget, string $sourcePage = '/'): void
{
    $platform = strtolower(trim($platform));
    if (!in_array($platform, ['youtube', 'instagram', 'website'], true)) {
        $platform = 'youtube';
    }
    $clean = trim($rawTarget);
    if ($clean === '') return;

    if ($platform === 'website') {
        $norm = strtolower(preg_replace('~^https?://(www\.)?~i', '', $clean));
        $norm = preg_replace('~/.*$~', '', (string)$norm);
        $norm = preg_replace('/:\d+$/', '', (string)$norm);
        $display = $norm;
    } else {
        $norm = strtolower(ltrim(preg_replace('/\s+/', '', $clean), '@'));
        $display = '@' . $norm;
    }
    if ($norm === '' || strlen($norm) > 180) return;

    try {
        $pdo = getDB();
        ensureAdminSchema($pdo);
        $stmt = $pdo->prepare("
            INSERT INTO searched_entities (platform, normalized_target, display_target, search_count, last_source_page)
            VALUES (?, ?, ?, 1, ?)
            ON DUPLICATE KEY UPDATE
                display_target   = VALUES(display_target),
                search_count     = search_count + 1,
                last_source_page = VALUES(last_source_page),
                last_seen_at     = CURRENT_TIMESTAMP
        ");
        $stmt->execute([$platform, $norm, $display, resolveEffectivePagePath($sourcePage)]);
    } catch (Throwable $e) {
        // Never break frontend if tracking fails
    }
}
