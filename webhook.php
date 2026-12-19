<?php
// public_html/webhook.php
// Dodo Payments Webhook Handler for dginfotech.ai

require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$supportEmail    = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';
$supportFromName = defined('SUPPORT_FROM_NAME') ? SUPPORT_FROM_NAME : 'dginfotech.ai Support';

// 1. Read raw body and Standard Webhooks headers
$payload   = file_get_contents('php://input');
$msgId     =$_SERVER['HTTP_WEBHOOK_ID'] ?? '';
$timestamp =$_SERVER['HTTP_WEBHOOK_TIMESTAMP'] ?? '';
$signature =$_SERVER['HTTP_WEBHOOK_SIGNATURE'] ?? '';

if (!$payload \vert{}\vert{} !$msgId || !$timestamp \vert{}\vert{} !$signature) {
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

$secretKey     = base64_decode(preg_replace('/^whsec_/', '',$secret));
$signedContent = "{$msgId}.{$timestamp}.{$payload}";
$expectedSig   = base64_encode(hash_hmac('sha256', $signedContent,$secretKey, true));

$verified = false;
foreach (explode(' ', $signature) as$sigPart) {
    $parts = explode(',',$sigPart, 2);
    if (count($parts) === 2 && $parts[0] === 'v1' && hash_equals($expectedSig, $parts[1])) {$verified = true;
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
$eventType =$event['type'] ?? '';
$data      =$event['data'] ?? [];

// Map Dodo Product IDs to plan slug & monthly credits
$plans = [
    'pdt_0NuPm2LkwUpDhCBXyT2Mg' => ['plan' => 'starter', 'label' => 'Starter', 'credits' => 30],
    'pdt_0NuPmSsLKklz1Kni1oRR5' => ['plan' => 'pro',     'label' => 'Pro',     'credits' => 120],
    'pdt_0NuPmfeBbhuGVMtIf1Eyw' => ['plan' => 'agency',  'label' => 'Agency',  'credits' => 350],
];

$productId      = $data['product_id'] ?? ($data['product_cart'][0]['product_id'] ?? '');
$email          = trim($data['customer']['email'] ?? '');
$name           = trim($data['customer']['name'] ?? 'Customer');
$customerId     =$data['customer']['customer_id'] ?? null;
$subscriptionId =$data['subscription_id'] ?? null;
$country        =$data['billing']['country'] ?? null;
$zipcode        =$data['billing']['zipcode'] ?? null;
$currency       = $data['currency'] ?? 'USD';$amountCents    = (int)($data['recurring_pre_tax_amount'] ?? $data['total_amount'] ?? 0);
$nextBillingRaw =$data['next_billing_date'] ?? null;
$nextBilling    = $nextBillingRaw ? date('Y-m-d H:i:s', strtotime($nextBillingRaw)) : null;

if (empty($email)) {
    http_response_code(200);
    echo json_encode(['status' => 'ignored', 'reason' => 'no customer email']);
    exit;
}

function dgSendSubscriptionEmail($toEmail, $toName,$planLabel, $credits,$subId, $nextBilling,$fromEmail, $fromName) {$subject  = "Welcome to dginfotech.ai {$planLabel} Plan — {$credits} AI Credits Active";
    $safeName = htmlspecialchars($toName, ENT_QUOTES, 'UTF-8');$safePlan = htmlspecialchars($planLabel, ENT_QUOTES, 'UTF-8');$safeSub  = htmlspecialchars((string)$subId, ENT_QUOTES, 'UTF-8');$safeNext = $nextBilling ? date('M j, Y', strtotime($nextBilling)) : 'Next billing cycle';
    $safeFrom = htmlspecialchars($fromEmail, ENT_QUOTES, 'UTF-8');

    $html = <<<HTML
<!DOCTYPE html>
<html>
<body style="font-family:Arial,sans-serif;background:#f8fafc;padding:24px;color:#0f172a;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;">
    <h2 style="margin-top:0;color:#4f46e5;">Welcome to dginfotech.ai, {$safeName}!</h2>
    <p>Thank you for subscribing to the <strong>{$safePlan}</strong> plan. Your account is now active with <strong>{$credits} AI GEO Audit credits</strong> per month.</p>
    <table style="width:100%;border-collapse:collapse;margin:18px 0;font-size:14px;">
      <tr><td style="padding:8px 0;color:#64748b;">Plan</td><td style="padding:8px 0;font-weight:bold;text-align:right;">{$safePlan}</td></tr>
      <tr><td style="padding:8px 0;color:#64748b;">Monthly Credits</td><td style="padding:8px 0;font-weight:bold;text-align:right;">{$credits} credits</td></tr>
      <tr><td style="padding:8px 0;color:#64748b;">Subscription ID</td><td style="padding:8px 0;font-family:monospace;text-align:right;">{$safeSub}</td></tr>
      <tr><td style="padding:8px 0;color:#64748b;">Next Renewal</td><td style="padding:8px 0;font-weight:bold;text-align:right;">{$safeNext}</td></tr>
    </table>
    <p style="margin:24px 0;">
      <a href="https://dginfotech.ai/geo-audit" style="background:#4f46e5;color:#ffffff;text-decoration:none;padding:12px 20px;border-radius:10px;font-weight:bold;display:inline-block;">Run Your First AI GEO Audit &rarr;</a>
    </p>
    <hr style="border:none;border-top:1px solid #e2e8f0;margin:24px 0;">
    <p style="font-size:12px;color:#64748b;margin:0;">
      Need help or have billing questions? Reply directly to this email or contact us at
      <a href="mailto:{$safeFrom}" style="color:#4f46e5;">{$safeFrom}</a>.
    </p>
  </div>
</body>
</html>
HTML;

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-type: text/html; charset=UTF-8\r\n";
    $headers .= "From: {$fromName} <{$fromEmail}>\r\n";
    $headers .= "Reply-To: {$fromEmail}\r\n";

    @mail($toEmail,$subject, $html,$headers);
}

try {
    if (!isset($pdo) && isset($conn) &&$conn instanceof PDO) {
        $pdo =$conn;
    }

    $uStmt =$pdo->prepare("SELECT id, credits_balance FROM users WHERE email = ? LIMIT 1");
    $uStmt->execute([$email]);$user   = $uStmt->fetch(PDO::FETCH_ASSOC);$userId = $user ? (int)$user['id'] : null;

    if (in_array($eventType, ['payment.succeeded', 'subscription.active', 'subscription.renewed'], true)) {
        if (!isset($plans[$productId])) {
            http_response_code(200);
            echo json_encode(['status' => 'ignored', 'reason' => 'unmapped product_id: ' . $productId]);
            exit;
        }

        $planInfo = $plans[$productId];

        // 1. Always store/update the buyer & subscription for Admin view
        $subStmt =$pdo->prepare(
            "INSERT INTO dodo_subscriptions
             (user_id, customer_id, customer_email, customer_name, billing_country, billing_zipcode, subscription_id, product_id, plan_name, credits_per_cycle, amount_cents, currency, status, next_billing_date, last_event_type)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?, ?)
             ON DUPLICATE KEY UPDATE
               user_id = COALESCE(VALUES(user_id), user_id),
               status = 'active',
               next_billing_date = COALESCE(VALUES(next_billing_date), next_billing_date),
               last_event_type = VALUES(last_event_type),
               updated_at = NOW()"
        );
        $subStmt->execute([
            $userId,$customerId,
            $email,$name,
            $country,$zipcode,
            $subscriptionId,$productId,
            $planInfo['plan'],$planInfo['credits'],
            $amountCents,$currency,
            $nextBilling,$eventType
        ]);

        // 2. If user is registered, grant credits & log in credit_transactions
        if ($user) {$prevBalance = (int)($user['credits_balance'] ?? 0);$delta       = (int)$planInfo['credits'];$newBalance  = $prevBalance +$delta;
            $note        = "Dodo {$planInfo['plan']} ({$eventType}) \vert{} msg:{$msgId}";

            $tx =$pdo->prepare(
                "INSERT INTO credit_transactions (user_id, action_key, credits_delta, balance_after, note, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())"
            );
            $tx->execute([$userId, 'dodo_' .$planInfo['plan'], $delta,$newBalance, $note]);

            $up =$pdo->prepare("UPDATE users SET credits_balance = ? WHERE id = ?");
            $up->execute([$newBalance,$userId]);
        }

        // 3. Send welcome/confirmation email from SUPPORT_EMAIL
        if (in_array($eventType, ['subscription.active', 'payment.succeeded'], true)) {
            dgSendSubscriptionEmail($email,$name, $planInfo['label'],$planInfo['credits'], $subscriptionId,$nextBilling, $supportEmail,$supportFromName);
        }

    } elseif ($eventType === 'subscription.cancelled') {
        if ($subscriptionId) {
            $cStmt =$pdo->prepare("UPDATE dodo_subscriptions SET status = 'cancelled', last_event_type = ?, updated_at = NOW() WHERE subscription_id = ?");
            $cStmt->execute([$eventType,$subscriptionId]);
        }

        if ($user) {
            $prevBalance = (int)($user['credits_balance'] ?? 0);
            $tx =$pdo->prepare(
                "INSERT INTO credit_transactions (user_id, action_key, credits_delta, balance_after, note, created_at)
                 VALUES (?, 'dodo_cancelled', 0, ?, ?, NOW())"
            );
            $tx->execute([$userId,$prevBalance, "Dodo subscription.cancelled | msg:{$msgId}"]);
        }
    }

    http_response_code(200);
    echo json_encode(['status' => 'ok', 'event' => $eventType, 'stored' => true, 'user_id' =>$userId]);
} catch (Throwable $e) {
    error_log('Dodo webhook error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
