<?php
// geo-api.php — AI Search Visibility (GEO / LLM Citation) Audit & Fix Engine
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
if (file_exists(__DIR__ . '/plan-guard.php')) {
    require_once __DIR__ . '/plan-guard.php';
}

function geoJson(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    geoJson(['ok' => false, 'error' => 'Method not allowed. Use POST.'], 405);
}

$rawBody = file_get_contents('php://input');
$input = json_decode((string)$rawBody, true);
if (!is_array($input)) {
    $input = $_POST;
}

$targetUrl = trim((string)($input['url'] ?? ''));
if ($targetUrl === '') {
    geoJson(['ok' => false, 'error' => 'Please enter a website URL.'], 400);
}
if (!preg_match('#^https?://#i', $targetUrl)) {
    $targetUrl = 'https://' . $targetUrl;
}
if (!filter_var($targetUrl, FILTER_VALIDATE_URL)) {
    geoJson(['ok' => false, 'error' => 'Invalid URL format. Example: https://example.com'], 400);
}

$apiKey = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : trim((string)getenv('GEMINI_API_KEY'));
$model  = defined('GEMINI_MODEL') ? trim((string)GEMINI_MODEL) : 'gemini-3.5-flash-lite';

if ($apiKey === '' || str_contains($apiKey, 'YOUR_COPIED_KEY')) {
    geoJson([
        'ok' => false,
        'error' => 'Gemini API key is not configured. Add define("GEMINI_API_KEY", "AIza..."); to config.php.'
    ], 500);
}

$pdo = null;
try {
    if (function_exists('getDB')) {
        $pdo = getDB();
    }
} catch (Throwable $e) {
    $pdo = null;
}

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

// Optional: Check credit balance before calling Gemini (1 credit per GEO audit)
$creditsRemaining = null;
if ($pdo && $userId && function_exists('dgGetEntitlements')) {
    $ent = dgGetEntitlements($pdo, $userId);
    $creditsRemaining = (int)($ent['credits_remaining'] ?? 0);
    if ($creditsRemaining <= 0) {
        geoJson([
            'ok' => false,
            'error' => 'You have 0 AI credits remaining. Please upgrade on /pricing to run more audits.',
            'upgrade_url' => '/pricing'
        ], 402);
    }
}

// 1. Fetch target page HTML
$ch = curl_init($targetUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_MAXREDIRS      => 4,
    CURLOPT_TIMEOUT        => 12,
    CURLOPT_CONNECTTIMEOUT => 6,
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; DGInfoTech-GEO-Bot/1.0; +https://dginfotech.ai)',
]);
$html = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
$finalUrl = (string)curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
$curlErr = curl_error($ch);
curl_close($ch);

if (!is_string($html) || $html === '' || $httpCode >= 400) {
    geoJson([
        'ok' => false,
        'error' => 'Could not fetch URL (HTTP ' . $httpCode . ($curlErr ? ': ' . $curlErr : '') . '). Ensure the site is publicly accessible.'
    ], 422);
}

// 2. Extract lightweight structural signals for Gemini (strip scripts/styles first so JS template strings are ignored)
$title = '';
if (preg_match('#<title[^>]*>(.*?)</title>#is', $html, $m)) {
    $title = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
}

$metaDesc = '';
if (preg_match('#<meta[^>]+name=["\']description["\'][^>]+content=["\'](.*?)["\']#is', $html, $m) ||
    preg_match('#<meta[^>]+content=["\'](.*?)["\'][^>]+name=["\']description["\']#is', $html, $m)) {
    $metaDesc = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
}

$hasJsonLd = (stripos($html, 'application/ld+json') !== false);
$hasJsonLdLabel = $hasJsonLd ? 'Yes' : 'No';

$cleanHtml = (string)preg_replace('#<(script|style|noscript|svg|iframe)[^>]*>.*?</\1>#is', ' ', $html);

$headings = [];
if (preg_match_all('#<(h[1-3])[^>]*>(.*?)</\1>#is', $cleanHtml, $hm, PREG_SET_ORDER)) {
    foreach (array_slice($hm, 0, 18) as $hMatch) {
        $hText = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($hMatch[2]), ENT_QUOTES, 'UTF-8')));
        if ($hText !== '') {
            $headings[] = strtoupper($hMatch[1]) . ': ' . mb_substr($hText, 0, 140);
        }
    }
}
$implodeHeadings = !empty($headings) ? implode("\n", $headings) : 'No H1-H3 headings detected.';

$bodyText = trim((string)preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($cleanHtml), ENT_QUOTES, 'UTF-8')));
$bodySample = mb_substr($bodyText, 0, 4500);

// 3. Build Gemini prompt demanding strict JSON output
$prompt = <<<PROMPT
You are a senior AI Search Visibility (GEO / AEO) auditor helping agencies in the USA, UK, UAE, and Saudi Arabia optimize websites to get cited by ChatGPT, Gemini, Perplexity, and Google AI Overviews.

Analyze this webpage snapshot:
URL: {$finalUrl}
Title: {$title}
Meta Description: {$metaDesc}
Has Existing JSON-LD Schema: {$hasJsonLdLabel}
Headings:
{$implodeHeadings}

Body Excerpt (truncated):
{$bodySample}

Return ONLY valid JSON (no markdown code fences) with this exact schema:
{
  "geo_score": <integer 0-100>,
  "grade": "<A+|A|B+|B|C|D>",
  "summary": "<2 sentence executive summary of LLM citation readiness>",
  "top_gaps": [
    {"severity": "high|medium|low", "issue": "<specific gap>", "impact": "<why LLMs skip this page>"}
  ],
  "json_ld_schema": "<complete valid JSON-LD <script type=\"application/ld+json\">...</script> string tailored to this exact page>",
  "page_rewrites": [
    {"section": "Hero Headline / H1", "before": "<current or inferred>", "after": "<clear entity-rich rewrite for AI citation>"},
    {"section": "Meta Description", "before": "<current meta>", "after": "<155-char factual answer-first rewrite>"},
    {"section": "FAQ / AI Answer Snippet", "before": "Missing direct Q&A block", "after": "<concise 2-sentence factual answer block>"}
  ],
  "client_pitch": "<short 3-sentence email pitch an agency can send to the site owner using these exact findings>"
}
PROMPT;

$geminiEndpoint = 'https://generativelanguage.googleapis.com/v1beta/models/' . urlencode($model) . ':generateContent?key=' . urlencode($apiKey);
$reqPayload = [
    'contents' => [
        ['parts' => [['text' => $prompt]]]
    ],
    'generationConfig' => [
        'temperature'      => 0.3,
        'maxOutputTokens'  => 2048,
        'responseMimeType' => 'application/json',
    ],
];

$gch = curl_init($geminiEndpoint);
curl_setopt_array($gch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS     => json_encode($reqPayload),
    CURLOPT_TIMEOUT        => 35,
]);
$gRaw = curl_exec($gch);
$gCode = (int)curl_getinfo($gch, CURLINFO_HTTP_CODE);
$gErr = curl_error($gch);
curl_close($gch);

if (!is_string($gRaw) || $gRaw === '' || $gCode >= 400) {
    $gErrData = is_string($gRaw) ? json_decode($gRaw, true) : null;
    $gDetail = $gErrData['error']['message'] ?? $gErr ?: 'Check your API key and quota in Google AI Studio.';
    geoJson([
        'ok' => false,
        'error' => 'Gemini API error (HTTP ' . $gCode . '): ' . $gDetail
    ], 502);
}

$gData = json_decode($gRaw, true);
$aiText = $gData['candidates'][0]['content']['parts'][0]['text'] ?? '';
$aiText = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim((string)$aiText));
$audit = json_decode((string)$aiText, true);

if (!is_array($audit) || !isset($audit['geo_score'])) {
    geoJson([
        'ok' => false,
        'error' => 'AI returned an unreadable format. No credits were deducted — please retry.'
    ], 502);
}

// 4. Persist audit & deduct 1 credit only after successful AI output
$auditId = null;
$newBalance = $creditsRemaining;

if ($pdo) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO geo_audits (user_id, target_url, geo_score, ai_model_used, audit_json)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            substr($finalUrl ?: $targetUrl, 0, 255),
            (int)$audit['geo_score'],
            $model,
            json_encode($audit, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
        $auditId = (int)$pdo->lastInsertId();

        if ($userId && function_exists('dgConsumeCredits')) {
            dgConsumeCredits($pdo, $userId, 'geo_audit', 1);
        }
        if ($userId) {
            $balAfter = max(0, ($creditsRemaining ?? 1) - 1);
            $newBalance = $balAfter;
            $tx = $pdo->prepare("
                INSERT INTO credit_transactions (user_id, action_key, credits_delta, balance_after, note)
                VALUES (?, 'geo_audit', -1, ?, ?)
            ");
            $tx->execute([$userId, $balAfter, 'GEO Audit: ' . substr($finalUrl ?: $targetUrl, 0, 120)]);
        }
    } catch (Throwable $e) {
        // Non-fatal: still return the completed audit to the user
    }
}

geoJson([
    'ok'                => true,
    'audit_id'          => $auditId,
    'url'               => $finalUrl ?: $targetUrl,
    'model'             => $model,
    'credits_remaining' => $newBalance,
    'audit'             => $audit,
]);
