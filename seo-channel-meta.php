<?php
// seo-channel-meta.php — Server-Side Dynamic SEO Meta, Open Graph & FAQPage JSON-LD for /channel/@handle

function dgFindCachedChannelByQuery(string $rawQuery): ?array
{
    $rawQuery = trim($rawQuery);
    if ($rawQuery === '') {
        return null;
    }

    $cacheDir = __DIR__ . '/cache';
    if (!is_dir($cacheDir)) {
        return null;
    }

    // 1. Direct cache key match (matches api.php yt_audit_v17_ convention)
    $normalized = strtolower($rawQuery);
    $directKey = 'yt_audit_v17_' . md5($normalized);
    $directFile = $cacheDir . '/' . $directKey . '.json';
    if (file_exists($directFile)) {
        $decoded = json_decode((string)@file_get_contents($directFile), true);
        if (is_array($decoded) && !empty($decoded['ok']) && !empty($decoded['channel'])) {
            return $decoded;
        }
    }

    // 2. Scan cached audits by handle or channel ID if query formatting differed
    $needle = strtolower(ltrim($rawQuery, '@'));
    $files = @glob($cacheDir . '/yt_audit_v17_*.json') ?: [];
    foreach ($files as $file) {
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (!is_array($decoded) || empty($decoded['ok']) || empty($decoded['channel'])) {
            continue;
        }
        $ch = $decoded['channel'];
        $h  = strtolower(ltrim((string)($ch['handle'] ?? ''), '@'));
        $id = strtolower((string)($ch['id'] ?? ''));
        if ($needle !== '' && ($h === $needle || $id === strtolower($rawQuery))) {
            return $decoded;
        }
    }

    return null;
}

function dgFmtCompactSeo(int $num): string
{
    if ($num >= 1000000000) {
        return rtrim(rtrim(number_format($num / 1000000000, 2, '.', ''), '0'), '.') . 'B';
    }
    if ($num >= 1000000) {
        return rtrim(rtrim(number_format($num / 1000000, 2, '.', ''), '0'), '.') . 'M';
    }
    if ($num >= 1000) {
        return rtrim(rtrim(number_format($num / 1000, 2, '.', ''), '0'), '.') . 'K';
    }
    return number_format($num);
}

function dgRenderDynamicChannelHeadTags(): bool
{
    $reqPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
    $routeSlug = '';

    if (preg_match('~^/channel/([^/]+)/?$~i', $reqPath, $m)) {
        $routeSlug = rawurldecode($m[1]);
    } elseif (!empty($_GET['q'])) {
        $routeSlug = trim((string)$_GET['q']);
    }

    if ($routeSlug === '') {
        return false;
    }

    $cached = dgFindCachedChannelByQuery($routeSlug);
    $cleanSlug = preg_replace('/[^a-zA-Z0-9@._-]/', '', $routeSlug);
    if ($cleanSlug !== '' && strpos($cleanSlug, 'UC') !== 0 && $cleanSlug[0] !== '@') {
        $cleanSlug = '@' . ltrim($cleanSlug, '@');
    }

    if (!$cached) {
        $label = htmlspecialchars($cleanSlug !== '' ? $cleanSlug : $routeSlug, ENT_QUOTES, 'UTF-8');
        $canonical = 'https://dginfotech.ai/channel/' . str_replace('%40', '@', rawurlencode($cleanSlug));
        echo "<title>{$label} YouTube Channel Stats, Revenue &amp; SEO Audit — dginfotech.ai</title>\n";
        echo '<meta name="description" content="Live YouTube channel analytics, subscriber count, estimated monthly ad earnings, viral outlier videos, and 1–5 year growth forecast for ' . $label . ' on dginfotech.ai.">' . "\n";
        echo '<link rel="canonical" href="' . htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8') . '">' . "\n";
        return true;
    }

    $ch = $cached['channel'];
    $m  = $cached['metrics'] ?? $ch;

    $name       = (string)($ch['title'] ?? $cleanSlug);
    $handle     = (string)($ch['handle'] ?? $cleanSlug);
    $subs       = (int)($ch['subscribers'] ?? 0);
    $views      = (int)($ch['totalViews'] ?? 0);
    $videos     = (int)($ch['videoCount'] ?? 0);
    $monthlyV   = (int)($ch['monthlyViews'] ?? $m['monthlyViews'] ?? 0);
    $grade      = (string)($ch['grade'] ?? 'B');
    $gradeLabel = (string)($ch['gradeLabel'] ?? 'Verified Channel');
    $seoScore   = (int)($ch['seoScore'] ?? 0);
    $country    = (string)($ch['country'] ?? 'GLOBAL');
    $niche      = (string)($ch['niche'] ?? 'Creator & Entertainment');
    $avatar     = (string)($ch['avatar'] ?? 'https://dginfotech.ai/assets/og-banner.png');
    $isMon      = !empty($ch['monetized']) && $subs >= 1000;
    $monthlyRev = $isMon ? (int)round((float)($m['monthlyRevenue'] ?? $ch['monthlyRevenue'] ?? 0)) : 0;
    $rpm        = (float)($m['rpm'] ?? $ch['rpm'] ?? 0);

    $canonicalSlug = str_replace('%40', '@', rawurlencode($handle !== '' ? $handle : $cleanSlug));
    $canonicalUrl  = 'https://dginfotech.ai/channel/' . $canonicalSlug;

    $subsFmt  = dgFmtCompactSeo($subs);
    $viewsFmt = dgFmtCompactSeo($views);
    $revText  = $isMon
        ? ('$' . number_format($monthlyRev) . '/mo est. ad income ($' . number_format($rpm, 2) . ' RPM)')
        : 'Not yet YPP monetized (<1K subscribers)';

    $metaTitle = "{$name} ({$handle}) YouTube Stats, Earnings & SEO Audit — dginfotech.ai";
    $metaDesc  = "{$name} ({$handle}) has {$subsFmt} subscribers, {$viewsFmt} total views across {$videos} videos, Grade {$grade} ({$gradeLabel}), {$seoScore}/100 SEO score, and {$revText}.";

    $tEsc = htmlspecialchars($metaTitle, ENT_QUOTES, 'UTF-8');
    $dEsc = htmlspecialchars($metaDesc, ENT_QUOTES, 'UTF-8');
    $uEsc = htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8');
    $iEsc = htmlspecialchars($avatar, ENT_QUOTES, 'UTF-8');

    echo "<title>{$tEsc}</title>\n";
    echo "<meta name=\"description\" content=\"{$dEsc}\">\n";
    echo "<link rel=\"canonical\" href=\"{$uEsc}\">\n";
    echo "<meta property=\"og:type\" content=\"website\">\n";
    echo "<meta property=\"og:site_name\" content=\"dginfotech.ai\">\n";
    echo "<meta property=\"og:title\" content=\"{$tEsc}\">\n";
    echo "<meta property=\"og:description\" content=\"{$dEsc}\">\n";
    echo "<meta property=\"og:url\" content=\"{$uEsc}\">\n";
    echo "<meta property=\"og:image\" content=\"{$iEsc}\">\n";
    echo "<meta name=\"twitter:card\" content=\"summary_large_image\">\n";
    echo "<meta name=\"twitter:title\" content=\"{$tEsc}\">\n";
    echo "<meta name=\"twitter:description\" content=\"{$dEsc}\">\n";
    echo "<meta name=\"twitter:image\" content=\"{$iEsc}\">\n";

    // Server-rendered FAQPage JSON-LD so crawlers index Q&A structured data immediately
    $faqEntities = [
        [
            '@type' => 'Question',
            'name' => "How many subscribers does {$name} have?",
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "{$name} ({$handle}) has " . number_format($subs) . " subscribers ({$subsFmt}) in the {$niche} niche ({$country}).",
            ],
        ],
        [
            '@type' => 'Question',
            'name' => "How many total views does {$name} have?",
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "{$name} has accumulated " . number_format($views) . " total views ({$viewsFmt}) across " . number_format($videos) . " uploaded videos.",
            ],
        ],
        [
            '@type' => 'Question',
            'name' => "How much money does {$name} make on YouTube?",
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $isMon
                    ? "{$name} generates an estimated $" . number_format($monthlyRev) . " USD per month based on ~" . dgFmtCompactSeo($monthlyV) . " monthly views at an estimated blended RPM of $" . number_format($rpm, 2) . "."
                    : "{$name} currently has " . number_format($subs) . " subscribers, which is below the 1,000-subscriber YouTube Partner Program threshold, so estimated ad revenue is $0/month.",
            ],
        ],
        [
            '@type' => 'Question',
            'name' => "What is {$name}'s YouTube SEO score and channel grade?",
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "{$name} holds a Grade {$grade} ({$gradeLabel}) rating with an average video SEO optimization score of {$seoScore}/100.",
            ],
        ],
    ];

    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => $faqEntities,
    ];

    echo '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "</script>\n";
    return true;
}
