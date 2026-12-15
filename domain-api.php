<?php
// domain-api.php — Live Domain Status, SSL Certificate, Latency & Server Header Probe
ob_start();
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

function domainJsonOut(array $payload, int $status = 200): void
{
    if (ob_get_level() > 0) {
        ob_clean();
    }
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (file_exists(__DIR__ . '/activity-logger.php')) {
    try {
        require_once __DIR__ . '/activity-logger.php';
    } catch (Throwable $e) {}
}

$rawDomain = trim((string)($_GET['domain'] ?? $_POST['domain'] ?? $_GET['url'] ?? $_POST['url'] ?? $_GET['q'] ?? ''));
if ($rawDomain === '') {
    domainJsonOut(['ok' => false, 'error' => 'Please enter a valid domain name (e.g. dginfotech.ai).'], 400);
}

$host = preg_replace('~^https?://~i', '', $rawDomain);
$host = preg_replace('~/.*$~', '', $host);
$host = strtolower(trim((string)$host));

if ($host === '' or !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $host)) {
    domainJsonOut(['ok' => false, 'error' => 'Invalid domain format. Try example.com or dginfotech.ai.'], 400);
}

if (function_exists('logUserActivity')) {
    try {
        logUserActivity('domain_probe', '/domain-api.php', 'Probed domain: ' . $host);
    } catch (Throwable $e) {}
}

$ipAddress = @gethostbyname($host);
$dnsResolved = ($ipAddress !== $host and filter_var($ipAddress, FILTER_VALIDATE_IP) !== false);

// Inspect SSL certificate details
$sslValid = false;
$sslIssuer = 'None / HTTP Only';
$sslValidTo = 'N/A';
$sslDaysRemaining = null;

if ($dnsResolved and function_exists('stream_socket_client')) {
    $ctx = stream_context_create([
        'ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ]);
    $socket = @stream_socket_client("ssl://{$host}:443", $errno, $errstr, 5, STREAM_CLIENT_CONNECT, $ctx);
    if ($socket) {
        $params = stream_context_get_params($socket);
        $certResource = $params['options']['ssl']['peer_certificate'] ?? null;
        if ($certResource and function_exists('openssl_x509_parse')) {
            $certInfo = @openssl_x509_parse($certResource);
            if (is_array($certInfo)) {
                $validToTs = (int)($certInfo['validTo_time_t'] ?? 0);
                $validFromTs = (int)($certInfo['validFrom_time_t'] ?? 0);
                $now = time();
                $sslValid = ($validToTs > $now and $validFromTs <= $now);
                $sslIssuer = (string)($certInfo['issuer']['O'] ?? $certInfo['issuer']['CN'] ?? 'Valid SSL CA');
                $sslValidTo = $validToTs > 0 ? gmdate('Y-m-d', $validToTs) : 'N/A';
                $sslDaysRemaining = $validToTs > 0 ? (int)floor(($validToTs - $now) / 86400) : null;
            }
        }
        fclose($socket);
    }
}

// Probe HTTPS endpoint for HTTP status, latency, and headers
$targetUrl = ($sslValid ? 'https://' : 'http://') . $host . '/';
$httpCode = 0;
$latencyMs = 0;
$finalUrl = $targetUrl;
$headersMap = [];
$probeError = '';

if ($dnsResolved and function_exists('curl_init')) {
    $start = microtime(true);
    $ch = curl_init($targetUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HEADER => true,
        CURLOPT_NOBODY => false,
        CURLOPT_USERAGENT => 'dginfotech.ai-Domain-Probe/1.0',
    ]);
    $rawResp = curl_exec($ch);
    $latencyMs = (int)round((microtime(true) - $start) * 1000);
    if ($rawResp === false) {
        $probeError = curl_error($ch);
    } else {
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $finalUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $headerBlock = substr((string)$rawResp, 0, $headerSize);
        foreach (explode("\r\n", $headerBlock) as $line) {
            if (strpos($line, ':') !== false) {
                [$hName, $hVal] = explode(':', $line, 2);
                $headersMap[strtolower(trim($hName))] = trim($hVal);
            }
        }
    }
    curl_close($ch);
} elseif (!$dnsResolved) {
    $probeError = 'DNS lookup failed — domain does not resolve to an IPv4 address.';
}

$isOnline = ($httpCode >= 200 and $httpCode < 400);
$serverHeader = (string)($headersMap['server'] ?? $headersMap['x-powered-by'] ?? 'Hidden / Edge Proxy');
$contentType = (string)($headersMap['content-type'] ?? 'text/html');
$cacheStatus = (string)($headersMap['cf-cache-status'] ?? $headersMap['x-litespeed-cache'] ?? $headersMap['cache-control'] ?? 'Standard');

// Compute heuristic 0-100 health/authority readiness score
$score = 0;
if ($dnsResolved) $score += 25;
if ($isOnline) $score += 30;
if ($sslValid) $score += 25;
if ($latencyMs > 0 and $latencyMs <= 600) $score += 10;
elseif ($latencyMs > 0 and $latencyMs <= 1500) $score += 5;
if (isset($headersMap['strict-transport-security']) or isset($headersMap['content-security-policy']) or isset($headersMap['x-content-type-options'])) {
    $score += 10;
}

domainJsonOut([
    'ok' => true,
    'domain' => $host,
    'url' => $finalUrl,
    'online' => $isOnline,
    'status' => $isOnline ? 'Online' : ($dnsResolved ? 'Unreachable' : 'NXDOMAIN'),
    'httpCode' => $httpCode,
    'statusCode' => $httpCode,
    'ip' => $dnsResolved ? $ipAddress : 'Unresolved',
    'latencyMs' => $latencyMs,
    'responseTimeMs' => $latencyMs,
    'ssl' => [
        'valid' => $sslValid,
        'issuer' => $sslIssuer,
        'validTo' => $sslValidTo,
        'daysRemaining' => $sslDaysRemaining,
    ],
    'sslValid' => $sslValid,
    'sslIssuer' => $sslIssuer,
    'sslExpires' => $sslValidTo,
    'server' => $serverHeader,
    'contentType' => $contentType,
    'cache' => $cacheStatus,
    'authorityScore' => $score,
    'headers' => $headersMap,
    'error' => $probeError,
]);
