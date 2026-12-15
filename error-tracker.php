<?php
// error-tracker.php — Captures client-side JS errors & failed API calls into user_activity_logs for /admin
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/activity-logger.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false]);
    exit;
}

$raw = (string)file_get_contents('php://input');
$data = json_decode($raw, true);

if (is_array($data)) {
    $errType   = trim((string)($data['type'] ?? 'js_error'));
    $pageRoute = trim((string)($data['route'] ?? '/'));
    $message   = trim((string)($data['message'] ?? 'Unknown client error'));
    $source    = trim((string)($data['source'] ?? ''));

    $detail = $message . ($source !== '' ? (' [' . $source . ']') : '');
    logUserActivity($errType, $pageRoute, $detail);
}

echo json_encode(['ok' => true]);
