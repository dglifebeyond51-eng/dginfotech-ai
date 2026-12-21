<?php
if (isset($_GET['dry']) && $_GET['dry'] === '1') { ob_start(); }

// public_html/cron-auto-outreach.php — Automated GEO Audit & Email Outreach Engine
require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

// 1. Protect endpoint when accessed via browser (CLI cron bypasses this)
$secretKey = defined('CRON_SECRET_KEY') ? CRON_SECRET_KEY : 'dg_geo_2026_test';
if (php_sapi_name() !== 'cli' && ($_GET['key'] ?? '') !== $secretKey) {
    http_response_code(403);
    die('Forbidden: invalid cron key.');
}

header('Content-Type: text/plain; charset=utf-8');

$pdo        = getDB();
$fromEmail  = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';
$dailyLimit = 15; // Safe daily cap to protect domain deliverability

// 2. Fetch queued leads
$stmt = $pdo->prepare("SELECT * FROM auto_leads WHERE status = 'queued' ORDER BY id ASC LIMIT ?");
$stmt->bindValue(1, $dailyLimit, PDO::PARAM_INT);
$stmt->execute();
$leads = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($leads)) {
    echo "No queued leads found in auto_leads.\n";
    exit;
}

/**
 * Fetches homepage HTML and computes a basic GEO visibility score + top gap.
 */
function runQuickGeoAudit(string $domain): array {
    $url = (strpos($domain, 'http') === 0) ? $domain : 'https://' . ltrim($domain, '/');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; DGInfoTechGEO/1.0; +' . SITE_URL . ')',
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $html     = (string)curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode === 0 || $html === '') {
        return ['score' => 50, 'gap' => 'unreachable homepage metadata or slow server response'];
    }

    $score = 100;
    $gaps  = [];

    $hasJsonLd = (stripos($html, 'application/ld+json') !== false);
    if (!$hasJsonLd) {
        $score -= 30;
        $gaps[] = 'missing JSON-LD structured entity schema';
    }

    $hasFaq = (stripos($html, 'FAQPage') !== false || stripos($html, 'HowTo') !== false);
    if (!$hasFaq) {
        $score -= 20;
        $gaps[] = 'missing conversational Q&A / FAQPage schema for ChatGPT & Perplexity citations';
    }

    $hasMetaDesc = (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']{40,})["\']/i', $html) === 1);
    if (!$hasMetaDesc) {
        $score -= 15;
        $gaps[] = 'thin or missing meta description for AI summary extraction';
    }

    $score = max(15, min(95, $score));
    $topGap = !empty($gaps) ? $gaps[0] : 'opportunity to expand entity schema and FAQ blocks';

    return ['score' => $score, 'gap' => $topGap];
}

/**
 * Sends email via authenticated Hostinger SMTP (SSL port 465).
 */
function sendHostingerSmtp(string $to, string $subject, string $body, string $fromEmail, string $fromName, array &$debug = []): bool {
    $host = defined('SMTP_HOST') ? SMTP_HOST : 'smtp.hostinger.com';
    $port = defined('SMTP_PORT') ? (int)SMTP_PORT : 465;
    $user = defined('SMTP_USER') ? SMTP_USER : $fromEmail;
    $pass = defined('SMTP_PASS') ? SMTP_PASS : '';

    if ($pass === '') {
        $debug[] = 'SMTP_PASS is not set in config.php';
        return false;
    }

    $ctx = stream_context_create(['ssl' => ['verify_peer' => false, 'verify_peer_name' => false]]);
    $fp = @stream_socket_client("ssl://{$host}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        $debug[] = "Connect failed: {$errstr} ({$errno})";
        return false;
    }

    $read = function () use ($fp) {
        $resp = '';
        while ($line = fgets($fp, 515)) {
            $resp .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }
        return $resp;
    };
    $cmd = function (string $line) use ($fp, $read, &$debug) {
        fwrite($fp, $line . "\r\n");
        $r = $read();
        $debug[] = trim($r);
        return $r;
    };

    $debug[] = trim($read());
    $cmd('EHLO ' . SITE_DOMAIN);
    $cmd('AUTH LOGIN');
    $cmd(base64_encode($user));
    $authResp = $cmd(base64_encode($pass));
    if (strpos($authResp, '235') !== 0) {
        fclose($fp);
        return false;
    }

    $cmd("MAIL FROM:<{$fromEmail}>");
    $cmd("RCPT TO:<{$to}>");
    $cmd('DATA');

    $headers = implode("\r\n", [
        "Date: " . date('r'),
        "From: {$fromName} <{$fromEmail}>",
        "Reply-To: {$fromEmail}",
        "To: <{$to}>",
        "Subject: {$subject}",
        "MIME-Version: 1.0",
        "Content-Type: text/html; charset=UTF-8",
        "Content-Transfer-Encoding: 8bit",
    ]);

    fwrite($fp, $headers . "\r\n\r\n" . str_replace("\r\n.", "\r\n..", $body) . "\r\n.\r\n");
    $dataResp = $read();
    $debug[] = trim($dataResp);
    $cmd('QUIT');
    fclose($fp);

    return (strpos($dataResp, '250') === 0);
}

// 3. Process each lead
foreach ($leads as $lead) {
    $id      = (int)$lead['id'];
    $domain  = trim((string)$lead['domain']);
    $toEmail = trim((string)$lead['email']);
    $company = trim((string)($lead['company_name'] ?: $domain));

    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        $pdo->prepare("UPDATE auto_leads SET status = 'failed', top_gap = 'Invalid email' WHERE id = ?")->execute([$id]);
        echo "[SKIP] Invalid email for {$domain}\n";
        continue;
    }

    $audit    = runQuickGeoAudit($domain);
    $score    = $audit['score'];
    $topGap   = $audit['gap'];
    $auditUrl = SITE_URL . '/track.php?t=click&lid=' . $id . '&url=' . urlencode($domain);

    $subject     = "AI Search (GEO) audit for {$domain} — Score: {$score}/100";
    $safeCompany = htmlspecialchars($company, ENT_QUOTES, 'UTF-8');
    $safeDomain  = htmlspecialchars($domain, ENT_QUOTES, 'UTF-8');
    $safeGap     = htmlspecialchars($topGap, ENT_QUOTES, 'UTF-8');
    $safeUrl     = htmlspecialchars($auditUrl, ENT_QUOTES, 'UTF-8');
    $logoUrl     = SITE_LOGO_URL;

    $body = "<div style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color: #0f172a; line-height: 1.6; max-width: 600px;\">"
          . "<p>Hi {$safeCompany} Team,</p>"
          . "<p>We ran an automated AI Search (GEO) visibility audit on <strong>{$safeDomain}</strong> to evaluate how well it is structured for citations in ChatGPT, Perplexity, and Google AI Overviews.</p>"
          . "<p style=\"margin-bottom: 6px;\">Here is a quick summary of what we found:</p>"
          . "<ul style=\"padding-left: 18px; margin-top: 0;\">"
          . "<li><strong>AI Readiness Score:</strong> {$score}/100</li>"
          . "<li><strong>Primary Gap:</strong> {$safeGap}</li>"
          . "</ul>"
          . "<p>You can view the live audit report&mdash;including ready-to-paste JSON-LD schema and prioritized fixes&mdash;here:<br>"
          . "<a href=\"{$safeUrl}\" style=\"color: #4f46e5; font-weight: 600;\">{$safeUrl}</a></p>"
          . "<p>If you manage multiple client websites, our Agency Plan also supports white-label PDF reports with your own logo, brand colors, and contact details.</p>"
          . "<p style=\"margin-top: 24px;\">Best regards,<br><strong>Team " . SITE_NAME . "</strong><br>"
          . "<a href=\"" . SITE_URL . "\" style=\"color: #4f46e5; text-decoration: none;\">" . SITE_URL . "</a> | "
          . "<a href=\"mailto:{$fromEmail}\" style=\"color: #4f46e5; text-decoration: none;\">{$fromEmail}</a></p>"
          . "<p style=\"margin-top: 12px;\"><a href=\"" . SITE_URL . "\"><img src=\"{$logoUrl}\" alt=\"" . SITE_NAME . "\" width=\"260\" style=\"width: 100%; max-width: 260px; height: auto; border: 0; display: block; margin-top: 8px;\"></a></p>"
          . "<p style=\"font-size: 11px; color: #64748b; margin-top: 18px;\">(Reply &ldquo;no&rdquo; anytime to opt out of future audits.)</p>"
          . "<img src=\"" . SITE_URL . "/track.php?t=open&amp;lid={$id}\" width=\"1\" height=\"1\" alt=\"\" style=\"display:none;\">"
          . "</div>";

    $smtpDebug = [];
    $sent = sendHostingerSmtp($toEmail, $subject, $body, $fromEmail, 'DGInfotech AI', $smtpDebug);
    if (!$sent) {
        echo "    SMTP Error: " . end($smtpDebug) . "\n";
    }

    $upd = $pdo->prepare("
        UPDATE auto_leads
        SET geo_score = ?, top_gap = ?, email_subject = ?, email_body = ?, status = ?, sent_at = NOW()
        WHERE id = ?
    ");
    $upd->execute([$score, $topGap, $subject, $body, $sent ? 'sent' : 'failed', $id]);

    echo ($sent ? '[SENT] ' : '[FAIL] ') . "{$domain} ({$toEmail}) | Score: {$score}/100 | Gap: {$topGap}\n";
    sleep(2); // Gentle pacing between sends
}

echo "Done.\n";

// --- Automated 3-4 Day Follow-Up Pass (Global Brand-Led Format) ---
try {
    $pdo->exec("ALTER TABLE auto_leads ADD COLUMN followup_sent_at DATETIME NULL DEFAULT NULL");
} catch (Throwable $e) {
    // Column already exists
}

try {
    $fuStmt = $pdo->query("
        SELECT *
        FROM auto_leads
        WHERE status = 'sent'
          AND followup_sent_at IS NULL
          AND sent_at IS NOT NULL
          AND sent_at <= (NOW() - INTERVAL 3 DAY)
          AND sent_at >= (NOW() - INTERVAL 14 DAY)
        ORDER BY sent_at ASC
        LIMIT 10
    ");
    $fuLeads = $fuStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($fuLeads as $lead) {
        $id          = (int)$lead['id'];
        $email       = trim((string)$lead['email']);
        $domain      = trim((string)$lead['domain']);
        $company     = trim((string)($lead['company_name'] ?? $domain));
        $score       = (int)($lead['geo_score'] ?? 0);
        $topGap      = trim((string)($lead['top_gap'] ?? 'missing structured JSON-LD schema'));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }

        $safeCompany = htmlspecialchars($company, ENT_QUOTES, 'UTF-8');
        $safeDomain  = htmlspecialchars($domain, ENT_QUOTES, 'UTF-8');
        $safeGap     = htmlspecialchars($topGap, ENT_QUOTES, 'UTF-8');
        $fromEmail   = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';
        $siteName    = defined('SITE_NAME') ? SITE_NAME : 'dginfotech.ai';
        $siteUrl     = defined('SITE_URL') ? SITE_URL : 'https://dginfotech.ai';
        $fuSubject   = "Re: AI Search (GEO) audit for {$domain} — Score: {$score}/100";

        $fuBody = "<div style=\"font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color: #0f172a; line-height: 1.6; max-width: 600px;\">"
                . "<p>Hi {$safeCompany} Team,</p>"
                . "<p>Following up briefly on the AI Search (GEO) audit we shared for <strong>{$safeDomain}</strong> ({$score}/100).</p>"
                . "<p>Closing the top gap&mdash;<strong>{$safeGap}</strong>&mdash;is a quick deployment that helps AI assistants accurately understand and cite your brand when buyers search.</p>"
                . "<p>Happy to send over the exact copy-paste schema snippet or a 1-page white-label PDF summary for your web team. Just reply &ldquo;send&rdquo; if you&rsquo;d like it.</p>"
                . "<p style=\"margin-top: 24px;\">Best regards,<br><strong>Team {$siteName}</strong><br>"
                . "<a href=\"{$siteUrl}\" style=\"color: #4f46e5; text-decoration: none;\">{$siteUrl}</a> | "
                . "<a href=\"mailto:{$fromEmail}\" style=\"color: #4f46e5; text-decoration: none;\">{$fromEmail}</a></p>"
                . "<p style=\"font-size: 11px; color: #64748b; margin-top: 18px;\">(Reply &ldquo;no&rdquo; anytime to opt out of future audits.)</p>"
                . "<img src=\"{$siteUrl}/track.php?t=open&amp;lid={$id}\" width=\"1\" height=\"1\" alt=\"\" style=\"display:none;\">"
                . "</div>";

        $fuDebug = [];
        $fuSent  = sendHostingerSmtp($email, $fuSubject, $fuBody, $fromEmail, 'DGInfotech AI', $fuDebug);

        if ($fuSent) {
            $pdo->prepare("UPDATE auto_leads SET followup_sent_at = NOW() WHERE id = ?")->execute([$id]);
            echo "  [FOLLOW-UP SENT] {$domain} -> {$email}\n";
        } else {
            echo "  [FOLLOW-UP FAIL] {$domain} -> {$email}: " . (end($fuDebug) ?: 'Unknown SMTP error') . "\n";
        }
        sleep(2); // Gentle pacing between sends
    }
} catch (Throwable $e) {
    // Non-fatal follow-up error
}

