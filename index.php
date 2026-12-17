<?php
// index.php — Main YouTube & Instagram Intelligence Hub with Single-Line Platform Toggle, Dynamic Headline/CTA Swap, Separated Methodology Link & FAQs
require_once __DIR__ . '/header.php';
$initialQuery = trim((string)($_GET['q'] ?? ''));
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-6">
  <!-- Two-Column Showcase Hero -->
  <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-[#0f172a] to-indigo-950/60 border border-slate-800/90 p-6 sm:p-10 shadow-2xl">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
      <!-- Left Column: Platform Toggle, Value Proposition, Search Form & Quick Triggers -->
      <div class="lg:col-span-7 space-y-4">
        <!-- Single-Row Platform Toggle + API Badge -->
        <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 min-w-0">
          <div class="inline-flex p-1 rounded-2xl bg-slate-950/80 border border-slate-800 shadow-inner shrink-0" role="tablist" aria-label="Select Creator Platform">
            <button
              type="button"
              id="hero-tab-yt"
              role="tab"
              aria-selected="true"
              style="padding: 6px 14px; border-radius: 12px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; background: #dc2626; color: #ffffff; white-space: nowrap;"
              class="transition cursor-pointer"
            >
              <span>&#9654;</span>
              <span>YouTube</span>
            </button>
            <button
              type="button"
              id="hero-tab-ig"
              role="tab"
              aria-selected="false"
              style="padding: 6px 14px; border-radius: 12px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; background: transparent; color: #94a3b8; white-space: nowrap;"
              class="transition cursor-pointer"
            >
              <span>&#9678;</span>
              <span>Instagram</span>
            </button>
          </div>

          <div id="hero-api-badge" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs font-semibold min-w-0 max-w-full overflow-hidden">
            <span class="w-2 h-2 rounded-full bg-emerald-400 shrink-0"></span>
            <span id="hero-api-badge-text" class="truncate">YouTube Data API v3 &bull; Live Engine</span>
          </div>
        </div>

        <h1 id="hero-heading" style="font-size: clamp(1.75rem, 3.1vw, 2.75rem); line-height: 1.24;" class="font-extrabold tracking-tight text-white">
          Deep YouTube Channel &amp; Revenue Intelligence
        </h1>

        <p id="hero-subtitle" class="text-sm sm:text-base text-slate-300 max-w-2xl leading-relaxed">
          Paste any <strong class="text-white">@handle</strong>, channel URL, or creator name to unlock live channel grades, 1&ndash;5 year growth trajectories, <strong class="text-white">2x+ viral outliers</strong>, SEO scores, and blended RPM earnings.
        </p>

        <form id="yt-search-form" class="pt-1 flex flex-col sm:flex-row gap-3">
          <input
            type="text"
            id="yt-query-input"
            value="<?= htmlspecialchars($initialQuery, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="e.g. @dgbhaktideep, @LifeBeyond51, @MrBeast, or channel URL"
            class="flex-1 rounded-2xl bg-[#070b14] border border-slate-700/80 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 px-5 py-3.5 sm:py-4 text-white placeholder-slate-500 text-sm sm:text-base outline-none transition"
            required
          >
          <button
            type="submit"
            id="yt-analyze-btn"
            class="px-7 py-3.5 sm:py-4 rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-bold text-sm sm:text-base shadow-lg shadow-indigo-600/25 transition flex items-center justify-center gap-2 shrink-0 cursor-pointer"
          >
            <span id="yt-analyze-btn-text">Deep Analyze</span>
            <span aria-hidden="true">&rarr;</span>
          </button>
        </form>

        <!-- Row 1: Platform-Aware Instant Sample Chips -->
        <div class="pt-1 space-y-3 text-xs">
          <div id="hero-samples-yt" class="flex flex-wrap items-center gap-2 text-slate-400">
            <span class="font-semibold text-slate-300 mr-0.5">Instant sample:</span>
            <button type="button" data-quick-query="@dgbhaktideep" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@dgbhaktideep</button>
            <button type="button" data-quick-query="@lifebeyond51" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@lifebeyond51</button>
            <button type="button" data-quick-query="@MrBeast" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@MrBeast</button>
            <button type="button" data-quick-query="@dhruvrathee" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@dhruvrathee</button>
          </div>

          <div id="hero-samples-ig" style="display: none;" class="flex flex-wrap items-center gap-2 text-slate-400">
            <span class="font-semibold text-slate-300 mr-0.5">Instagram sample:</span>
            <a href="/instagram/@dgbhaktideep" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition whitespace-nowrap">@dgbhaktideep</a>
            <a href="/instagram/@natgeo" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition whitespace-nowrap">@natgeo</a>
            <a href="/instagram/@mrbeast" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition whitespace-nowrap">@mrbeast</a>
            <a href="/instagram/@cristiano" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition whitespace-nowrap">@cristiano</a>
          </div>

          <!-- Row 2: Clearly Separated Documentation Link -->
          <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-slate-800/70">
            <a href="/methodology" class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-400 hover:text-indigo-300 transition">
              <span>How grades, RPM &amp; outlier scores are calculated &rarr;</span>
              <span class="underline underline-offset-2">View Methodology</span>
            </a>
            <div id="api-status-banner" class="text-slate-400"></div>
          </div>
        </div>
      </div>

      <!-- Right Column: Visual Intelligence Preview & Single-Line Capability Badges -->
      <div class="lg:col-span-5">
        <div class="rounded-2xl bg-slate-950/80 border border-slate-800/90 p-5 sm:p-6 shadow-xl space-y-4">
          <div class="flex items-center justify-between gap-2 border-b border-slate-800/80 pb-3">
            <div>
              <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-400 block">Intelligence Suite</span>
              <span class="text-sm sm:text-base font-extrabold text-white">Creator Growth &amp; AdSense Signals</span>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-bold whitespace-nowrap shrink-0">
              Real-Time
            </span>
          </div>

          <div class="grid grid-cols-1 gap-2.5">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-900/90 border border-slate-800 px-4 py-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-white">Median View Outlier Scanner</p>
                <p class="text-[11px] text-slate-400">Spots 2x&ndash;10x breakout videos without average skew</p>
              </div>
              <span class="px-2.5 py-1 rounded-md bg-indigo-500/15 text-indigo-300 text-[11px] font-bold whitespace-nowrap shrink-0">2x+ Ready</span>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-900/90 border border-slate-800 px-4 py-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-white">Long-Form &amp; Shorts RPM Model</p>
                <p class="text-[11px] text-slate-400">Weighted by format mix, niche &amp; country tier</p>
              </div>
              <span class="px-2.5 py-1 rounded-md bg-emerald-500/15 text-emerald-300 text-[11px] font-bold whitespace-nowrap shrink-0">Blended</span>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-900/90 border border-slate-800 px-4 py-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-white">1 / 3 / 5-Year Milestone Forecast</p>
                <p class="text-[11px] text-slate-400">Subscriber &amp; view trajectory + 1-click CSV export</p>
              </div>
              <span class="px-2.5 py-1 rounded-md bg-purple-500/15 text-purple-300 text-[11px] font-bold whitespace-nowrap shrink-0">CSV Export</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Live Results Container (Populated by app.js & footer.php) -->
  <div id="yt-results-container" class="hidden mt-6 space-y-6"></div>

  <!-- Popular YouTube Channels to Inspect -->
  <div class="mt-8 rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
      <div>
        <h2 class="text-xl font-bold text-white">Popular YouTube Channels to Inspect</h2>
        <p class="text-xs sm:text-sm text-slate-400 mt-0.5">Click any creator card to run a full live channel audit, outlier scan, and revenue model.</p>
      </div>
      <span class="px-3 py-1 rounded-lg bg-slate-950 border border-slate-800 text-xs font-semibold text-slate-300">1-Click Live Audit</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
      <button type="button" data-quick-query="@dgbhaktideep" class="text-left group rounded-2xl bg-slate-950/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 p-5 transition cursor-pointer">
        <div class="flex items-center justify-between text-[11px] font-semibold tracking-wider uppercase text-indigo-400 mb-2">
          <span>MARATHI BIOGRAPHY</span>
          <span class="text-slate-500 group-hover:text-indigo-400 transition">&#8599;</span>
        </div>
        <h3 class="text-base font-bold text-white group-hover:text-indigo-300 transition">Bhakti Deep</h3>
        <p class="text-xs text-slate-400 mt-1">@dgbhaktideep &bull; Cultural Storytelling</p>
      </button>

      <button type="button" data-quick-query="@TSeries" class="text-left group rounded-2xl bg-slate-950/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 p-5 transition cursor-pointer">
        <div class="flex items-center justify-between text-[11px] font-semibold tracking-wider uppercase text-indigo-400 mb-2">
          <span>MUSIC &amp; ENTERTAINMENT</span>
          <span class="text-slate-500 group-hover:text-indigo-400 transition">&#8599;</span>
        </div>
        <h3 class="text-base font-bold text-white group-hover:text-indigo-300 transition">T-Series</h3>
        <p class="text-xs text-slate-400 mt-1">@TSeries &bull; India Mega-Channel</p>
      </button>

      <button type="button" data-quick-query="@dhruvrathee" class="text-left group rounded-2xl bg-slate-950/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 p-5 transition cursor-pointer">
        <div class="flex items-center justify-between text-[11px] font-semibold tracking-wider uppercase text-indigo-400 mb-2">
          <span>EXPLAINERS &amp; AFFAIRS</span>
          <span class="text-slate-500 group-hover:text-indigo-400 transition">&#8599;</span>
        </div>
        <h3 class="text-base font-bold text-white group-hover:text-indigo-300 transition">Dhruv Rathee</h3>
        <p class="text-xs text-slate-400 mt-1">@dhruvrathee &bull; High-Engagement Long Form</p>
      </button>

      <button type="button" data-quick-query="@MrBeast" class="text-left group rounded-2xl bg-slate-950/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 p-5 transition cursor-pointer">
        <div class="flex items-center justify-between text-[11px] font-semibold tracking-wider uppercase text-indigo-400 mb-2">
          <span>GLOBAL BENCHMARK</span>
          <span class="text-slate-500 group-hover:text-indigo-400 transition">&#8599;</span>
        </div>
        <h3 class="text-base font-bold text-white group-hover:text-indigo-300 transition">MrBeast</h3>
        <p class="text-xs text-slate-400 mt-1">@MrBeast &bull; Global Scale &amp; Outliers</p>
      </button>

      <button type="button" data-quick-query="@OshoOriginalSpeech" class="text-left group rounded-2xl bg-slate-950/80 hover:bg-slate-800/80 border border-slate-800 hover:border-indigo-500/40 p-5 transition cursor-pointer">
        <div class="flex items-center justify-between text-[11px] font-semibold tracking-wider uppercase text-indigo-400 mb-2">
          <span>DISCOURSE &amp; PHILOSOPHY</span>
          <span class="text-slate-500 group-hover:text-indigo-400 transition">&#8599;</span>
        </div>
        <h3 class="text-base font-bold text-white group-hover:text-indigo-300 transition">OshoOriginalSpeech</h3>
        <p class="text-xs text-slate-400 mt-1">@OshoOriginalSpeech &bull; Deep-Dive Talks</p>
      </button>
    </div>
  </div>

  <!-- Server-Rendered SEO Guide Section -->
  <section class="mt-6 rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 text-slate-300 space-y-4 shadow-xl">
    <h2 class="text-xl sm:text-2xl font-bold text-white">How dginfotech.ai Audits YouTube Channels</h2>
    <p class="text-sm leading-relaxed text-slate-400">
      Every channel audit queries live upload statistics via the official YouTube Data API v3, evaluates recent uploads to compute a median view baseline, flags breakout outlier videos performing above 2x channel norms, and models 1-year, 3-year, and 5-year subscriber trajectories alongside estimated AdSense RPM ranges.
    </p>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 text-xs sm:text-sm">
      <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-5">
        <h3 class="font-bold text-white mb-1">1. Outlier Multiplier Detection</h3>
        <p class="text-slate-400">Compares individual video views against channel median performance rather than skewed averages so creators spot repeatable breakout topics.</p>
      </div>
      <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-5">
        <h3 class="font-bold text-white mb-1">2. Metadata &amp; Tag SEO Grading</h3>
        <p class="text-slate-400">Evaluates title character length, keyword tag coverage, and description depth to score search discoverability out of 100.</p>
      </div>
      <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-5">
        <h3 class="font-bold text-white mb-1">3. Multi-Year Growth &amp; RPM Modeling</h3>
        <p class="text-slate-400">Projects subscriber milestones and monthly AdSense earnings across regional and niche RPM tiers.</p>
      </div>
    </div>
  </section>

  <?php
  $faqItems = [
      [
          'q' => 'How does the dginfotech.ai YouTube Channel Audit calculate channel grades?',
          'a' => 'Our audit engine queries live subscriber counts, total views, and recent uploads via the official YouTube Data API v3. Channels are graded based on subscriber scale, median view consistency, engagement rate, and metadata SEO completeness.',
      ],
      [
          'q' => 'Can I audit any YouTube @handle or channel URL for free?',
          'a' => 'Yes. Paste any @handle (such as @dgbhaktideep or @dhruvrathee), full youtube.com channel URL, or creator name into the search bar to inspect recent upload performance, outlier multipliers, and estimated RPM earnings.',
      ],
      [
          'q' => 'Why does dginfotech.ai use median views instead of average views for outlier detection?',
          'a' => 'One viral hit can distort a channel’s simple average. Using the median of recent uploads establishes a realistic baseline so videos scoring 2x to 10x+ stand out accurately as true algorithmic outliers.',
      ],
  ];
  require_once __DIR__ . '/faq-section.php';
  ?>
</section>

<script>
  (function () {
    var mode = 'yt';
    var tabYt = document.getElementById('hero-tab-yt');
    var tabIg = document.getElementById('hero-tab-ig');
    var badgeText = document.getElementById('hero-api-badge-text');
    var heading = document.getElementById('hero-heading');
    var subtitle = document.getElementById('hero-subtitle');
    var input = document.getElementById('yt-query-input');
    var btn = document.getElementById('yt-analyze-btn');
    var btnText = document.getElementById('yt-analyze-btn-text');
    var form = document.getElementById('yt-search-form');
    var samplesYt = document.getElementById('hero-samples-yt');
    var samplesIg = document.getElementById('hero-samples-ig');

    function setHeroMode(nextMode) {
      mode = nextMode;
      if (mode === 'ig') {
        tabIg.style.background = 'linear-gradient(90deg, #db2777, #f59e0b)';
        tabIg.style.color = '#ffffff';
        tabIg.setAttribute('aria-selected', 'true');
        tabYt.style.background = 'transparent';
        tabYt.style.color = '#94a3b8';
        tabYt.setAttribute('aria-selected', 'false');
        if (badgeText) badgeText.textContent = 'Meta Graph API • Instagram Business Discovery';
        if (heading) heading.textContent = 'Instagram Creator & Reels Intelligence';
        if (subtitle) subtitle.innerHTML = 'Enter any public Instagram <strong class="text-white">@username</strong> to analyze engagement rate, median likes, <strong class="text-white">2x+ outlier Reels</strong>, estimated brand deal rates, and caption hooks.';
        if (input) input.placeholder = 'e.g. @dgbhaktideep, @natgeo, @mrbeast';
        if (btnText) btnText.textContent = 'Analyze Profile';
        if (btn) btn.style.backgroundImage = 'linear-gradient(90deg, #db2777, #f43f5e, #f59e0b)';
        if (samplesYt) samplesYt.style.display = 'none';
        if (samplesIg) samplesIg.style.display = 'flex';
      } else {
        tabYt.style.background = '#dc2626';
        tabYt.style.color = '#ffffff';
        tabYt.setAttribute('aria-selected', 'true');
        tabIg.style.background = 'transparent';
        tabIg.style.color = '#94a3b8';
        tabIg.setAttribute('aria-selected', 'false');
        if (badgeText) badgeText.textContent = 'YouTube Data API v3 • Live Engine';
        if (heading) heading.textContent = 'Deep YouTube Channel & Revenue Intelligence';
        if (subtitle) subtitle.innerHTML = 'Paste any <strong class="text-white">@handle</strong>, channel URL, or creator name to unlock live channel grades, 1&ndash;5 year growth trajectories, <strong class="text-white">2x+ viral outliers</strong>, SEO scores, and blended RPM earnings.';
        if (input) input.placeholder = 'e.g. @dgbhaktideep, @LifeBeyond51, @MrBeast, or channel URL';
        if (btnText) btnText.textContent = 'Deep Analyze';
        if (btn) btn.style.backgroundImage = '';
        if (samplesYt) samplesYt.style.display = 'flex';
        if (samplesIg) samplesIg.style.display = 'none';
      }
    }

    if (tabYt) tabYt.addEventListener('click', function () { setHeroMode('yt'); });
    if (tabIg) tabIg.addEventListener('click', function () { setHeroMode('ig'); });

    if (form) {
      form.addEventListener('submit', function (e) {
        if (mode === 'ig') {
          e.preventDefault();
          e.stopImmediatePropagation();
          var handle = (input.value || '').trim().replace(/^@+/, '').replace(/\s+/g, '');
          if (handle) {
            window.location.href = '/instagram/@' + encodeURIComponent(handle);
          }
        }
      }, true);
    }
  })();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
