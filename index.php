<?php
// index.php — Modern Light-First SaaS Hero with Interactive Preview Card & Rich Animated Cards
require_once __DIR__ . '/header.php';
$initialQuery = trim((string)($_GET['q'] ?? ''));
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-10">
  <!-- Modern Two-Column Hero -->
  <div class="dg-hero-surface dg-fade-up relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-[#0f172a] to-indigo-950/60 border border-slate-800/90 p-6 sm:p-10 lg:p-12 shadow-2xl">
    <!-- Subtle Ambient Glow Blobs -->
    <div class="pointer-events-none absolute -top-24 -right-24 w-80 h-80 rounded-full bg-indigo-500/15 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-24 -left-24 w-72 h-72 rounded-full bg-emerald-500/10 blur-3xl"></div>

    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
      <!-- Left Column -->
      <div class="lg:col-span-7 space-y-5">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-indigo-500/10 border border-indigo-500/25 text-indigo-600 dark:text-indigo-300 text-xs font-semibold">
          <span class="dg-pulse-dot w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
          <span>For SEO Freelancers &amp; Web Design Agencies</span>
        </div>

        <h1 style="font-size: clamp(2rem, 3.6vw, 3.1rem); line-height: 1.16; letter-spacing: -0.03em;" class="dg-hero-title font-extrabold text-white">
          White-Label AI Search (GEO) Audits in 60 Seconds
        </h1>

        <p class="dg-hero-copy text-sm sm:text-base text-slate-300 max-w-2xl leading-relaxed">
          Help your clients get cited by <strong class="text-white">ChatGPT, Perplexity &amp; Google AI Overviews</strong>. Paste any client domain to generate a branded PDF audit, copy-paste <strong class="text-white">JSON-LD schema fixes</strong>, and ready-to-send pitch points—with <strong class="text-white">your agency logo</strong> on top.
        </p>

        <form method="GET" action="/geo-audit" class="pt-1 flex flex-col sm:flex-row gap-3">
          <input
            type="text"
            name="url"
            placeholder="Enter a client website (e.g. clientdomain.com)"
            class="flex-1 rounded-2xl bg-slate-50 dark:bg-[#070b14] border border-slate-300 dark:border-slate-700/80 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/25 px-5 py-3.5 sm:py-4 text-slate-900 dark:text-white placeholder-slate-400 text-sm sm:text-base outline-none transition shadow-sm"
            required
          >
          <button
            type="submit"
            class="dg-glow-btn px-7 py-3.5 sm:py-4 rounded-2xl bg-gradient-to-r from-indigo-600 via-violet-600 to-purple-600 text-white font-bold text-sm sm:text-base flex items-center justify-center gap-2 shrink-0 cursor-pointer"
          >
            <span>Run Free GEO Audit</span>
            <span aria-hidden="true">&rarr;</span>
          </button>
        </form>

        <div class="pt-1 flex flex-wrap items-center gap-3 text-xs">
          <a href="/pricing" class="dg-outline-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-800 dark:text-slate-200 font-semibold shadow-sm">
            <span>View Agency Plans ($79/mo) &rarr;</span>
          </a>
          <a href="/geo-audit" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold underline-offset-4 transition">
            Configure White-Label Logo &amp; PDF Export
          </a>
        </div>
      </div>

      <!-- Right Column: Interactive Showcase Preview Card -->
      <div class="lg:col-span-5 dg-delay-1 dg-fade-up">
        <div class="dg-rich-card rounded-2xl bg-white dark:bg-slate-950/90 border border-slate-200 dark:border-slate-800 p-5 sm:p-6 shadow-xl space-y-4">
          <div class="flex items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-800/80 pb-3">
            <div>
              <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 block">Interactive Preview</span>
              <span class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Client-Ready Deliverable</span>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-600 dark:text-emerald-300 text-[11px] font-bold whitespace-nowrap shrink-0">
              White-Label
            </span>
          </div>

          <!-- Interactive Tabs -->
          <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800" role="tablist">
            <button type="button" data-preview-tab="score" class="dg-prev-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer bg-white dark:bg-indigo-600 text-slate-900 dark:text-white shadow-sm">01 Score</button>
            <button type="button" data-preview-tab="schema" class="dg-prev-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-500 dark:text-slate-400">02 Schema</button>
            <button type="button" data-preview-tab="pdf" class="dg-prev-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-500 dark:text-slate-400">03 PDF</button>
          </div>

          <!-- Preview Panel 1: Score -->
          <div data-preview-panel="score" class="space-y-3">
            <div class="flex items-center justify-between rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-3.5">
              <div>
                <p class="text-xs font-bold text-slate-900 dark:text-white">AI Citation Readiness</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">ChatGPT, Perplexity &amp; Google AI Overviews</p>
              </div>
              <span class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 text-sm font-extrabold">92/100</span>
            </div>
            <div class="space-y-2 px-1">
              <div class="flex justify-between text-[11px] font-semibold text-slate-600 dark:text-slate-400"><span>Entity &amp; FAQ Schema</span><span class="text-emerald-600 dark:text-emerald-400">Strong</span></div>
              <div class="h-2 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden"><div class="h-full w-[92%] rounded-full bg-gradient-to-r from-indigo-500 to-emerald-500"></div></div>
            </div>
          </div>

          <!-- Preview Panel 2: Schema -->
          <div data-preview-panel="schema" style="display:none;">
            <pre class="rounded-xl bg-slate-950 border border-slate-800 p-3.5 text-[11px] font-mono text-emerald-300 overflow-x-auto leading-relaxed">{
  "@context": "https://schema.org",
  "@type": "FAQPage",
  "mainEntity": [{
    "@type": "Question",
    "name": "How fast is the audit?"
  }]
}</pre>
          </div>

          <!-- Preview Panel 3: PDF -->
          <div data-preview-panel="pdf" style="display:none;" class="space-y-2.5">
            <div class="rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-500/30 p-4 flex items-center justify-between gap-3">
              <div>
                <p class="text-xs font-bold text-slate-900 dark:text-white">YourAgency_GEO_Audit.pdf</p>
                <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">Your logo, colors &amp; contact email — zero dginfotech.ai watermark.</p>
              </div>
              <span class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-bold shrink-0">Ready</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Secondary Free Creator Tools Card -->
  <div class="dg-rich-card dg-delay-2 dg-fade-up mt-8 rounded-3xl bg-white dark:bg-slate-900/75 border border-slate-200 dark:border-slate-800/90 p-6 sm:p-8 shadow-lg space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 block">Free Creator Tools</span>
        <h2 id="hero-heading" class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white">
          Deep YouTube Channel &amp; Revenue Intelligence
        </h2>
        <p id="hero-subtitle" class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
          Paste any <strong class="text-slate-900 dark:text-white">@handle</strong>, channel URL, or creator name for live grades, <strong class="text-slate-900 dark:text-white">2x+ viral outliers</strong>, and blended RPM earnings.
        </p>
      </div>

      <div class="inline-flex p-1 rounded-2xl bg-slate-100 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-800 shrink-0" role="tablist" aria-label="Select Creator Platform">
        <button type="button" id="hero-tab-yt" role="tab" aria-selected="true" style="padding: 6px 14px; border-radius: 12px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; background: #dc2626; color: #ffffff; white-space: nowrap;" class="transition cursor-pointer">
          <span>&#9654;</span><span>YouTube</span>
        </button>
        <button type="button" id="hero-tab-ig" role="tab" aria-selected="false" style="padding: 6px 14px; border-radius: 12px; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px; background: transparent; color: #64748b; white-space: nowrap;" class="transition cursor-pointer">
          <span>&#9678;</span><span>Instagram</span>
        </button>
      </div>
    </div>

    <form id="yt-search-form" class="pt-1 flex flex-col sm:flex-row gap-3">
      <input
        type="text"
        id="yt-query-input"
        value="<?= htmlspecialchars($initialQuery, ENT_QUOTES, 'UTF-8') ?>"
        placeholder="e.g. @dgbhaktideep, @LifeBeyond51, @MrBeast, or channel URL"
        class="flex-1 rounded-2xl bg-slate-50 dark:bg-[#070b14] border border-slate-300 dark:border-slate-700/80 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/25 px-5 py-3.5 text-slate-900 dark:text-white placeholder-slate-400 text-sm outline-none transition"
        required
      >
      <button type="submit" id="yt-analyze-btn" class="dg-outline-btn px-6 py-3.5 rounded-2xl bg-slate-900 hover:bg-indigo-600 text-white font-bold text-sm transition flex items-center justify-center gap-2 shrink-0 cursor-pointer shadow-sm">
        <span id="yt-analyze-btn-text">Deep Analyze</span>
        <span aria-hidden="true">&rarr;</span>
      </button>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
      <div id="hero-samples-yt" class="flex flex-wrap items-center gap-2 text-slate-500 dark:text-slate-400">
        <span class="font-semibold text-slate-700 dark:text-slate-300 mr-0.5">Instant sample:</span>
        <button type="button" data-quick-query="@dgbhaktideep" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium cursor-pointer whitespace-nowrap">@dgbhaktideep</button>
        <button type="button" data-quick-query="@lifebeyond51" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium cursor-pointer whitespace-nowrap">@lifebeyond51</button>
        <button type="button" data-quick-query="@MrBeast" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium cursor-pointer whitespace-nowrap">@MrBeast</button>
        <button type="button" data-quick-query="@dhruvrathee" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium cursor-pointer whitespace-nowrap">@dhruvrathee</button>
      </div>

      <div id="hero-samples-ig" style="display: none;" class="flex flex-wrap items-center gap-2 text-slate-500 dark:text-slate-400">
        <span class="font-semibold text-slate-700 dark:text-slate-300 mr-0.5">Instagram sample:</span>
        <a href="/instagram/@dgbhaktideep" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium whitespace-nowrap">@dgbhaktideep</a>
        <a href="/instagram/@natgeo" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium whitespace-nowrap">@natgeo</a>
        <a href="/instagram/@mrbeast" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium whitespace-nowrap">@mrbeast</a>
        <a href="/instagram/@cristiano" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/80 text-slate-700 dark:text-slate-200 font-medium whitespace-nowrap">@cristiano</a>
      </div>

      <a href="/kit.php?handle=@lifebeyond51" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold transition">Try Live Media Kit &rarr;</a>
    </div>
    <div id="api-status-banner" class="text-xs text-slate-500 dark:text-slate-400"></div>
  </div>

  <!-- Live Results Container -->
  <div id="yt-results-container" class="hidden mt-6 space-y-6"></div>

  <!-- Popular YouTube Channels (Rich Animated Cards) -->
  <div class="mt-8 rounded-3xl bg-white dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 p-6 sm:p-8 shadow-lg">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
      <div>
        <h2 class="text-xl font-bold text-slate-900 dark:text-white">Popular YouTube Channels to Inspect</h2>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-0.5">Click any creator card to run a full live channel audit, outlier scan, and revenue model.</p>
      </div>
      <span class="px-3 py-1 rounded-full bg-indigo-50 dark:bg-slate-950 border border-indigo-200 dark:border-slate-800 text-xs font-semibold text-indigo-600 dark:text-slate-300">1-Click Live Audit</span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
      <?php
      $featuredCreators = [
          ['handle' => '@dgbhaktideep', 'tag' => 'MARATHI BIOGRAPHY', 'name' => 'Bhakti Deep', 'sub' => '@dgbhaktideep • Cultural Storytelling'],
          ['handle' => '@TSeries', 'tag' => 'MUSIC & ENTERTAINMENT', 'name' => 'T-Series', 'sub' => '@TSeries • India Mega-Channel'],
          ['handle' => '@dhruvrathee', 'tag' => 'EXPLAINERS & AFFAIRS', 'name' => 'Dhruv Rathee', 'sub' => '@dhruvrathee • High-Engagement Long Form'],
          ['handle' => '@MrBeast', 'tag' => 'GLOBAL BENCHMARK', 'name' => 'MrBeast', 'sub' => '@MrBeast • Global Scale & Outliers'],
          ['handle' => '@OshoOriginalSpeech', 'tag' => 'DISCOURSE & PHILOSOPHY', 'name' => 'OshoOriginalSpeech', 'sub' => '@OshoOriginalSpeech • Deep-Dive Talks'],
      ];
      foreach ($featuredCreators as $fc): ?>
        <button type="button" data-quick-query="<?= htmlspecialchars($fc['handle'], ENT_QUOTES, 'UTF-8') ?>" class="dg-rich-card text-left group rounded-2xl bg-slate-50 dark:bg-slate-950/80 border border-slate-200 dark:border-slate-800 p-5 cursor-pointer">
          <div class="flex items-center justify-between text-[10px] font-bold tracking-wider uppercase text-indigo-600 dark:text-indigo-400 mb-2">
            <span><?= htmlspecialchars($fc['tag'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="text-slate-400 group-hover:text-indigo-500 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition">&#8599;</span>
          </div>
          <h3 class="text-base font-bold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition"><?= htmlspecialchars($fc['name'], ENT_QUOTES, 'UTF-8') ?></h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-1"><?= htmlspecialchars($fc['sub'], ENT_QUOTES, 'UTF-8') ?></p>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <?php
  $faqItems = [
      [
          'q' => 'What is a White-Label AI Search (GEO) Audit?',
          'a' => 'A GEO (Generative Engine Optimization) audit checks how well a website is structured to be cited by ChatGPT, Perplexity, and Google AI Overviews. White-label mode replaces dginfotech.ai branding with your agency logo, name, and email before exporting the PDF.',
      ],
      [
          'q' => 'Can I still audit YouTube channels and Instagram profiles for free?',
          'a' => 'Yes. All YouTube channel audits, viral outlier detection, RPM estimators, Instagram profile audits, and shareable media kits remain free to use.',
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
    // Interactive Hero Preview Tabs
    var pTabs = document.querySelectorAll('[data-preview-tab]');
    var pPanels = document.querySelectorAll('[data-preview-panel]');
    pTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var target = tab.getAttribute('data-preview-tab');
        pTabs.forEach(function (t) {
          var active = t === tab;
          t.classList.toggle('bg-white', active);
          t.classList.toggle('dark:bg-indigo-600', active);
          t.classList.toggle('text-slate-900', active);
          t.classList.toggle('dark:text-white', active);
          t.classList.toggle('shadow-sm', active);
          t.classList.toggle('text-slate-500', !active);
        });
        pPanels.forEach(function (p) {
          p.style.display = p.getAttribute('data-preview-panel') === target ? 'block' : 'none';
        });
      });
    });

    // Creator Tools Platform Toggle
    var mode = 'yt';
    var tabYt = document.getElementById('hero-tab-yt');
    var tabIg = document.getElementById('hero-tab-ig');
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
        tabYt.style.background = 'transparent';
        tabYt.style.color = '#64748b';
        if (heading) heading.textContent = 'Instagram Creator & Reels Intelligence';
        if (subtitle) subtitle.innerHTML = 'Enter any public Instagram <strong>@username</strong> to analyze engagement rate, median likes, and <strong>2x+ outlier Reels</strong>.';
        if (input) input.placeholder = 'e.g. @dgbhaktideep, @natgeo, @mrbeast';
        if (btnText) btnText.textContent = 'Analyze Profile';
        if (btn) btn.style.backgroundImage = 'linear-gradient(90deg, #db2777, #f43f5e, #f59e0b)';
        if (samplesYt) samplesYt.style.display = 'none';
        if (samplesIg) samplesIg.style.display = 'flex';
      } else {
        tabYt.style.background = '#dc2626';
        tabYt.style.color = '#ffffff';
        tabIg.style.background = 'transparent';
        tabIg.style.color = '#64748b';
        if (heading) heading.textContent = 'Deep YouTube Channel & Revenue Intelligence';
        if (subtitle) subtitle.innerHTML = 'Paste any <strong>@handle</strong>, channel URL, or creator name for live grades, <strong>2x+ viral outliers</strong>, and blended RPM earnings.';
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
          if (handle) window.location.href = '/instagram/@' + encodeURIComponent(handle);
        }
      }, true);
    }
  })();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
