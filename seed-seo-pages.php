<?php
// seed-seo-pages.php — One-time pSEO seeder for 30 countries + YouTube RPM data (v2.2.102)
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

$pdo->exec("
    CREATE TABLE IF NOT EXISTS seo_pages (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        slug VARCHAR(120) NOT NULL UNIQUE,
        page_type ENUM('country','niche','lang') NOT NULL DEFAULT 'country',
        country_name VARCHAR(80) NOT NULL,
        country_code CHAR(2) NOT NULL,
        currency_code CHAR(3) NOT NULL,
        currency_symbol VARCHAR(8) NOT NULL,
        avg_rpm_low DECIMAL(6,2) NOT NULL,
        avg_rpm_high DECIMAL(6,2) NOT NULL,
        top_niche VARCHAR(100) NOT NULL,
        niche_slug VARCHAR(80) DEFAULT NULL,
        meta_title VARCHAR(160) NOT NULL,
        meta_description VARCHAR(255) NOT NULL,
        unique_intro TEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$countries = [
    ['united-states', 'United States', 'US', 'USD', '$', 4.50, 14.00, 'Personal Finance & SaaS', 'The United States remains the highest-spending YouTube ad market globally, driven by intense advertiser competition across finance, software, B2B, and tech reviews.'],
    ['australia', 'Australia', 'AU', 'AUD', 'A$', 4.20, 12.50, 'Finance & Real Estate', 'Australian viewers consistently rank among the top Tier-1 RPM audiences, especially for wealth management, property, automotive, and home improvement content.'],
    ['canada', 'Canada', 'CA', 'CAD', 'C$', 3.80, 11.50, 'Investing & Tech', 'Canada delivers strong Tier-1 CPMs closely tracking the US market, with seasonal peaks in Q4 and high advertiser demand in fintech, education, and SaaS.'],
    ['united-kingdom', 'United Kingdom', 'GB', 'GBP', '£', 3.60, 11.00, 'Finance & Productivity', 'UK YouTube audiences generate premium AdSense RPMs across personal finance, business tutorials, career advice, and consumer electronics.'],
    ['norway', 'Norway', 'NO', 'NOK', 'kr', 3.80, 10.50, 'Tech & Outdoor Gear', 'With high purchasing power and strong digital ad budgets, Norwegian viewers deliver some of the highest non-English RPM rates in Europe.'],
    ['switzerland', 'Switzerland', 'CH', 'CHF', 'CHF', 4.00, 12.00, 'Banking & Wealth', 'Switzerland combines multilingual European reach with exceptionally high ad bids from financial institutions, insurance brands, and luxury advertisers.'],
    ['germany', 'Germany', 'DE', 'EUR', '€', 3.20, 9.50, 'Automotive & Tech', 'Germany is Europe’s largest YouTube ad market, rewarding creators in engineering, cars, finance, and software tutorials with reliable long-form RPMs.'],
    ['new-zealand', 'New Zealand', 'NZ', 'NZD', 'NZ$', 3.10, 9.00, 'Lifestyle & Finance', 'New Zealand offers Tier-1 advertiser demand with lower creator saturation in local finance, travel, and DIY niches.'],
    ['netherlands', 'Netherlands', 'NL', 'EUR', '€', 2.90, 8.80, 'E-commerce & Tech', 'Dutch audiences show high English proficiency and strong desktop watch time, supporting premium ad fill rates across business and technology channels.'],
    ['sweden', 'Sweden', 'SE', 'SEK', 'kr', 2.80, 8.50, 'Gaming & Tech', 'Sweden pairs high internet penetration with strong advertiser spend in SaaS, fintech, gaming hardware, and sustainable living.'],
    ['denmark', 'Denmark', 'DK', 'DKK', 'kr', 2.90, 8.60, 'Business & Design', 'Danish viewers consistently command strong European RPMs, particularly for creators covering software, productivity, and consumer tech.'],
    ['ireland', 'Ireland', 'IE', 'EUR', '€', 3.00, 9.20, 'Tech & Career', 'As a European hub for global tech companies, Ireland attracts competitive ad auctions in coding, digital marketing, and finance.'],
    ['singapore', 'Singapore', 'SG', 'SGD', 'S$', 2.60, 8.20, 'Finance & Crypto', 'Singapore stands out as Asia’s highest-RPM YouTube market, fueled by banking, trading, SaaS, and luxury travel advertisers.'],
    ['united-arab-emirates', 'United Arab Emirates', 'AE', 'AED', 'د.إ', 2.40, 7.80, 'Real Estate & Business', 'UAE audiences draw high-value regional and international ad bids in real estate, luxury lifestyle, finance, and entrepreneurship.'],
    ['france', 'France', 'FR', 'EUR', '€', 2.20, 6.80, 'Tech & Lifestyle', 'France delivers steady mid-to-high European RPMs, with strong Q4 retail spikes and consistent sponsorship demand alongside AdSense.'],
    ['japan', 'Japan', 'JP', 'JPY', '¥', 2.30, 6.50, 'Tech & Gadgets', 'Japan has a massive, high-income YouTube viewer base where creators in tech, gaming, finance, and productivity earn reliable RPMs.'],
    ['south-korea', 'South Korea', 'KR', 'KRW', '₩', 2.00, 5.80, 'Tech & Beauty', 'South Korea features high mobile watch time and active brand ecosystems across consumer electronics, skincare, and education.'],
    ['spain', 'Spain', 'ES', 'EUR', '€', 1.60, 4.80, 'Education & Travel', 'Spanish-language channels targeting Spain earn significantly higher RPMs than Latin American traffic, especially in finance and travel.'],
    ['italy', 'Italy', 'IT', 'EUR', '€', 1.70, 5.20, 'Food & Automotive', 'Italian viewers provide solid European RPMs for creators focused on automobiles, home improvement, cooking, and tech reviews.'],
    ['india', 'India', 'IN', 'INR', '₹', 0.35, 2.20, 'Finance, Tech & Education', 'India is the world’s largest YouTube audience by volume. While average RPMs are lower than Tier-1 markets, high view velocity plus finance and tech niches drive strong monthly income.'],
    ['brazil', 'Brazil', 'BR', 'BRL', 'R$', 0.65, 2.80, 'Finance & Gaming', 'Brazil offers huge Portuguese-speaking reach with rising ad spend in fintech, gaming, mobile apps, and creator-led education.'],
    ['mexico', 'Mexico', 'MX', 'MXN', '$', 0.70, 2.90, 'Tech & Entrepreneurship', 'Mexico is a leading Spanish-language growth market with improving mobile RPMs and strong advertiser interest in retail and finance.'],
    ['south-africa', 'South Africa', 'ZA', 'ZAR', 'R', 0.90, 3.40, 'Personal Finance & Tech', 'South Africa delivers higher RPMs than most regional markets, particularly for English-language channels covering investing, careers, and tech.'],
    ['philippines', 'Philippines', 'PH', 'PHP', '₱', 0.45, 2.10, 'Tech, Gaming & Vlogs', 'High English comprehension and strong watch times make the Philippines ideal for high-volume gaming, tutorials, and lifestyle channels.'],
    ['indonesia', 'Indonesia', 'ID', 'IDR', 'Rp', 0.35, 1.80, 'Tech & Entertainment', 'Indonesia generates massive view counts on mobile devices, with top earnings concentrated in smartphones, gaming, and personal finance.'],
    ['pakistan', 'Pakistan', 'PK', 'PKR', 'Rs', 0.25, 1.40, 'Tech & Freelancing', 'Pakistani creators earn highest RPMs when targeting freelancing, software tutorials, and diasporic English/Urdu audiences in Tier-1 countries.'],
    ['bangladesh', 'Bangladesh', 'BD', 'BDT', '৳', 0.25, 1.30, 'Education & Tech', 'Bangladesh combines rapidly growing YouTube adoption with strong demand for educational, tech, and skill-building content.'],
    ['nigeria', 'Nigeria', 'NG', 'NGN', '₦', 0.30, 1.60, 'Tech & Business', 'Nigeria is a fast-growing English-speaking creator hub where channels targeting global tech, finance, and diaspora viewers capture higher RPMs.'],
    ['malaysia', 'Malaysia', 'MY', 'MYR', 'RM', 0.85, 3.10, 'Finance & Tech Reviews', 'Malaysia balances strong Southeast Asian ad rates with multilingual reach across English, Malay, and Chinese-speaking viewers.'],
    ['saudi-arabia', 'Saudi Arabia', 'SA', 'SAR', '﷼', 1.40, 4.60, 'Gaming & Business', 'Saudi Arabia leads MENA engagement on YouTube, with rising advertiser competition across gaming, telecom, automotive, and finance.'],
];

$stmt = $pdo->prepare("
    INSERT INTO seo_pages (
        slug, page_type, country_name, country_code,
        currency_code, currency_symbol, avg_rpm_low, avg_rpm_high,
        top_niche, meta_title, meta_description, unique_intro
    ) VALUES (?, 'country', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ON DUPLICATE KEY UPDATE
        country_name = VALUES(country_name),
        country_code = VALUES(country_code),
        currency_code = VALUES(currency_code),
        currency_symbol = VALUES(currency_symbol),
        avg_rpm_low = VALUES(avg_rpm_low),
        avg_rpm_high = VALUES(avg_rpm_high),
        top_niche = VALUES(top_niche),
        meta_title = VALUES(meta_title),
        meta_description = VALUES(meta_description),
        unique_intro = VALUES(unique_intro)
");

$count = 0;
foreach ($countries as [$slug, $name, $code, $curCode, $curSym, $low, $high, $niche, $intro]) {
    $title = "YouTube RPM & Earnings in {$name} (2026) | dginfotech.ai";
    $desc  = "Estimated 2026 YouTube RPM in {$name}: \${$low}–\${$high} per 1,000 views. Compare top-paying niches like {$niche} and calculate monthly earnings.";
    $stmt->execute([$slug, $name, $code, $curCode, $curSym, $low, $high, $niche, $title, $desc, $intro]);
    $count++;
}

echo "OK: Seeded/updated {$count} country RPM pages in seo_pages.\n";
