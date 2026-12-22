<?php
// header.php — Grouped Platform Header, Crisp Multilingual Webfonts, Unified Dropdowns, Active Display/API/Error Telemetry, Zero-Flash Theme Hydrator & Activity Logger
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/activity-logger.php';

$user = currentUser();
$isAdmin = isAdminUser($user);

$requestPath = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/';
$cleanSlug = rtrim($requestPath, '/');
if ($cleanSlug === '' or $cleanSlug === '/index.php') {
    $cleanSlug = '/';
} else {
    $cleanSlug = preg_replace('/\.php$/i', '', $cleanSlug);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    if ($cleanSlug !== '/admin' and $cleanSlug !== '/logout') {
        $qParam = trim((string)($_GET['q'] ?? $_GET['u'] ?? $_GET['domain'] ?? $_GET['slug'] ?? ''));
        $detail = $qParam !== '' ? ('Queried: ' . $qParam) : 'Viewed page';
        logUserActivity('page_view', $cleanSlug, $detail, $user);
    }
}

$detectedCountry = strtoupper(trim((string)(
    $_SERVER['HTTP_CF_IPCOUNTRY']
    ?? $_SERVER['GEOIP_COUNTRY_CODE']
    ?? $_SERVER['HTTP_X_COUNTRY_CODE']
    ?? ''
)));

$seoCatalog = [
    '/' => [
        'title' => 'dginfotech.ai — Free YouTube Channel Audit, Revenue & Outlier Intelligence',
        'description' => 'Audit any YouTube channel with live YouTube Data API v3 metrics, 1–5 year subscriber projections, viral outlier detection, SEO scores, and RPM earnings.',
        'robots' => 'index, follow',
    ],
    '/geo-audit' => [
        'title' => 'AI Search Visibility (GEO) Audit & Fix Engine | dginfotech.ai',
        'description' => 'Audit any website for ChatGPT, Gemini, Perplexity & Google AI Overview readiness. Get a GEO score, copy-paste JSON-LD schema, AI rewrites, and a client pitch.',
        'robots' => 'index, follow',
    ],
    '/pricing' => [
        'title' => 'Pricing & AI Credit Plans | dginfotech.ai',
        'description' => 'Simple hybrid subscription and metered AI credit plans for agencies and brands across the USA, UK, UAE, and Saudi Arabia.',
        'robots' => 'index, follow',
    ],
    '/instagram' => [
        'title' => 'Instagram Profile Audit, Engagement Rate & Reels Analyzer | dginfotech.ai',
        'description' => 'Audit public Instagram Creator and Business profiles for engagement rate, median likes, 2x+ viral outlier Reels, sponsorship deal estimates, and AI hooks.',
        'robots' => 'index, follow',
    ],
    '/methodology' => [
        'title' => 'Analytics Methodology, RPM Formulas & Data Sources | dginfotech.ai',
        'description' => 'Transparent documentation of dginfotech.ai YouTube Data API v3 metrics, median outlier math, blended RPM models, and 100-point SEO scoring.',
        'robots' => 'index, follow',
    ],
    '/revenue-estimator' => [
        'title' => 'YouTube Revenue & RPM Calculator (India & Global) | dginfotech.ai',
        'description' => 'Estimate monthly and annual YouTube AdSense earnings by niche, country RPM, and views per video with our free interactive calculator.',
        'robots' => 'index, follow',
    ],
    '/outliers-seo' => [
        'title' => 'YouTube Outlier Video Finder & Title/Tag SEO Analyzer | dginfotech.ai',
        'description' => 'Discover 3x–10x viral outlier videos on any YouTube channel and score titles, tags, and descriptions for higher click-through rates.',
        'robots' => 'index, follow',
    ],
    '/growth-forecaster' => [
        'title' => 'YouTube Subscriber & View Growth Forecaster (1–5 Years) | dginfotech.ai',
        'description' => 'Model 1-year, 3-year, and 5-year YouTube channel subscriber and view milestones based on live upload velocity and engagement.',
        'robots' => 'index, follow',
    ],
    '/top-websites' => [
        'title' => 'Live Domain Status, SSL & Website Authority Checker | dginfotech.ai',
        'description' => 'Run instant HTTP response, DNS, SSL certificate, and server header checks on any domain alongside top digital benchmarks.',
        'robots' => 'index, follow',
    ],
    '/niche-benchmarks' => [
        'title' => 'Highest Paying YouTube Niches, CPM & Engagement Benchmarks | dginfotech.ai',
        'description' => 'Compare average CPM, ad RPM, engagement rates, and monetization benchmarks across top YouTube creator categories.',
        'robots' => 'index, follow',
    ],
    '/top-channels' => [
        'title' => 'YouTube Top Charts, Countries & Categories Leaderboard | dginfotech.ai',
        'description' => 'Explore most subscribed YouTube channels globally, by country, and across 12 creator categories with live subscriber and view counts.',
        'robots' => 'index, follow',
    ],
    '/compare' => [
        'title' => 'Compare YouTube Channels Side-by-Side — Subscribers, RPM & Outliers | dginfotech.ai',
        'description' => 'Compare any two YouTube channels head-to-head in real time across subscribers, monthly views, engagement rate, SEO score, and estimated ad revenue.',
        'robots' => 'index, follow',
    ],
    '/directory' => [
        'title' => 'Audited YouTube Channels Directory — Live Stats, SEO & RPM Database | dginfotech.ai',
        'description' => 'Browse live-audited YouTube channels with subscriber counts, monthly views, SEO scores, and estimated ad revenue on dginfotech.ai.',
        'robots' => 'index, follow',
    ],
];

$isPrivatePage = in_array($cleanSlug, ['/login', '/signup', '/dashboard', '/admin', '/logout'], true);
$meta = $seoCatalog[$cleanSlug] ?? [
    'title' => $pageTitle ?? 'dginfotech.ai — YouTube & Digital Intelligence Platform',
    'description' => $pageDescription ?? 'Real-time YouTube channel intelligence, outlier detection, and domain diagnostics.',
    'robots' => $isPrivatePage ? 'noindex, nofollow' : 'index, follow',
];

$canonicalUrl = 'https://dginfotech.ai' . ($cleanSlug === '/' ? '/' : $cleanSlug);

if (str_starts_with($cleanSlug, '/top-channels') || str_starts_with($cleanSlug, '/compare') || str_starts_with($cleanSlug, '/directory') || str_starts_with($cleanSlug, '/instagram') || str_starts_with($cleanSlug, '/geo-audit') || str_starts_with($cleanSlug, '/pricing')) {
    $canonicalUrl = 'https://dginfotech.ai' . $cleanSlug;
    if (!empty($pageTitle)) {
        $meta['title'] = $pageTitle;
    }
    if (!empty($pageDescription)) {
        $meta['description'] = $pageDescription;
    }
    $meta['robots'] = 'index, follow';
}

$youtubeTools = [
    '/' => ['label' => 'Channel Audit', 'desc' => 'Live channel stats & grades'],
    '/revenue-estimator' => ['label' => 'Revenue Estimator', 'desc' => 'AdSense & RPM calculator'],
    '/outliers-seo' => ['label' => 'Outliers & SEO', 'desc' => '2x–10x viral videos & scores'],
    '/growth-forecaster' => ['label' => 'Growth Forecaster', 'desc' => '1–5 year subscriber models'],
    '/top-channels' => ['label' => 'Top Channels', 'desc' => 'Global & niche leaderboards'],
    '/compare' => ['label' => 'Compare Channels', 'desc' => 'Side-by-side head-to-head'],
    '/niche-benchmarks' => ['label' => 'Niche RPMs', 'desc' => 'CPM & engagement benchmarks'],
    '/directory' => ['label' => 'Channel Directory', 'desc' => 'Audited channel database'],
];

$isYoutubePage = ($cleanSlug === '/') || str_starts_with($cleanSlug, '/revenue-estimator') || str_starts_with($cleanSlug, '/outliers-seo') || str_starts_with($cleanSlug, '/growth-forecaster') || str_starts_with($cleanSlug, '/top-channels') || str_starts_with($cleanSlug, '/compare') || str_starts_with($cleanSlug, '/niche-benchmarks') || str_starts_with($cleanSlug, '/directory');
$isInstagramPage = str_starts_with($cleanSlug, '/instagram');
$isWebsitesPage = str_starts_with($cleanSlug, '/top-websites');
$isGeoPage = str_starts_with($cleanSlug, '/geo-audit');
$isPricingPage = str_starts_with($cleanSlug, '/pricing');

$languages = [
    'en' => ['short' => 'English',    'native' => 'English',    'sub' => 'Default'],
    'hi' => ['short' => 'हिन्दी',      'native' => 'हिन्दी',      'sub' => 'Hindi'],
    'mr' => ['short' => 'मराठी',       'native' => 'मराठी',       'sub' => 'Marathi'],
    'es' => ['short' => 'Español',    'native' => 'Español',    'sub' => 'Spanish'],
    'pt' => ['short' => 'Português',  'native' => 'Português',  'sub' => 'Portuguese'],
    'fr' => ['short' => 'Français',   'native' => 'Français',   'sub' => 'French'],
    'de' => ['short' => 'Deutsch',    'native' => 'Deutsch',    'sub' => 'German'],
    'ja' => ['short' => '日本語',      'native' => '日本語',      'sub' => 'Japanese'],
    'tr' => ['short' => 'Türkçe',     'native' => 'Türkçe',     'sub' => 'Turkish'],
    'ar' => ['short' => 'العربية',    'native' => 'العربية',    'sub' => 'Arabic'],
];

$svgFaviconDataUri = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%234f46e5'/%3E%3Cstop offset='100%25' stop-color='%237c3aed'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Cpath d='M12 46 L22 37 L30 42 L48 25' stroke='%23ffffff' stroke-opacity='0.32' stroke-width='4' stroke-linecap='round' stroke-linejoin='round' fill='none'/%3E%3Ctext x='31' y='40' text-anchor='middle' font-family='-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Arial,sans-serif' font-weight='900' font-size='25' letter-spacing='-1' fill='%23ffffff'%3EDG%3C/text%3E%3Ccircle cx='51' cy='15' r='4.2' fill='%2334d399'/%3E%3C/svg%3E";
?>
<!DOCTYPE html>
<html lang="en" class="light light-theme" data-theme="light">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="<?= htmlspecialchars($meta['robots'], ENT_QUOTES, 'UTF-8') ?>">

  <!-- Crisp Multilingual Webfonts (Latin + Devanagari) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <!-- Immediate Pre-Paint Theme Sync (Prevents Dark Flash in Light Mode) -->
  <script>
    (function () {
      try {
        var keys = ['dg_theme', 'theme', 'color-theme'];
        var saved = null;
        for (var i = 0; i < keys.length; i++) {
          var v = localStorage.getItem(keys[i]);
          if (v === 'light' || v === 'dark') { saved = v; break; }
        }
        var html = document.documentElement;
        if (saved === 'dark') {
          html.classList.remove('light', 'light-theme');
          html.classList.add('dark');
          html.setAttribute('data-theme', 'dark');
          html.style.backgroundColor = '#090d16';
          html.style.colorScheme = 'dark';
        } else {
          html.classList.remove('dark');
          html.classList.add('light', 'light-theme');
          html.setAttribute('data-theme', 'light');
          html.style.backgroundColor = '#f8fafc';
          html.style.colorScheme = 'light';
        }
      } catch (e) {}
    })();
  </script>
  <style id="dg-prepaint-light-base">
    /* 1. Fix tight heading line-height across /instagram, /outliers-seo, etc. */
    main h1, main h2 {
      line-height: 1.28 !important;
    }

    /* 2. Fix 16px horizontal overflow without breaking position:sticky in Safari */
    html, body, main {
      max-width: 100% !important;
      overflow-x: clip !important;
    }

    html, body {
      font-family: 'Plus Jakarta Sans', 'Noto Sans Devanagari', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      text-rendering: optimizeLegibility;
      font-feature-settings: "kern" 1, "liga" 1;
    }
    h1, h2, h3, #hero-heading {
      font-family: 'Plus Jakarta Sans', 'Noto Sans Devanagari', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
      letter-spacing: -0.015em;
    }
    #hero-heading {
      line-height: 1.28 !important;
      font-weight: 800;
    }
    html.translated-ltr h1, html.translated-ltr h2, html.translated-ltr #hero-heading,
    html[lang="hi"] h1, html[lang="hi"] h2, html[lang="hi"] #hero-heading,
    html[lang="mr"] h1, html[lang="mr"] h2, html[lang="mr"] #hero-heading {
      letter-spacing: 0 !important;
      font-weight: 700 !important;
      line-height: 1.38 !important;
    }
    html.translated-ltr body,
    html[lang="hi"] body,
    html[lang="mr"] body {
      letter-spacing: 0 !important;
    }

    html.light, html.light body, html.light-theme, html.light-theme body, html[data-theme="light"], html[data-theme="light"] body {
      background-color: #f8fafc !important;
      color: #0f172a !important;
    }
    html.light [class*="bg-slate-950"], html.light [class*="bg-slate-900"],
    html.light-theme [class*="bg-slate-950"], html.light-theme [class*="bg-slate-900"],
    html[data-theme="light"] [class*="bg-slate-950"], html[data-theme="light"] [class*="bg-slate-900"] {
      background-color: #ffffff !important;
      border-color: #e2e8f0 !important;
      color: #0f172a !important;
    }
    .dg-unified-dropdown {
      background-color: #0f172a !important;
      border: 1px solid #1e293b !important;
      border-radius: 16px !important;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5) !important;
    }
    .dg-unified-dropdown .dg-dd-item {
      display: block;
      width: 100%;
      text-align: left;
      padding: 10px 12px;
      border-radius: 12px;
      border: 1px solid transparent;
      background-color: transparent !important;
      transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .dg-unified-dropdown .dg-dd-item:hover {
      background-color: #1e293b !important;
    }
    .dg-unified-dropdown .dg-dd-title {
      font-size: 12px;
      font-weight: 700;
      color: #f1f5f9 !important;
      line-height: 1.3;
    }
    .dg-unified-dropdown .dg-dd-sub {
      font-size: 11px;
      color: #94a3b8 !important;
      margin-top: 2px;
      line-height: 1.25;
    }
    html.light .dg-unified-dropdown,
    html.light-theme .dg-unified-dropdown,
    html[data-theme="light"] .dg-unified-dropdown {
      background-color: #ffffff !important;
      border: 1px solid #e2e8f0 !important;
      box-shadow: 0 20px 35px -10px rgba(15, 23, 42, 0.14) !important;
    }
    html.light .dg-unified-dropdown .dg-dd-title,
    html.light-theme .dg-unified-dropdown .dg-dd-title,
    html[data-theme="light"] .dg-unified-dropdown .dg-dd-title {
      color: #0f172a !important;
    }
    html.light .dg-unified-dropdown .dg-dd-sub,
    html.light-theme .dg-unified-dropdown .dg-dd-sub,
    html[data-theme="light"] .dg-unified-dropdown .dg-dd-sub {
      color: #64748b !important;
    }
    html.light .dg-unified-dropdown.dg-yt-dropdown-menu .dg-dd-item:hover,
    html.light-theme .dg-unified-dropdown.dg-yt-dropdown-menu .dg-dd-item:hover,
    html[data-theme="light"] .dg-unified-dropdown.dg-yt-dropdown-menu .dg-dd-item:hover {
      background-color: #fef2f2 !important;
    }
    html.light .dg-unified-dropdown.dg-lang-menu .dg-dd-item:hover,
    html.light-theme .dg-unified-dropdown.dg-lang-menu .dg-dd-item:hover,
    html[data-theme="light"] .dg-unified-dropdown.dg-lang-menu .dg-dd-item:hover {
      background-color: #eef2ff !important;
    }
    .dg-dd-item.is-active-yt {
      background-color: rgba(239, 68, 68, 0.12) !important;
      border-color: rgba(239, 68, 68, 0.3) !important;
    }
    .dg-dd-item.is-active-yt .dg-dd-title {
      color: #dc2626 !important;
    }
    .dg-dd-item.is-active-lang {
      background-color: rgba(79, 70, 229, 0.1) !important;
      border-color: rgba(79, 70, 229, 0.28) !important;
    }
    .dg-dd-item.is-active-lang .dg-dd-title {
      color: #4f46e5 !important;
    }
  </style>

  <!-- Google AdSense Verification & Auto Ads Script -->
  <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-6513564655456426"
       crossorigin="anonymous"></script>

  <?php
  $hasChannelHead = false;
  if (file_exists(__DIR__ . '/seo-channel-meta.php')) {
      require_once __DIR__ . '/seo-channel-meta.php';
      if (function_exists('dgRenderDynamicChannelHeadTags')) {
          $hasChannelHead = dgRenderDynamicChannelHeadTags();
      }
  }
  if (!$hasChannelHead):
  ?>
    <title><?= htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($meta['description'], ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="dginfotech.ai">
    <meta property="og:title" content="<?= htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($meta['description'], ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
  <?php endif; ?>

  <?php $staticFavVer = @filemtime(__DIR__ . '/favicon.png') ?: '10'; ?>
  <link rel="icon" href="/favicon.ico?v=<?= $staticFavVer ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png?v=<?= $staticFavVer ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="/favicon.png?v=<?= $staticFavVer ?>">
  <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=<?= $staticFavVer ?>">
  <link rel="icon" type="image/svg+xml" href="<?= $svgFaviconDataUri ?>">
  <meta name="theme-color" id="meta-theme-color" content="#090d16">

  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@graph": [
      {
        "@type": "WebSite",
        "name": "dginfotech.ai",
        "url": "https://dginfotech.ai/",
        "potentialAction": {
          "@type": "SearchAction",
          "target": "https://dginfotech.ai/?q={search_term_string}",
          "query-input": "required name=search_term_string"
        }
      },
      {
        "@type": "SoftwareApplication",
        "name": "dginfotech.ai Creator & Web Intelligence Suite",
        "applicationCategory": "BusinessApplication",
        "operatingSystem": "Web",
        "url": "<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>",
        "offers": {
          "@type": "Offer",
          "price": "0",
          "priceCurrency": "USD"
        }
      }
    ]
  }
  </script>

  <?php if (file_exists(__DIR__ . '/assets/app.css')): ?>
    <link rel="stylesheet" href="/assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
  <?php else: ?>
    <script src="https://cdn.tailwindcss.com"></script>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    html.light, html.light-theme, html[data-theme="light"] {
      background-color: #f8fafc !important;
      color: #0f172a !important;
    }
    html.light body, html.light-theme body, html[data-theme="light"] body {
      background-color: #f8fafc !important;
      color: #0f172a !important;
    }
    html.light header, html.light-theme header, html[data-theme="light"] header {
      background-color: rgba(255, 255, 255, 0.96) !important;
      border-color: #e2e8f0 !important;
    }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    #google_translate_element {
      position: fixed; left: -9999px; top: -9999px; width: 1px; height: 1px; overflow: hidden; opacity: 0; pointer-events: none;
    }
    .goog-te-banner-frame.skiptranslate, iframe.skiptranslate, #goog-gt-tt, .goog-te-balloon-frame, .VIpgJd-ZVi9od-ORHb-OEVmcd, .VIpgJd-ZVi9od-aZ2wEe-wOHMyf {
      display: none !important;
    }
    body { top: 0px !important; }
  </style>

<!-- Unified Global Typography (Inter) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style id="dg-unified-fonts">
  :root {
    --dg-font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  }
  html, body, button, input, select, textarea, h1, h2, h3, h4, h5, h6, p, a, span, li, td, th, label {
    font-family: var(--dg-font-sans) !important;
    -webkit-font-smoothing: antialiased;
    -moz-osx-font-smoothing: grayscale;
  }
  /* Keep code/schema blocks monospace */
  pre, code, .font-mono {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
  }
</style>


<style id="dg-modern-motion">
  /* Smooth Fade-Up Entrance */
  @keyframes dgFadeUp {
    from { opacity: 0; transform: translateY(14px); }
    to { opacity: 1; transform: translateY(0); }
  }
  .dg-fade-up {
    animation: dgFadeUp 0.55s cubic-bezier(0.22, 1, 0.36, 1) both;
  }
  .dg-delay-1 { animation-delay: 0.08s; }
  .dg-delay-2 { animation-delay: 0.16s; }

  /* Rich Cards with Subtle Lift & Border Glow */
  .dg-rich-card {
    position: relative;
    transition: transform 0.28s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.28s ease,
                border-color 0.28s ease !important;
    will-change: transform;
  }
  .dg-rich-card:hover {
    transform: translateY(-4px) !important;
    border-color: rgba(99, 102, 241, 0.45) !important;
    box-shadow: 0 18px 36px -12px rgba(79, 70, 229, 0.18),
                0 6px 14px -4px rgba(15, 23, 42, 0.06) !important;
  }
  html.dark .dg-rich-card:hover {
    box-shadow: 0 20px 40px -14px rgba(99, 102, 241, 0.30) !important;
  }

  /* Glowing Primary Button with Shimmer Sweep */
  .dg-glow-btn {
    position: relative;
    overflow: hidden;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.25s ease !important;
    box-shadow: 0 10px 26px -6px rgba(79, 70, 229, 0.45) !important;
  }
  .dg-glow-btn::before {
    content: "";
    position: absolute;
    top: 0; left: -120%;
    width: 60%; height: 100%;
    background: linear-gradient(120deg, transparent, rgba(255,255,255,0.32), transparent);
    transform: skewX(-20deg);
    transition: left 0.65s ease;
    pointer-events: none;
  }
  .dg-glow-btn:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 16px 34px -6px rgba(79, 70, 229, 0.60),
                0 0 18px rgba(129, 140, 248, 0.35) !important;
  }
  .dg-glow-btn:hover::before {
    left: 140%;
  }

  /* Soft Glow Secondary Button */
  .dg-outline-btn {
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease !important;
  }
  .dg-outline-btn:hover {
    transform: translateY(-1px) !important;
    border-color: rgba(99, 102, 241, 0.5) !important;
    box-shadow: 0 8px 20px -8px rgba(79, 70, 229, 0.22) !important;
  }

  /* Live Status Pulse Dot */
  @keyframes dgPulse {
    0%, 100% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.35); opacity: 0.55; }
  }
  .dg-pulse-dot {
    animation: dgPulse 2s ease-in-out infinite;
  }
  /* Light mode hero surface polish */
  html.light .dg-hero-surface,
  html.light-theme .dg-hero-surface,
  html[data-theme="light"] .dg-hero-surface {
    background: linear-gradient(135deg, #ffffff 0%, #f8fafc 55%, #eef2ff 100%) !important;
    border-color: #e2e8f0 !important;
    box-shadow: 0 24px 60px -20px rgba(79, 70, 229, 0.14), 0 4px 16px -4px rgba(15, 23, 42, 0.04) !important;
  }
  html.light .dg-hero-title,
  html.light-theme .dg-hero-title,
  html[data-theme="light"] .dg-hero-title {
    color: #0f172a !important;
  }
  html.light .dg-hero-copy,
  html.light-theme .dg-hero-copy,
  html[data-theme="light"] .dg-hero-copy {
    color: #475569 !important;
  }
  html.light .dg-hero-copy strong,
  html.light-theme .dg-hero-copy strong,
  html[data-theme="light"] .dg-hero-copy strong {
    color: #0f172a !important;
  }
</style>


<style id="dg-global-saas-theme">
  /* Global Canvas Depth (Light default + Dark mode) */
  html.light body, html.light-theme body, html[data-theme="light"] body {
    background-color: #f1f5f9 !important;
    background-image:
      radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.08) 0px, transparent 45%),
      radial-gradient(at 100% 0%, rgba(16, 185, 129, 0.07) 0px, transparent 40%) !important;
    color: #0f172a !important;
  }
  html.dark body {
    background-color: #060911 !important;
    background-image:
      radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.14) 0px, transparent 45%),
      radial-gradient(at 100% 0%, rgba(16, 185, 129, 0.08) 0px, transparent 40%) !important;
  }

  /* Crisp Outlined Cards Across ALL Pages */
  html.light main .rounded-3xl,
  html.light main .rounded-2xl {
    border-color: #cbd5e1 !important;
    box-shadow: 0 8px 24px -10px rgba(15, 23, 42, 0.09), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
  }
  html.dark main .rounded-3xl,
  html.dark main .rounded-2xl {
    border-color: rgba(148, 163, 184, 0.16) !important;
  }

  /* Smooth Hover Lift on Feature / Metric Cards Across ALL Pages */
  main .dg-rich-card,
  main .dg-crisp-card,
  main a.rounded-2xl,
  main button.rounded-2xl {
    transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.22s ease,
                border-color 0.22s ease !important;
  }
  main .dg-rich-card:hover,
  main .dg-crisp-card:hover {
    transform: translateY(-3px) !important;
    border-color: #6366f1 !important;
    box-shadow: 0 18px 34px -12px rgba(79, 70, 229, 0.20) !important;
  }

  /* Dual-Tone Gradient Accent Text */
  .dg-grad-text {
    background: linear-gradient(110deg, #4f46e5 0%, #7c3aed 50%, #059669 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
  }
  html.dark .dg-grad-text {
    background: linear-gradient(110deg, #818cf8 0%, #c084fc 50%, #34d399 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  /* Glowing Primary Buttons Across ALL Pages */
  main button[type="submit"],
  main a.bg-indigo-600 {
    box-shadow: 0 8px 20px -6px rgba(79, 70, 229, 0.45) !important;
    transition: transform 0.18s ease, box-shadow 0.22s ease, filter 0.18s ease !important;
  }
  main button[type="submit"]:hover,
  main a.bg-indigo-600:hover {
    transform: translateY(-1px) !important;
    box-shadow: 0 12px 26px -6px rgba(79, 70, 229, 0.60) !important;
    filter: brightness(1.04);
  }

  /* Clean Mode Tabs (Only ONE active at a time) */
  .dg-mode-tab {
    padding: 6px 13px;
    border-radius: 10px;
    font-size: 12px;
    font-weight: 600;
    color: #475569;
    background: transparent;
    border: 1px solid transparent;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.16s ease;
    white-space: nowrap;
  }
  html.dark .dg-mode-tab { color: #94a3b8; }
  .dg-mode-tab:hover { background: rgba(99, 102, 241, 0.08); color: #0f172a; }
  html.dark .dg-mode-tab:hover { background: rgba(148, 163, 184, 0.10); color: #ffffff; }
  .dg-mode-tab.is-active-geo {
    background: #4f46e5 !important; color: #ffffff !important;
    box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.45) !important;
  }
  .dg-mode-tab.is-active-yt {
    background: #dc2626 !important; color: #ffffff !important;
    box-shadow: 0 4px 12px -2px rgba(220, 38, 38, 0.45) !important;
  }
  .dg-mode-tab.is-active-ig {
    background: linear-gradient(90deg, #db2777, #f59e0b) !important; color: #ffffff !important;
    box-shadow: 0 4px 12px -2px rgba(219, 39, 119, 0.45) !important;
  }
</style>

  <?php if (file_exists(__DIR__ . '/assets/dg-theme.css')): ?>
    <link rel="stylesheet" href="/assets/dg-theme.css?v=<?= filemtime(__DIR__ . '/assets/dg-theme.css') ?>">
  <?php endif; ?>
</head>
<body class="bg-[#090d16] text-slate-100 min-h-screen flex flex-col antialiased overflow-x-clip selection:bg-indigo-500/30 selection:text-indigo-200">

  <div id="google_translate_element" aria-hidden="true"></div>

  <header class="sticky top-0 z-50 w-full border-b border-slate-800/80 bg-[#090d16]/95 backdrop-blur-md">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-14 sm:h-16 flex items-center justify-between gap-3">
      <a href="/" class="notranslate flex items-center gap-2.5 sm:gap-3 shrink-0 group" aria-label="dginfotech.ai Home">
        <span class="dg-brand-badge relative w-8 h-8 sm:w-9 sm:h-9 shrink-0 rounded-xl bg-gradient-to-br from-indigo-500 via-indigo-600 to-purple-600 flex items-center justify-center shadow-lg shadow-indigo-500/25 ring-1 ring-white/15 group-hover:scale-105 transition-all duration-200">
          <svg class="w-8 h-8 sm:w-9 sm:h-9" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 46 L22 37 L30 42 L48 25" stroke="#ffffff" stroke-opacity="0.32" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
            <text x="31" y="40" text-anchor="middle" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif" font-weight="900" font-size="25" letter-spacing="-1" fill="#ffffff">DG</text>
            <circle cx="51" cy="15" r="4.2" fill="#34d399"/>
          </svg>
        </span>

        <span class="flex flex-col leading-none whitespace-nowrap">
          <span class="dg-brand-name text-[15px] sm:text-xl font-extrabold tracking-tight text-white flex items-center">
            <span>dginfotech</span><span class="dg-brand-ai bg-gradient-to-r from-indigo-400 via-purple-400 to-emerald-400 bg-clip-text text-transparent">.ai</span>
          </span>
          <span class="dg-brand-sub hidden sm:block text-[10px] font-semibold tracking-widest uppercase text-slate-400 mt-0.5 group-hover:text-indigo-300 transition">
            Creator &amp; Web Intelligence
          </span>
        </span>
      </a>

      <div class="flex items-center gap-1.5 sm:gap-2.5 shrink-0">
        <button type="button" data-theme-toggle aria-label="Switch between Dark and Light mode" title="Switch Dark / Light Mode" class="hidden sm:flex px-3.5 py-1.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:border-slate-700 transition items-center gap-1.5 text-xs font-semibold shadow-sm">
          <svg data-theme-sun class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="4"></circle>
            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"></path>
          </svg>
          <svg data-theme-moon class="w-4 h-4 text-indigo-600 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
          </svg>
          <span data-theme-label>Light</span>
        </button>

        <?php if ($user): ?>
          <?php if ($isAdmin && empty($_SESSION['dg_preview_client'])): ?>
            <a href="/admin" class="px-3.5 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs sm:text-sm font-bold whitespace-nowrap shadow-sm transition">Admin</a>
          <?php else: ?>
            <a href="/dashboard" class="px-3 py-1.5 sm:px-3.5 sm:py-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-300 text-xs sm:text-sm font-semibold transition max-w-[90px] sm:max-w-none truncate"><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></a>
          <?php endif; ?>
          <a href="/logout" class="dg-signin-link px-3 py-1.5 sm:px-3.5 sm:py-1.5 rounded-xl bg-slate-800/80 hover:bg-slate-700 border border-slate-700 text-slate-300 text-xs sm:text-sm font-medium transition">Logout</a>
        <?php else: ?>
          <a href="/login" class="dg-signin-link px-3 py-1.5 sm:px-3.5 sm:py-1.5 rounded-xl border border-slate-800 bg-slate-900/70 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs sm:text-sm font-semibold whitespace-nowrap transition">Sign In</a>
          <a href="/signup" class="px-3 py-1.5 sm:px-4 sm:py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-semibold shadow-md shadow-indigo-500/25 whitespace-nowrap transition">Register</a>
        <?php endif; ?>

        <button type="button" id="mobile-menu-toggle" aria-expanded="false" aria-controls="mobile-tools-drawer" aria-label="Toggle YouTube tools, language, theme and extra links" class="lg:hidden p-1.5 rounded-xl bg-slate-900 border border-slate-800 text-slate-300 hover:text-white hover:border-slate-700 transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Desktop Grouped Platform Navigation -->
    <div class="hidden lg:block border-t border-slate-800/70 bg-slate-950/40">
      <div class="max-w-7xl mx-auto px-6 lg:px-8 py-2.5 flex items-center justify-between gap-3">
        <nav aria-label="Primary platform navigation" class="flex items-center gap-2 flex-wrap">
          <a href="/" class="<?= $cleanSlug === '/' ? 'px-3.5 py-1.5 rounded-xl bg-indigo-600 text-white text-xs xl:text-sm font-semibold whitespace-nowrap shadow-sm shadow-indigo-500/30' : 'dg-nav-pill px-3.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs xl:text-sm font-medium whitespace-nowrap transition' ?>">
            Home
          </a>

          <div class="relative" data-yt-dropdown>
            <button type="button" data-yt-trigger aria-haspopup="menu" aria-expanded="false" class="<?= $isYoutubePage ? 'px-3.5 py-1.5 rounded-xl bg-red-600 text-white text-xs xl:text-sm font-semibold whitespace-nowrap shadow-sm shadow-red-500/30 inline-flex items-center gap-1.5' : 'dg-nav-pill px-3.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs xl:text-sm font-medium whitespace-nowrap transition inline-flex items-center gap-1.5' ?>">
              <svg class="w-4 h-4 <?= $isYoutubePage ? 'text-white' : 'text-red-500' ?> shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/>
              </svg>
              <span>YouTube Tools</span>
              <svg class="w-3.5 h-3.5 opacity-80 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
              </svg>
            </button>

            <div data-yt-menu role="menu" style="width: 440px; min-width: 440px; padding: 10px; display: none; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px;" class="dg-unified-dropdown dg-yt-dropdown-menu absolute left-0 mt-2 z-50">
              <?php foreach ($youtubeTools as $href => $tool):
                $toolActive = ($href === '/') ? ($cleanSlug === '/') : str_starts_with($cleanSlug, $href);
              ?>
                <a href="<?= $href ?>" role="menuitem" class="dg-dd-item <?= $toolActive ? 'is-active-yt' : '' ?>">
                  <div class="dg-dd-title"><?= htmlspecialchars($tool['label'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="dg-dd-sub"><?= htmlspecialchars($tool['desc'], ENT_QUOTES, 'UTF-8') ?></div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

          <a href="/instagram" class="<?= $isInstagramPage ? 'px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-pink-600 via-rose-500 to-amber-500 text-white text-xs xl:text-sm font-semibold whitespace-nowrap shadow-sm shadow-pink-500/30 inline-flex items-center gap-1.5' : 'dg-nav-pill px-3.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs xl:text-sm font-medium whitespace-nowrap transition inline-flex items-center gap-1.5' ?>">
            <svg class="w-4 h-4 <?= $isInstagramPage ? 'text-white' : 'text-pink-500' ?> shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
              <circle cx="12" cy="12" r="4"></circle>
              <circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none"></circle>
            </svg>
            <span>Instagram</span>
            <span class="px-1.5 py-0.5 rounded-md text-[9px] font-extrabold tracking-wide uppercase <?= $isInstagramPage ? 'bg-white/25 text-white' : 'bg-pink-500/20 text-pink-400' ?>">New</span>
          </a>

          <a href="/top-websites" class="<?= $isWebsitesPage ? 'px-3.5 py-1.5 rounded-xl bg-indigo-600 text-white text-xs xl:text-sm font-semibold whitespace-nowrap shadow-sm shadow-indigo-500/30' : 'dg-nav-pill px-3.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs xl:text-sm font-medium whitespace-nowrap transition' ?>">
            Top Websites
          </a>

          <a href="/geo-audit" class="<?= $isGeoPage ? 'px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs xl:text-sm font-semibold whitespace-nowrap shadow-sm shadow-emerald-500/30 inline-flex items-center gap-1.5' : 'dg-nav-pill px-3.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs xl:text-sm font-medium whitespace-nowrap transition inline-flex items-center gap-1.5' ?>">
            <span>GEO Audit</span>
            <span class="px-1.5 py-0.5 rounded-md text-[9px] font-extrabold tracking-wide uppercase <?= $isGeoPage ? 'bg-white/25 text-white' : 'bg-emerald-500/20 text-emerald-400' ?>">AI</span>
          </a>

          <a href="/pricing" class="<?= $isPricingPage ? 'px-3.5 py-1.5 rounded-xl bg-indigo-600 text-white text-xs xl:text-sm font-semibold whitespace-nowrap shadow-sm shadow-indigo-500/30' : 'dg-nav-pill px-3.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs xl:text-sm font-medium whitespace-nowrap transition' ?>">
            Pricing
          </a>
        </nav>

        <div class="relative shrink-0 notranslate" data-lang-dropdown>
          <button type="button" data-lang-trigger aria-haspopup="listbox" aria-expanded="false" class="dg-nav-pill px-3.5 py-1.5 rounded-xl bg-slate-900/80 border border-slate-800/80 text-slate-300 hover:text-white hover:bg-slate-800/80 text-xs xl:text-sm font-medium whitespace-nowrap transition inline-flex items-center gap-2">
            <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="9"></circle>
              <path stroke-linecap="round" d="M3.6 9h16.8M3.6 15h16.8M11.5 3a17 17 0 000 18M12.5 3a17 17 0 010 18"></path>
            </svg>
            <span data-lang-current>English</span>
            <svg class="w-3.5 h-3.5 opacity-75 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
            </svg>
          </button>

          <div data-lang-menu role="listbox" style="width: 310px; min-width: 310px; padding: 10px; display: none; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px;" class="dg-unified-dropdown dg-lang-menu absolute right-0 mt-2 z-50">
            <?php foreach ($languages as $code => $langMeta): ?>
              <button type="button" role="option" data-lang-option="<?= $code ?>" data-lang-short="<?= htmlspecialchars($langMeta['short'], ENT_QUOTES, 'UTF-8') ?>" class="dg-dd-item">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 6px;">
                  <div class="dg-dd-title"><?= htmlspecialchars($langMeta['native'], ENT_QUOTES, 'UTF-8') ?></div>
                  <span data-lang-check style="display: none; color: #4f46e5; font-weight: 800; font-size: 12px;">&#10003;</span>
                </div>
                <div class="dg-dd-sub"><?= htmlspecialchars($langMeta['sub'], ENT_QUOTES, 'UTF-8') ?></div>
              </button>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>

    <nav aria-label="Mobile platform navigation" class="lg:hidden border-t border-slate-800/70 px-3 py-2 grid grid-cols-5 gap-1.5">
      <a href="/" class="<?= $cleanSlug === '/' ? 'text-center px-1.5 py-1.5 rounded-lg bg-indigo-600 text-white text-[10px] font-semibold truncate shadow-sm shadow-indigo-500/20' : 'dg-nav-pill text-center px-1.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-800/80 text-slate-300 text-[10px] font-medium truncate' ?>">Home</a>
      <button type="button" id="mobile-yt-quick-btn" class="<?= $isYoutubePage ? 'text-center px-1.5 py-1.5 rounded-lg bg-red-600 text-white text-[10px] font-semibold truncate shadow-sm' : 'dg-nav-pill text-center px-1.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-800/80 text-red-400 text-[10px] font-semibold truncate' ?>">▶ YouTube</button>
      <a href="/instagram" class="<?= $isInstagramPage ? 'text-center px-1.5 py-1.5 rounded-lg bg-gradient-to-r from-pink-600 to-amber-500 text-white text-[10px] font-semibold truncate shadow-sm' : 'dg-nav-pill text-center px-1.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-800/80 text-pink-400 text-[10px] font-semibold truncate' ?>">◎ IG</a>
      <a href="/geo-audit" class="<?= $isGeoPage ? 'text-center px-1.5 py-1.5 rounded-lg bg-emerald-600 text-white text-[10px] font-semibold truncate shadow-sm' : 'dg-nav-pill text-center px-1.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-800/80 text-emerald-400 text-[10px] font-semibold truncate' ?>">GEO AI</a>
      <a href="/pricing" class="<?= $isPricingPage ? 'text-center px-1.5 py-1.5 rounded-lg bg-indigo-600 text-white text-[10px] font-semibold truncate shadow-sm' : 'dg-nav-pill text-center px-1.5 py-1.5 rounded-lg bg-slate-900/90 border border-slate-800/80 text-slate-300 text-[10px] font-medium truncate' ?>">Pricing</a>
    </nav>

    <div id="mobile-tools-drawer" class="hidden lg:hidden border-t border-slate-800 bg-[#0b101d] px-3 py-3 space-y-3">
      <div>
        <div class="text-[10px] font-bold uppercase tracking-wider text-red-400 mb-1.5 px-1">▶ YouTube Tools</div>
        <div class="grid grid-cols-2 gap-1.5">
          <?php foreach ($youtubeTools as $href => $tool): ?>
            <a href="<?= $href ?>" class="dg-nav-pill px-2.5 py-2 rounded-lg bg-slate-900/90 border border-slate-800 text-slate-200 hover:text-white text-xs font-medium truncate"><?= htmlspecialchars($tool['label'], ENT_QUOTES, 'UTF-8') ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="grid grid-cols-2 gap-1.5 pt-1 border-t border-slate-800/70">
        <a href="/top-websites" class="dg-nav-pill px-2.5 py-2 rounded-lg bg-slate-900/90 border border-slate-800 text-slate-200 text-xs font-medium truncate text-center">Top Websites</a>
        <a href="/geo-audit" class="dg-nav-pill px-2.5 py-2 rounded-lg bg-slate-900/90 border border-emerald-500/40 text-emerald-300 text-xs font-semibold truncate text-center">GEO Audit (AI)</a>
      </div>

      <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-800/70">
        <div class="relative notranslate" data-lang-dropdown>
          <button type="button" data-lang-trigger aria-haspopup="listbox" aria-expanded="false" class="dg-nav-pill w-full px-3 py-2 rounded-lg bg-slate-900/90 border border-slate-800 text-slate-200 text-xs font-semibold flex items-center justify-between gap-1.5">
            <span class="inline-flex items-center gap-1.5 truncate">
              <svg class="w-3.5 h-3.5 text-indigo-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9"></circle>
                <path stroke-linecap="round" d="M3.6 9h16.8M3.6 15h16.8M11.5 3a17 17 0 000 18M12.5 3a17 17 0 010 18"></path>
              </svg>
              <span data-lang-current class="truncate">English</span>
            </span>
            <svg class="w-3.5 h-3.5 opacity-75 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path>
            </svg>
          </button>

          <div data-lang-menu role="listbox" style="width: 220px; padding: 8px; display: none; grid-template-columns: 1fr; gap: 4px; max-height: 240px; overflow-y: auto;" class="dg-unified-dropdown dg-lang-menu absolute left-0 mt-1.5 z-50">
            <?php foreach ($languages as $code => $langMeta): ?>
              <button type="button" role="option" data-lang-option="<?= $code ?>" data-lang-short="<?= htmlspecialchars($langMeta['short'], ENT_QUOTES, 'UTF-8') ?>" class="dg-dd-item">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                  <div class="dg-dd-title"><?= htmlspecialchars($langMeta['native'], ENT_QUOTES, 'UTF-8') ?> <span class="dg-dd-sub">(<?= htmlspecialchars($langMeta['sub'], ENT_QUOTES, 'UTF-8') ?>)</span></div>
                  <span data-lang-check style="display: none; color: #4f46e5; font-weight: 800;">&#10003;</span>
                </div>
              </button>
            <?php endforeach; ?>
          </div>
        </div>

        <button type="button" data-theme-toggle class="dg-nav-pill px-3 py-2 rounded-lg bg-slate-900/90 border border-slate-800 text-slate-200 text-xs font-semibold flex items-center justify-between">
          <span>Theme</span>
          <span class="inline-flex items-center gap-1.5 text-indigo-400">
            <svg data-theme-sun class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <circle cx="12" cy="12" r="4"></circle>
              <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41"></path>
            </svg>
            <svg data-theme-moon class="w-4 h-4 text-indigo-600 hidden" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z"></path>
            </svg>
            <span data-theme-label>Light</span>
          </span>
        </button>
      </div>
    </div>
  </header>

  <script>
    (function () {
      var SERVER_COUNTRY = <?= json_encode($detectedCountry) ?>;
      var SUPPORTED_LANGS = ['en', 'hi', 'mr', 'es', 'pt', 'fr', 'de', 'ja', 'tr', 'ar'];

      var toggle = document.getElementById('mobile-menu-toggle');
      var ytQuickBtn = document.getElementById('mobile-yt-quick-btn');
      var drawer = document.getElementById('mobile-tools-drawer');
      function toggleMobileDrawer() {
        if (!drawer) return;
        var isHidden = drawer.classList.toggle('hidden');
        if (toggle) toggle.setAttribute('aria-expanded', String(!isHidden));
      }
      if (toggle) toggle.addEventListener('click', toggleMobileDrawer);
      if (ytQuickBtn) ytQuickBtn.addEventListener('click', toggleMobileDrawer);

      function closeAllMenus() {
        document.querySelectorAll('[data-yt-menu]').forEach(function (m) { m.style.display = 'none'; });
        document.querySelectorAll('[data-yt-trigger]').forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
        document.querySelectorAll('[data-lang-menu]').forEach(function (m) { m.style.display = 'none'; });
        document.querySelectorAll('[data-lang-trigger]').forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
      }

      document.querySelectorAll('[data-yt-dropdown]').forEach(function (dd) {
        var trigger = dd.querySelector('[data-yt-trigger]');
        var menu = dd.querySelector('[data-yt-menu]');
        if (trigger && menu) {
          trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var wasHidden = menu.style.display === 'none' || menu.style.display === '';
            closeAllMenus();
            if (wasHidden) {
              menu.style.display = 'grid';
              trigger.setAttribute('aria-expanded', 'true');
            }
          });
        }
      });

      document.querySelectorAll('[data-lang-dropdown]').forEach(function (dd) {
        var trigger = dd.querySelector('[data-lang-trigger]');
        var menu = dd.querySelector('[data-lang-menu]');
        if (trigger && menu) {
          trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var wasHidden = menu.style.display === 'none' || menu.style.display === '';
            closeAllMenus();
            if (wasHidden) {
              menu.style.display = 'grid';
              trigger.setAttribute('aria-expanded', 'true');
            }
          });
        }
      });

      document.addEventListener('click', closeAllMenus);

      var themeBtns = document.querySelectorAll('[data-theme-toggle]');
      var sunIcons = document.querySelectorAll('[data-theme-sun]');
      var moonIcons = document.querySelectorAll('[data-theme-moon]');
      var themeLabels = document.querySelectorAll('[data-theme-label]');
      var metaTheme = document.getElementById('meta-theme-color');

      function syncThemeUI() {
        var isLight = document.documentElement.classList.contains('light') ||
                      document.documentElement.classList.contains('light-theme') ||
                      document.documentElement.getAttribute('data-theme') === 'light';
        sunIcons.forEach(function (el) { el.classList.toggle('hidden', isLight); });
        moonIcons.forEach(function (el) { el.classList.toggle('hidden', !isLight); });
        themeLabels.forEach(function (el) { el.textContent = isLight ? 'Dark' : 'Light'; });
        if (metaTheme) metaTheme.setAttribute('content', isLight ? '#f8fafc' : '#090d16');
      }
      syncThemeUI();

      themeBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
          var currentlyLight = document.documentElement.classList.contains('light') ||
                               document.documentElement.classList.contains('light-theme') ||
                               document.documentElement.getAttribute('data-theme') === 'light';
          var isNowLight = !currentlyLight;
          document.documentElement.classList.toggle('light', isNowLight);
          document.documentElement.classList.toggle('light-theme', isNowLight);
          document.documentElement.classList.toggle('dark', !isNowLight);
          document.documentElement.setAttribute('data-theme', isNowLight ? 'light' : 'dark');
          document.documentElement.style.backgroundColor = isNowLight ? '#f8fafc' : '#090d16';
          document.documentElement.style.colorScheme = isNowLight ? 'light' : 'dark';
          if (document.body) {
            document.body.classList.toggle('light', isNowLight);
            document.body.classList.toggle('dark', !isNowLight);
            document.body.style.backgroundColor = isNowLight ? '#f8fafc' : '#090d16';
          }
          ['dg_theme', 'theme', 'color-theme'].forEach(function (k) {
            try { localStorage.setItem(k, isNowLight ? 'light' : 'dark'); } catch (e) {}
          });
          syncThemeUI();
        });
      });

      function detectInitialLang() {
        try {
          var saved = localStorage.getItem('dg_lang');
          if (saved && SUPPORTED_LANGS.indexOf(saved) !== -1) return saved;
        } catch (e) {}
        var navLang = (navigator.language || navigator.userLanguage || '').toLowerCase().split('-')[0];
        if (SUPPORTED_LANGS.indexOf(navLang) !== -1 && navLang !== 'en') return navLang;
        var countryToLang = { 'ES': 'es', 'MX': 'es', 'AR': 'es', 'BR': 'pt', 'PT': 'pt', 'FR': 'fr', 'DE': 'de', 'JP': 'ja', 'TR': 'tr', 'SA': 'ar', 'AE': 'ar' };
        if (SERVER_COUNTRY && countryToLang[SERVER_COUNTRY]) return countryToLang[SERVER_COUNTRY];
        return 'en';
      }

      function syncLanguagePillUI(langCode) {
        var shortLabel = 'English';
        document.documentElement.setAttribute('lang', langCode);
        document.querySelectorAll('[data-lang-option]').forEach(function (opt) {
          var isMatch = opt.getAttribute('data-lang-option') === langCode;
          var check = opt.querySelector('[data-lang-check]');
          if (check) check.style.display = isMatch ? 'inline' : 'none';
          opt.classList.toggle('is-active-lang', isMatch);
          if (isMatch) shortLabel = opt.getAttribute('data-lang-short') || shortLabel;
        });
        document.querySelectorAll('[data-lang-current]').forEach(function (el) { el.textContent = shortLabel; });
      }

      function setGoogTransCookie(lang) {
        var host = window.location.hostname;
        var rootDomain = host.replace(/^www\./, '');
        if (lang === 'en') {
          document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;';
          document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=' + host + ';';
          document.cookie = 'googtrans=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/; domain=.' + rootDomain + ';';
        } else {
          var val = '/en/' + lang;
          document.cookie = 'googtrans=' + val + '; path=/;';
          document.cookie = 'googtrans=' + val + '; path=/; domain=' + host + ';';
          document.cookie = 'googtrans=' + val + '; path=/; domain=.' + rootDomain + ';';
        }
      }

      var currentLang = detectInitialLang();
      syncLanguagePillUI(currentLang);
      setGoogTransCookie(currentLang);

      function triggerGoogleCombo(targetLang, retries) {
        var combo = document.querySelector('.goog-te-combo');
        if (combo) {
          combo.value = targetLang;
          combo.dispatchEvent(new Event('change'));
          return true;
        }
        if (retries > 0) setTimeout(function () { triggerGoogleCombo(targetLang, retries - 1); }, 250);
        else window.location.reload();
        return false;
      }

      document.querySelectorAll('[data-lang-option]').forEach(function (opt) {
        opt.addEventListener('click', function (e) {
          e.stopPropagation();
          var newLang = opt.getAttribute('data-lang-option');
          if (SUPPORTED_LANGS.indexOf(newLang) === -1) newLang = 'en';
          try { localStorage.setItem('dg_lang', newLang); } catch (err) {}
          syncLanguagePillUI(newLang);
          setGoogTransCookie(newLang);
          closeAllMenus();
          if (newLang === 'en') { window.location.reload(); return; }
          triggerGoogleCombo(newLang, 12);
        });
      });

      window.googleTranslateElementInit = function () {
        if (window.google && google.translate) {
          new google.translate.TranslateElement({ pageLanguage: 'en', includedLanguages: SUPPORTED_LANGS.join(','), autoDisplay: false }, 'google_translate_element');
          if (currentLang !== 'en') triggerGoogleCombo(currentLang, 12);
        }
      };

      var gtScript = document.createElement('script');
      gtScript.src = 'https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';
      gtScript.async = true;
      document.head.appendChild(gtScript);

      // Client-Side Display, API & Error Telemetry
      var reportedKeys = {};
      function sendBugReport(payload) {
        try {
          var key = (payload.type || '') + '|' + (payload.message || '') + '|' + window.location.pathname + '|' + (document.documentElement.getAttribute('lang') || 'en');
          if (reportedKeys[key]) return;
          reportedKeys[key] = true;
          fetch('/api.php?action=log_bug', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            keepalive: true,
            body: JSON.stringify({
              type: payload.type || 'display_bug',
              severity: payload.severity || 'medium',
              message: String(payload.message || '').slice(0, 500),
              selector: String(payload.selector || '').slice(0, 200),
              page: window.location.pathname,
              lang: document.documentElement.getAttribute('lang') || 'en',
              theme: document.documentElement.getAttribute('data-theme') || 'dark',
              viewport: window.innerWidth + 'x' + window.innerHeight
            })
          }).catch(function () {});
        } catch (e) {}
      }

      // Intercept failed fetch responses / ok:false payloads
      if (window.fetch) {
        var origFetch = window.fetch.bind(window);
        window.fetch = function (input, init) {
          var urlStr = typeof input === 'string' ? input : (input && input.url ? input.url : '');
          return origFetch(input, init).then(function (resp) {
            if (urlStr.indexOf('action=log_bug') === -1 && (urlStr.indexOf('/api.php') !== -1 || urlStr.indexOf(window.location.hostname) !== -1 || urlStr.charAt(0) === '/')) {
              if (!resp.ok) {
                sendBugReport({
                  type: 'api_error',
                  severity: 'high',
                  message: 'HTTP ' + resp.status + ' on ' + urlStr,
                  selector: 'fetch'
                });
              } else if (urlStr.indexOf('/api.php') !== -1) {
                resp.clone().json().then(function (d) {
                  if (d && d.ok === false && d.error) {
                    sendBugReport({
                      type: 'api_error',
                      severity: 'high',
                      message: 'API error (' + urlStr + '): ' + d.error,
                      selector: 'api.php'
                    });
                  }
                }).catch(function () {});
              }
            }
            return resp;
          });
        };
      }

      window.addEventListener('error', function (ev) {
        if (ev && ev.target && ev.target.tagName === 'IMG') {
          var img = ev.target;
          var rawSrc = img.getAttribute('src') || '';
          if (rawSrc === '' || rawSrc === window.location.href || img.currentSrc === window.location.href) {
            img.style.display = 'none';
            return;
          }
          sendBugReport({
            type: 'broken_image',
            severity: 'medium',
            message: 'Failed to load image: ' + (img.currentSrc || img.src || 'unknown'),
            selector: img.id ? ('#' + img.id) : 'img'
          });
          return;
        }
        if (ev && ev.message) {
          sendBugReport({
            type: 'js_error',
            severity: 'high',
            message: ev.message + ' (' + (ev.filename || '') + ':' + (ev.lineno || 0) + ')',
            selector: 'window'
          });
        }
      }, true);

      window.addEventListener('unhandledrejection', function (ev) {
        var reason = ev && ev.reason ? (ev.reason.message || String(ev.reason)) : 'Unhandled Promise rejection';
        sendBugReport({ type: 'promise_rejection', severity: 'high', message: reason, selector: 'promise' });
      });

      function scanDisplayBugs() {
        try {
          if (document.documentElement.scrollWidth > window.innerWidth + 4) {
            sendBugReport({
              type: 'horizontal_overflow',
              severity: 'medium',
              message: 'Horizontal overflow: scrollWidth=' + document.documentElement.scrollWidth + ' > innerWidth=' + window.innerWidth,
              selector: 'html'
            });
          }
          var banner = document.getElementById('api-status-banner');
          if (banner && banner.textContent && /invalid action|अमान्य कृती|error|failed/i.test(banner.textContent)) {
            sendBugReport({
              type: 'ui_error_banner',
              severity: 'high',
              message: 'Error banner text detected: ' + banner.textContent.trim().slice(0, 160),
              selector: '#api-status-banner'
            });
          }
          document.querySelectorAll('h1, h2, a, button').forEach(function (el) {
            var rect = el.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            var cs = window.getComputedStyle(el);
            var lh = parseFloat(cs.lineHeight);
            var fs = parseFloat(cs.fontSize);
            if (!isNaN(lh) && !isNaN(fs) && fs >= 20 && (lh / fs) < 0.98) {
              sendBugReport({
                type: 'tight_line_height',
                severity: 'low',
                message: 'Tight heading line-height (' + (lh / fs).toFixed(2) + ') on: ' + (el.textContent || '').trim().slice(0, 80),
                selector: el.id ? ('#' + el.id) : el.tagName.toLowerCase()
              });
            }
          });
        } catch (e) {}
      }

          // v2.2.124: Detect oversized inline icons in tables/buttons, stacked .dg-act-group, and header/sidebar overlap
          document.querySelectorAll('table svg, .dg-icon-btn svg').forEach(function (svg) {
            var sr = svg.getBoundingClientRect();
            if (sr.width > 48 || sr.height > 48) {
              sendBugReport({
                type: 'oversized_svg',
                severity: 'medium',
                message: 'Oversized icon SVG (' + Math.round(sr.width) + 'x' + Math.round(sr.height) + 'px)',
                selector: svg.closest('a,button') ? 'table_action_icon' : 'table_svg'
              });
            }
          });
          document.querySelectorAll('.dg-act-group').forEach(function (grp) {
            var items = grp.querySelectorAll('button, a');
            if (items.length >= 2) {
              var a = items[0].getBoundingClientRect();
              var b = items[1].getBoundingClientRect();
              if (Math.abs(a.top - b.top) > 12 && Math.abs(a.left - b.left) < 12) {
                sendBugReport({
                  type: 'stacked_action_buttons',
                  severity: 'medium',
                  message: 'Action buttons stacked vertically inside .dg-act-group',
                  selector: '.dg-act-group'
                });
              }
            }
          });
          var dgHdr = document.querySelector('header');
          var dgAside = document.querySelector('.dg-adm-aside');
          if (dgHdr && dgAside) {
            var hr = dgHdr.getBoundingClientRect();
            var ar = dgAside.getBoundingClientRect();
            var pt = parseFloat(window.getComputedStyle(dgAside).paddingTop || '0');
            if (ar.top < hr.bottom - 2 && pt < hr.height - 2) {
              sendBugReport({
                type: 'sidebar_header_overlap',
                severity: 'high',
                message: 'Admin sidebar overlaps top header (asideTop=' + Math.round(ar.top) + ', headerBottom=' + Math.round(hr.bottom) + ')',
                selector: '.dg-adm-aside'
              });
            }
          }

      
          // v2.2.144: Auto-report Dark Mode white-card / low-contrast & footer collision to AI Bug Inbox
          var isDarkNow = document.documentElement.classList.contains('dark') || document.documentElement.getAttribute('data-theme') === 'dark';
          if (isDarkNow) {
            document.querySelectorAll('main section, main details, .dg-static-faq-card').forEach(function (el) {
              var bg = window.getComputedStyle(el).backgroundColor || '';
              if (bg === 'rgb(255, 255, 255)' || bg === 'rgba(255, 255, 255, 1)') {
                sendBugReport({
                  type: 'ux_dark_mode_white_bg',
                  severity: 'high',
                  message: 'White background detected in Dark Mode on ' + window.location.pathname,
                  selector: el.id ? ('#' + el.id) : el.className.toString().slice(0, 80)
                });
              }
            });
          }
          var ftrCols = document.querySelectorAll('#dg-global-footer .grid > div');
          if (ftrCols.length >= 2) {
            var c0 = ftrCols[0].getBoundingClientRect();
            var c1 = ftrCols[1].getBoundingClientRect();
            if (Math.abs(c0.top - c1.top) < 20 && c0.right > c1.left + 4) {
              sendBugReport({
                type: 'ux_footer_overlap',
                severity: 'medium',
                message: 'Footer column overlap detected on ' + window.location.pathname,
                selector: '#dg-global-footer'
              });
            }
          }

      window.addEventListener('load', function () {
        setTimeout(scanDisplayBugs, 1200);
        setTimeout(scanDisplayBugs, 3500);
      });
    })();
  </script>

  <?php if (!empty($_SESSION['dg_preview_client']) && $isAdmin): ?>
  <div style="background:#059669;color:#fff;font-size:12px;font-weight:600;text-align:center;padding:6px 12px;position:sticky;top:0;z-index:9999;display:flex;align-items:center;justify-content:center;gap:12px;">
    <span>Viewing as Client (Demo Preview)</span>
    <a href="/admin-preview.php?mode=admin" style="background:#fff;color:#065f46;padding:3px 10px;border-radius:8px;text-decoration:none;font-weight:700;">Back to Admin &rarr;</a>
  </div>
<?php endif; ?>
  <main class="flex-1">
