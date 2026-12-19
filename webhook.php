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
$secretKey     = base64_decode(preg_replace('/^whsec_/', '', $secret));
$signedContent = "{$msgId}.{$timestamp}.{$payload}";
$expectedSig   = base64_encode(hash_hmac('sha256', $signedContent, $secretKey, true));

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
$event     = json_decode($payload, true);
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

    // Look up the user by email in your `users` table
    $uStmt = $pdo->prepare("SELECT id, credits_balance FROM users WHERE email = ? LIMIT 1");
    $uStmt->execute([$email]);
    $user = $uStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        error_log("Dodo webhook: No user found for email {$email}");
        http_response_code(200);
        echo json_encode(['status' => 'ignored', 'reason' => 'user not found: ' . $email]);
        exit;
    }

    $userId      = (int)$user['id'];
    $prevBalance = (int)($user['credits_balance'] ?? 0);

    if (in_array($eventType, ['payment.succeeded', 'subscription.active', 'subscription.renewed'], true)) {
        if (!isset($plans[$productId])) {
            http_response_code(200);
            echo json_encode(['status' => 'ignored', 'reason' => 'unmapped product_id: ' . $productId]);
            exit;
        }

        $planInfo   = $plans[$productId];
        $delta      = (int)$planInfo['credits'];
        $newBalance = $prevBalance + $delta;
        $note       = "Dodo {$planInfo['plan']} ({$eventType}) | msg:{$msgId}";

        // 1. Insert into your exact credit_transactions schema
        $stmt = $pdo->prepare(
            "INSERT INTO credit_transactions (user_id, action_key, credits_delta, balance_after, note, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->execute([
            $userId,
            'dodo_' . $planInfo['plan'],
            $delta,
            $newBalance,
            $note
        ]);

        // 2. Update the user's credits balance
        $up = $pdo->prepare("UPDATE users SET credits_balance = ? WHERE id = ?");
        $up->execute([$newBalance, $userId]);

    } elseif ($eventType === 'subscription.cancelled') {
        $stmt = $pdo->prepare(
            "INSERT INTO credit_transactions (user_id, action_key, credits_delta, balance_after, note, created_at)
             VALUES (?, 'dodo_cancelled', 0, ?, ?, NOW())"
        );
        $stmt->execute([
            $userId,
            $prevBalance,
            "Dodo subscription.cancelled | msg:{$msgId}"
        ]);
    }

    http_response_code(200);
    echo json_encode(['status' => 'ok', 'event' => $eventType, 'user_id' => $userId]);
} catch (Throwable $e) {
    error_log('Dodo webhook error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
