<?php
// about.php — Platform overview, methodology & transparency page for dginfotech.ai
$pageTitle = 'About dginfotech.ai — YouTube & Digital Intelligence Platform';$pageDescription = 'Learn how dginfotech.ai uses official YouTube Data API v3 data and live web diagnostics to help creators and marketers audit channels, spot outliers, and model growth.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-16">
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-10 shadow-xl space-y-6">
    <span class="inline-block px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/25 text-indigo-300 text-xs font-semibold">
      About Us &bull; Creator &amp; Web Intelligence
    </span>

    <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight">
      About dginfotech.ai
    </h1>

    <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
      <strong>dginfotech.ai</strong> is a web-based YouTube analytics and digital diagnostics suite built to give independent creators, educators, regional storytellers, and digital marketers instant, transparent access to channel performance metrics—without requiring expensive enterprise subscriptions.
    </p>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
      <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-5 space-y-2">
        <h2 class="text-base font-bold text-white">Live YouTube Data API v3 Engine</h2>
        <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
          Our channel audit, outlier scanner, and growth forecaster query public channel statistics and recent uploads via the official YouTube Data API v3 to compute median upload baselines, outlier multipliers, and metadata SEO scores.
        </p>
      </div>

      <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-5 space-y-2">
        <h2 class="text-base font-bold text-white">Regional &amp; Global Creator Focus</h2>
        <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
          From regional Indian creators producing Marathi, Hindi, and vernacular content to global tech and educational channels, our RPM estimator and country leaderboards benchmark performance across both Indian and Tier-1 international markets.
        </p>
      </div>
    </div>

    <div class="space-y-3 pt-2">
      <h2 class="text-xl font-bold text-white">Core Tools Available on dginfotech.ai</h2>
      <ul class="list-disc pl-5 text-sm text-slate-300 space-y-2">
        <li><strong>YouTube Channel Audit:</strong> Instant grading, engagement rate analysis, and 30-video recent performance breakdowns for any <code class="text-indigo-300">@handle</code> or channel URL.</li>
        <li><strong>Revenue &amp; RPM Estimator:</strong> Interactive AdSense earnings modeling tailored to regional and niche RPM tiers.</li>
        <li><strong>Viral Outlier Finder &amp; SEO Analyzer:</strong> Identifies videos outperforming a channel's median views by 2x to 10x+ alongside title, tag, and description optimization scores.</li>
        <li><strong>1&ndash;5 Year Growth Forecaster:</strong> Multi-year subscriber and view trajectory modeling based on live upload velocity.</li>
        <li><strong>Top Channels Directory &amp; Domain Probe:</strong> Global, country, and category leaderboards paired with live HTTP/SSL domain health diagnostics.</li>
      </ul>
    </div>

    <div class="rounded-2xl bg-slate-950/70 border border-slate-800 p-5 text-xs sm:text-sm text-slate-400 leading-relaxed">
      <strong class="text-slate-200">API Compliance Disclosure:</strong> dginfotech.ai uses YouTube API Services to retrieve public channel and video metadata. dginfotech.ai is an independent analytics platform and is not affiliated with, endorsed by, or sponsored by YouTube or Google LLC. Have questions or feedback? Reach out anytime via our <a href="/contact" class="text-indigo-400 hover:underline font-semibold">Contact page</a>.
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
