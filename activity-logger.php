<?php
// activity-logger.php — Unified Guest + Member Activity, Geolocation, Device & Error Telemetry Logger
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
            INDEX idx_created_at (created_at)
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

function getVisitorUid(): string
{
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

function parseDeviceInfo(string $ua): string
{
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
    foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $parts = explode(',', (string)$_SERVER[$key]);
            $ip = trim($parts[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '';
}

function logUserActivity(string $actionType, string $pagePath = '/', string $detail = '', ?array $user = null, array $extra = []): void
{
    try {
        $pdo = getDB();
        ensureAdminSchema($pdo);

        if ($user === null and function_exists('currentUser')) {
            $user = currentUser();
        }

        $visitorUid  = getVisitorUid();
        $visitorType = $user ? ((($user['role'] ?? 'user') === 'admin') ? 'admin' : 'member') : 'guest';
        $userId      = $user ? (int)($user['id'] ?? 0) : null;
        $userEmail   = $user ? (string)($user['email'] ?? '') : '';
        $userName    = $user ? (string)($user['full_name'] ?? '') : '';

        $ip          = getClientIpAddress();
        $ua          = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $deviceInfo  = parseDeviceInfo($ua);
        $referrer    = substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 250);

        $countryCode = strtoupper(substr((string)($_SERVER['HTTP_CF_IPCOUNTRY'] ?? $_SERVER['GEOIP_COUNTRY_CODE'] ?? ''), 0, 8));
        $countryName = substr((string)($_SERVER['GEOIP_COUNTRY_NAME'] ?? ($countryCode === 'IN' ? 'India' : $countryCode)), 0, 100);
        $regionName  = substr((string)($_SERVER['HTTP_CF_REGION'] ?? $_SERVER['GEOIP_REGION_NAME'] ?? ''), 0, 100);
        $cityName    = substr((string)($_SERVER['HTTP_CF_IPCITY'] ?? $_SERVER['GEOIP_CITY'] ?? ''), 0, 100);
        $ispName     = '';

        $contextPayload = array_merge([
            'visitor_uid' => $visitorUid,
            'visitor_type' => $visitorType,
            'action_type' => $actionType,
            'page_path' => $pagePath,
            'detail' => $detail,
            'ip' => $ip,
            'device' => $deviceInfo,
            'referrer' => $referrer,
            'timestamp' => gmdate('c'),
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
            substr($pagePath, 0, 255),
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
    } catch (Throwable $e) {
        // Never break frontend rendering if logging fails
    }
}
