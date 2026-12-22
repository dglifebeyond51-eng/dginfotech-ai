<?php
// seed-seo-niches.php — pSEO seeder for Country + Niche combo pages (v2.2.103)
require_once __DIR__ . '/db.php';

if (php_sapi_name() !== 'cli') {
    $user = currentUser();
    if (!$user || !isAdminUser($user)) {
        http_response_code(403);
        exit('Forbidden: Admin access or CLI required.');
    }
    header('Content-Type: text/plain; charset=UTF-8');
}

$pdo = getDB();

$targetCountries = [
    ['india', 'India', 'IN', 'INR', '₹', 0.35, 2.20],
    ['united-states', 'United States', 'US', 'USD', '$', 4.50, 14.00],
    ['united-kingdom', 'United Kingdom', 'GB', 'GBP', '£', 3.60, 11.00],
    ['canada', 'Canada', 'CA', 'CAD', 'C$', 3.80, 11.50],
    ['australia', 'Australia', 'AU', 'AUD', 'A$', 4.20, 12.50],
    ['germany', 'Germany', 'DE', 'EUR', '€', 3.20, 9.50],
    ['united-arab-emirates', 'United Arab Emirates', 'AE', 'AED', 'د.إ', 2.40, 7.80],
    ['singapore', 'Singapore', 'SG', 'SGD', 'S$', 2.60, 8.20],
    ['philippines', 'Philippines', 'PH', 'PHP', '₱', 0.45, 2.10],
    ['brazil', 'Brazil', 'BR', 'BRL', 'R$', 0.65, 2.80],
];

// [niche_slug, niche_label, low_multiplier, high_multiplier, context_sentence]
$niches = [
    ['finance', 'Personal Finance', 1.45, 1.85, 'Personal finance, investing, and credit-card content attracts top banking and fintech ad bids.'],
    ['tech', 'Tech & Software', 1.15, 1.40, 'Tech reviews, SaaS tutorials, and AI workflows command strong advertiser demand across desktop and mobile.'],
    ['education', 'Education & Tutorials', 0.95, 1.25, 'Educational explainers and skill-building courses earn consistent RPMs with long watch times.'],
    ['travel', 'Travel & Vlogs', 0.80, 1.10, 'Travel vlogs draw hotel, airline, and booking-platform ads with seasonal spikes during holidays.'],
    ['fitness', 'Health & Fitness', 0.85, 1.15, 'Fitness and wellness channels monetize well through supplement, apparel, and app sponsorships plus AdSense.'],
    ['food', 'Food & Cooking', 0.65, 0.95, 'Cooking and recipe videos rely on steady high-volume search traffic and evergreen ad impressions.'],
    ['motivation', 'Motivation & Spirituality', 0.70, 1.00, 'Storytelling, philosophy, and motivational channels build high repeat-viewer retention and steady ad fill.'],
    ['gaming', 'Gaming', 0.45, 0.75, 'Gaming videos generate lower per-view RPMs than finance, but offset it with high upload frequency and session time.'],
];

$stmt = $pdo->prepare("
    INSERT INTO seo_pages (
        slug, page_type, country_name, country_code,
        currency_code, currency_symbol, avg_rpm_low, avg_rpm_high,
        top_niche, niche_slug, meta_title, meta_description, unique_intro
    ) VALUES (?, 'niche', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        page_type = VALUES(page_type),
        country_name = VALUES(country_name),
        country_code = VALUES(country_code),
        currency_code = VALUES(currency_code),
        currency_symbol = VALUES(currency_symbol),
        avg_rpm_low = VALUES(avg_rpm_low),
        avg_rpm_high = VALUES(avg_rpm_high),
        top_niche = VALUES(top_niche),
        niche_slug = VALUES(niche_slug),
        meta_title = VALUES(meta_title),
        meta_description = VALUES(meta_description),
        unique_intro = VALUES(unique_intro)
");

$count = 0;
foreach ($targetCountries as [$cSlug, $cName, $cCode, $curCode, $curSym, $baseLow, $baseHigh]) {
    foreach ($niches as [$nSlug, $nLabel, $lowMult, $highMult, $context]) {
        $slug = "{$cSlug}/{$nSlug}";
        $rpmLow  = round($baseLow * $lowMult, 2);
        $rpmHigh = round($baseHigh * $highMult, 2);
        $title = "YouTube {$nLabel} RPM in {$cName} (2026) | dginfotech.ai";
        $desc  = "2026 YouTube RPM benchmark for {$nLabel} channels in {$cName}: \${$rpmLow}–\${$rpmHigh} per 1,000 views. Model monthly AdSense earnings.";
        $intro = "For {$nLabel} creators targeting {$cName}, average long-form YouTube RPM ranges from \${$rpmLow} to \${$rpmHigh}. {$context}";

        $stmt->execute([
            $slug, $cName, $cCode, $curCode, $curSym,
            $rpmLow, $rpmHigh, $nLabel, $nSlug, $title, $desc, $intro
        ]);
        $count++;
    }
}

echo "OK: Seeded/updated {$count} country+niche RPM pages in seo_pages.\n";
