<?php
// public_html/webhook.php
// Dodo Payments Webhook Handler for dginfotech.ai

require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

// 1. Read raw body and Standard Webhooks headers
$payload   = file_get_contents('php://input');
$msgId     = $_SERVER['HTTP_WEBHOOK_ID'] ?? '';
$timestamp = $_SERVER['HTTP_WEBHOOK_TIMESTAMP'] ?? '';
$signature = $_SERVER['HTTP_WEBHOOK_SIGNATURE'] ?? '';

if (!$payload || !$msgId || !$timestamp || !$signature) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing required webhook headers or payload']);
    exit;
}

// 2. Verify HMAC-SHA256 signature (Standard Webhooks spec)
$secret = defined('DODO_WEBHOOK_SECRET') ? DODO_WEBHOOK_SECRET : '';
if (empty($secret)) {
    http_response_code(500);
    echo json_encode(['error' => 'DODO_WEBHOOK_SECRET not configured']);
    exit;
}

// Strip 'whsec_' prefix and base64-decode secret key
$secretKey = base64_decode(preg_replace('/^whsec_/', '', $secret));
$signedContent = "{$msgId}.{$timestamp}.{$payload}";
$expectedSig = base64_encode(hash_hmac('sha256', $signedContent, $secretKey, true));

// Header can contain multiple space-separated signatures like "v1,abc... v1,def..."
$verified = false;
foreach (explode(' ', $signature) as $sigPart) {
    $parts = explode(',', $sigPart, 2);
    if (count($parts) === 2 && $parts[0] === 'v1' && hash_equals($expectedSig, $parts[1])) {
        $verified = true;
        break;
    }
}

if (!$verified) {
    http_response_code(401);
    echo json_encode(['error' => 'Invalid webhook signature']);
    exit;
}

// 3. Parse event JSON
$event = json_decode($payload, true);
$eventType = $event['type'] ?? '';
$data      = $event['data'] ?? [];

// Map your Dodo Payments Product IDs to plan slug & monthly credits
$plans = [
    'pdt_0NuPm2LkwUpDhCBXyT2Mg' => ['plan' => 'starter', 'credits' => 30],
    'pdt_0NuPmSsLKklz1Kni1oRR5' => ['plan' => 'pro',     'credits' => 120],
    'pdt_0NuPmfeBbhuGVMtIf1Eyw' => ['plan' => 'agency',  'credits' => 350],
];

$productId = $data['product_id'] ?? ($data['product_cart'][0]['product_id'] ?? '');
$email     = $data['customer']['email'] ?? '';

if (empty($email)) {
    http_response_code(200);
    echo json_encode(['status' => 'ignored', 'reason' => 'no customer email']);
    exit;
}

try {
    // Adjust variable name if your config.php uses $conn instead of $pdo
    if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
        $pdo = $conn;
    }

    if (in_array($eventType, ['payment.succeeded', 'subscription.active', 'subscription.renewed'], true)) {
        if (!isset($plans[$productId])) {
            http_response_code(200);
            echo json_encode(['status' => 'ignored', 'reason' => 'unmapped product_id: ' . $productId]);
            exit;
        }

        $planInfo = $plans[$productId];

        // Log the credit grant in credit_transactions
        $stmt = $pdo->prepare(
            "INSERT INTO credit_transactions (user_email, plan_name, credits_delta, event_type, reference_id, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $email,
            $planInfo['plan'],
            $planInfo['credits'],
            $eventType,
            $msgId
        ]);

    } elseif ($eventType === 'subscription.cancelled') {
        $stmt = $pdo->prepare(
            "INSERT INTO credit_transactions (user_email, plan_name, credits_delta, event_type, reference_id, created_at)
             VALUES (?, 'free', 0, ?, ?, NOW())"
        );
        $stmt->execute([$email, $eventType, $msgId]);
    }

    http_response_code(200);
    echo json_encode(['status' => 'ok', 'event' => $eventType]);
} catch (Throwable $e) {
    error_log('Dodo webhook error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error']);
}
