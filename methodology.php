<?php
// methodology.php — Data Sources, RPM Modeling, Outlier Math & SEO Scoring Methodology (AdSense & E-E-A-T Authority Page)
require_once __DIR__ . '/db.php';

$pageTitle = 'Analytics Methodology, RPM Formulas & Data Sources | dginfotech.ai';
$pageDescription = 'Learn how dginfotech.ai calculates YouTube channel grades, median view outlier multipliers, blended Long-Form vs. Shorts RPM revenue estimates, and 100-point video SEO scores.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-6 space-y-6">
  <!-- Hero Card -->
  <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950/60 to-slate-900 border border-slate-800 p-6 sm:p-10 shadow-2xl space-y-4">
    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs font-bold uppercase tracking-wider">
      Transparency &amp; Data Standards
    </span>
    <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight">
      How dginfotech.ai Models YouTube Analytics, Outlier Scores &amp; Ad RPM
    </h1>
    <p class="text-sm sm:text-base text-slate-300 max-w-3xl leading-relaxed">
      Every channel audit, revenue projection, and viral outlier scan on <strong>dginfotech.ai</strong> is computed from live public telemetry queried directly from the official <strong>YouTube Data API v3</strong>—never scraped or fabricated.
    </p>
  </div>

  <!-- 4 Core Pillar Cards (2x2 Grid) -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-3">
      <span class="text-xs font-bold uppercase tracking-wider text-cyan-400">01 &bull; Live API Telemetry</span>
      <h2 class="text-lg sm:text-xl font-extrabold text-white">Official YouTube Data API v3 Pipeline</h2>
      <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
        When you enter any <code class="text-indigo-400">@handle</code>, channel URL, or <code class="text-indigo-400">UC...</code> channel ID, our engine queries live subscriber counts, cumulative views, upload counts, and the channel’s most recent 30 to 50 uploads (including ISO-8601 duration, likes, comments, descriptions, and keyword tags).
      </p>
    </div>

    <div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-3">
      <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">02 &bull; Median Baseline Math</span>
      <h2 class="text-lg sm:text-xl font-extrabold text-white">Viral Outlier Multiplier Detection</h2>
      <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
        Averages are easily distorted by a single viral hit. Instead, we sort the channel’s recent uploads to establish a true <strong>median view baseline</strong>, then divide each video’s views by that median. Any video scoring <strong>2.0x or higher</strong> is flagged as a repeatable breakout outlier.
      </p>
    </div>

    <div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-3">
      <span class="text-xs font-bold uppercase tracking-wider text-amber-400">03 &bull; Format-Weighted Monetization</span>
      <h2 class="text-lg sm:text-xl font-extrabold text-white">Blended Long-Form vs. Shorts RPM</h2>
      <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
        YouTube Shorts and Long-Form videos monetize at substantially different rates. Our model classifies each upload by duration and <code class="text-indigo-400">#Shorts</code> metadata, computes the channel’s Shorts vs. Long-Form view share, applies regional CPM tiers (Tier-1, Mid-Tier, and India/Emerging markets), and enforces the <strong>1,000-subscriber YouTube Partner Program threshold</strong>.
      </p>
    </div>

    <div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-3">
      <span class="text-xs font-bold uppercase tracking-wider text-purple-400">04 &bull; 100-Point Metadata Audit</span>
      <h2 class="text-lg sm:text-xl font-extrabold text-white">Video SEO &amp; Channel Grade Rubric</h2>
      <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
        Each video is scored out of 100 across four weighted signals: <strong>Title Length &amp; Hook Structure (30 pts)</strong>, <strong>Description Depth, Chapters &amp; Links (30 pts)</strong>, <strong>Tag Coverage (20 pts)</strong>, and <strong>Title-to-Description Keyword Alignment (20 pts)</strong>. Overall channel grades (C+ to A+) combine subscriber scale, view velocity, engagement rate, and SEO score.
      </p>
    </div>
  </div>

  <!-- Editorial Disclaimer & Contact Card -->
  <div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-3">
    <h2 class="text-lg sm:text-xl font-extrabold text-white">Earnings &amp; Forecast Disclaimer</h2>
    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
      Estimated monthly and annual AdSense revenue ranges and 1–5 year subscriber trajectories are statistical projections modeled from public view velocity, niche RPM benchmarks, and audience geography. Actual creator payouts vary based on seasonal advertiser demand, viewer retention, mid-roll ad placement, memberships, and brand sponsorships.
    </p>
    <div class="pt-2 flex flex-wrap gap-3">
      <a href="/" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs sm:text-sm font-bold">
        Run a Live Channel Audit &rarr;
      </a>
      <a href="/niche-benchmarks" class="dg-nav-pill px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 text-xs sm:text-sm font-semibold">
        View Niche RPM Benchmarks
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
