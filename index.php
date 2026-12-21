<?php
// index.php — Single Unified Command Bar Hero, Dual-Tone Headings & Crisp Outlined SaaS Cards
require_once __DIR__ . '/header.php';
$initialQuery = trim((string)($_GET['q'] ?? ''));
?>

<style>
  /* Subtle SaaS Dot-Grid Canvas Behind Hero */
  .dg-hero-grid {
    background-image: radial-gradient(rgba(99, 102, 241, 0.16) 1px, transparent 1px);
    background-size: 22px 22px;
  }
  html.dark .dg-hero-grid {
    background-image: radial-gradient(rgba(148, 163, 184, 0.12) 1px, transparent 1px);
  }

  /* Dual-Tone Gradient Accent Text */
  .dg-grad-text {
    background: linear-gradient(110deg, #4f46e5 0%, #7c3aed 48%, #059669 100%);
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

  /* Crisp Defined Card Outlines (No Flat Invisible Boxes) */
  .dg-crisp-card {
    position: relative;
    border: 1.5px solid #cbd5e1 !important;
    box-shadow: 0 10px 28px -12px rgba(15, 23, 42, 0.10),
                0 2px 6px -2px rgba(15, 23, 42, 0.04) !important;
    transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1),
                border-color 0.25s ease,
                box-shadow 0.25s ease !important;
  }
  html.dark .dg-crisp-card {
    border: 1.5px solid #334155 !important;
    box-shadow: 0 16px 36px -14px rgba(0, 0, 0, 0.55) !important;
  }
  .dg-crisp-card:hover {
    transform: translateY(-4px) !important;
    border-color: #6366f1 !important;
    box-shadow: 0 20px 40px -14px rgba(79, 70, 229, 0.22),
                0 0 0 1px rgba(99, 102, 241, 0.15) !important;
  }

  /* Unified Command Bar Outline & Glow */
  .dg-cmd-shell {
    border: 1.5px solid #cbd5e1;
    box-shadow: 0 12px 32px -10px rgba(79, 70, 229, 0.14);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }
  .dg-cmd-shell:focus-within {
    border-color: #6366f1;
    box-shadow: 0 14px 36px -8px rgba(79, 70, 229, 0.28), 0 0 0 3px rgba(99, 102, 241, 0.14);
  }
  html.dark .dg-cmd-shell {
    border-color: #334155;
  }
</style>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-12">
  <!-- SINGLE UNIFIED HERO -->
  <div class="dg-hero-surface dg-hero-grid dg-crisp-card dg-fade-up relative overflow-hidden rounded-3xl bg-white dark:bg-[#0f172a] p-6 sm:p-10 lg:p-12">
    <div class="pointer-events-none absolute -top-28 -right-28 w-96 h-96 rounded-full bg-indigo-500/12 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-28 -left-28 w-80 h-80 rounded-full bg-emerald-500/10 blur-3xl"></div>

    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
      <!-- Left: One Headline + ONE Unified Command Bar -->
      <div class="lg:col-span-7 space-y-5">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-200 dark:border-indigo-500/30 text-indigo-700 dark:text-indigo-300 text-xs font-semibold">
          <span class="dg-pulse-dot w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
          <span>AI Search (GEO) &amp; Creator Intelligence Platform</span>
        </div>

        <h1 style="font-size: clamp(2.1rem, 3.8vw, 3.25rem); line-height: 1.14; letter-spacing: -0.03em;" class="dg-hero-title font-extrabold text-slate-900 dark:text-white">
          Audit Any Website or Channel <span class="dg-grad-text">in 60 Seconds.</span>
        </h1>

        <p class="dg-hero-copy text-sm sm:text-base text-slate-600 dark:text-slate-300 max-w-2xl leading-relaxed">
          Generate <strong class="text-slate-900 dark:text-white">white-label AI Search (GEO) PDF audits</strong> for ChatGPT &amp; Perplexity—or switch tabs to run free <strong class="text-slate-900 dark:text-white">YouTube &amp; Instagram</strong> revenue and outlier scans.
        </p>

        <!-- SINGLE UNIFIED COMMAND BAR (Eliminates Double Forms) -->
        <div class="dg-cmd-shell rounded-2xl bg-white dark:bg-[#070b14] p-2 space-y-2">
          <!-- Mode Switcher Tabs -->
          <div class="flex flex-wrap items-center gap-1.5 px-1 pt-0.5" role="tablist" aria-label="Select Audit Mode">
            <button type="button" id="cmd-tab-geo" role="tab" aria-selected="true" class="px-3 py-1.5 rounded-xl text-xs font-bold bg-indigo-600 text-white shadow-sm transition cursor-pointer inline-flex items-center gap-1.5">
              <span>&#127760;</span><span>GEO Audit</span>
            </button>
            <button type="button" id="cmd-tab-yt" role="tab" aria-selected="false" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer inline-flex items-center gap-1.5">
              <span class="text-red-500">&#9654;</span><span>YouTube</span>
            </button>
            <button type="button" id="cmd-tab-ig" role="tab" aria-selected="false" class="px-3 py-1.5 rounded-xl text-xs font-semibold text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer inline-flex items-center gap-1.5">
              <span class="text-pink-500">&#9678;</span><span>Instagram</span>
            </button>
          </div>

          <!-- Single Input + Glowing Submit Button -->
          <form id="yt-search-form" method="GET" action="/geo-audit" class="flex flex-col sm:flex-row gap-2">
            <input
              type="text"
              id="yt-query-input"
              name="url"
              value="<?= htmlspecialchars($initialQuery, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="Paste any website domain (e.g. clientdomain.com)"
              class="flex-1 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700/80 px-4 py-3.5 text-slate-900 dark:text-white placeholder-slate-400 text-sm sm:text-base outline-none"
              required
            >
            <button
              type="submit"
              id="yt-analyze-btn"
              class="dg-glow-btn px-7 py-3.5 rounded-xl bg-gradient-to-r from-indigo-600 via-violet-600 to-purple-600 text-white font-bold text-sm sm:text-base flex items-center justify-center gap-2 shrink-0 cursor-pointer"
            >
              <span id="yt-analyze-btn-text">Run Free GEO Audit</span>
              <span aria-hidden="true">&rarr;</span>
            </button>
          </form>
        </div>

        <!-- Quick Samples Matching Active Tab -->
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs pt-0.5">
          <div id="cmd-samples-geo" class="flex flex-wrap items-center gap-2 text-slate-500 dark:text-slate-400">
            <span class="font-semibold text-slate-700 dark:text-slate-300">Try sample:</span>
            <a href="/geo-audit?url=stripe.com" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium">stripe.com</a>
            <a href="/geo-audit?url=shopify.com" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium">shopify.com</a>
          </div>
          <div id="cmd-samples-yt" style="display:none;" class="flex flex-wrap items-center gap-2 text-slate-500 dark:text-slate-400">
            <span class="font-semibold text-slate-700 dark:text-slate-300">Try sample:</span>
            <button type="button" data-quick-query="@dgbhaktideep" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium cursor-pointer">@dgbhaktideep</button>
            <button type="button" data-quick-query="@MrBeast" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium cursor-pointer">@MrBeast</button>
            <button type="button" data-quick-query="@dhruvrathee" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium cursor-pointer">@dhruvrathee</button>
          </div>
          <div id="cmd-samples-ig" style="display:none;" class="flex flex-wrap items-center gap-2 text-slate-500 dark:text-slate-400">
            <span class="font-semibold text-slate-700 dark:text-slate-300">Try sample:</span>
            <a href="/instagram/@natgeo" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium">@natgeo</a>
            <a href="/instagram/@mrbeast" class="dg-outline-btn px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 font-medium">@mrbeast</a>
          </div>

          <a href="/pricing" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold">Agency Plans ($79/mo) &rarr;</a>
        </div>
        <div id="api-status-banner" class="text-xs text-slate-500 dark:text-slate-400"></div>
      </div>

      <!-- Right: Crisp Outlined Interactive Deliverable Preview -->
      <div class="lg:col-span-5 dg-delay-1 dg-fade-up">
        <div class="dg-crisp-card rounded-2xl bg-slate-50 dark:bg-slate-950/90 p-5 sm:p-6 space-y-4">
          <div class="flex items-center justify-between gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
            <div>
              <span class="text-[10px] font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400 block">Interactive Preview</span>
              <span class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">Client-Ready Deliverable</span>
            </div>
            <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold shrink-0">White-Label</span>
          </div>

          <div class="grid grid-cols-3 gap-1.5 p-1 rounded-xl bg-slate-200/70 dark:bg-slate-900 border border-slate-300/70 dark:border-slate-800" role="tablist">
            <button type="button" data-preview-tab="score" class="dg-prev-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer bg-white dark:bg-indigo-600 text-slate-900 dark:text-white shadow-sm">01 Score</button>
            <button type="button" data-preview-tab="schema" class="dg-prev-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-600 dark:text-slate-400">02 Schema</button>
            <button type="button" data-preview-tab="pdf" class="dg-prev-tab px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer text-slate-600 dark:text-slate-400">03 PDF</button>
          </div>

          <div data-preview-panel="score" class="space-y-3">
            <div class="flex items-center justify-between rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-3.5 shadow-sm">
              <div>
                <p class="text-xs font-bold text-slate-900 dark:text-white">AI Citation Readiness</p>
                <p class="text-[11px] text-slate-500 dark:text-slate-400">ChatGPT, Perplexity &amp; AI Overviews</p>
              </div>
              <span class="px-3 py-1 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-sm font-extrabold">92/100</span>
            </div>
            <div class="space-y-1.5 px-1">
              <div class="flex justify-between text-[11px] font-semibold text-slate-600 dark:text-slate-400"><span>Entity &amp; FAQ Schema</span><span class="text-emerald-600 dark:text-emerald-400">Strong</span></div>
              <div class="h-2.5 rounded-full bg-slate-200 dark:bg-slate-800 overflow-hidden"><div class="h-full w-[92%] rounded-full bg-gradient-to-r from-indigo-500 via-violet-500 to-emerald-500"></div></div>
            </div>
          </div>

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

          <div data-preview-panel="pdf" style="display:none;">
            <div class="rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-500/30 p-4 flex items-center justify-between gap-3">
              <div>
                <p class="text-xs font-bold text-slate-900 dark:text-white">YourAgency_GEO_Audit.pdf</p>
                <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-0.5">Your logo, colors &amp; email — zero watermark.</p>
              </div>
              <span class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-bold shrink-0">Ready</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Live YouTube Results Container -->
  <div id="yt-results-container" class="hidden mt-6 space-y-6"></div>

  <!-- Popular YouTube Channels (Dual-Tone Heading + Crisp Outlined Cards) -->
  <div class="mt-10">
    <div class="flex flex-wrap items-end justify-between gap-3 mb-5 px-1">
      <div>
        <span class="text-[11px] font-bold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">1-Click Live Telemetry</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white mt-0.5">
          Popular Channels <span class="dg-grad-text">to Inspect</span>
        </h2>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">Click any creator card to run a live channel audit, outlier scan, and revenue model.</p>
      </div>
      <a href="/kit.php?handle=@lifebeyond51" class="dg-outline-btn px-4 py-2 rounded-xl bg-white dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs font-bold text-slate-800 dark:text-slate-200 shadow-sm">
        Try Live Media Kit &rarr;
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
      <?php
      $featuredCreators = [
          ['handle' => '@dgbhaktideep', 'tag' => 'MARATHI BIOGRAPHY', 'name' => 'Bhakti Deep', 'sub' => '@dgbhaktideep • Cultural Storytelling'],
          ['handle' => '@TSeries', 'tag' => 'MUSIC & ENTERTAINMENT', 'name' => 'T-Series', 'sub' => '@TSeries • India Mega-Channel'],
          ['handle' => '@dhruvrathee', 'tag' => 'EXPLAINERS & AFFAIRS', 'name' => 'Dhruv Rathee', 'sub' => '@dhruvrathee • High-Engagement'],
          ['handle' => '@MrBeast', 'tag' => 'GLOBAL BENCHMARK', 'name' => 'MrBeast', 'sub' => '@MrBeast • Global Scale'],
          ['handle' => '@OshoOriginalSpeech', 'tag' => 'DISCOURSE & PHILOSOPHY', 'name' => 'OshoOriginalSpeech', 'sub' => '@OshoOriginalSpeech • Deep-Dive Talks'],
      ];
      foreach ($featuredCreators as $fc): ?>
        <button type="button" data-quick-query="<?= htmlspecialchars($fc['handle'], ENT_QUOTES, 'UTF-8') ?>" class="dg-crisp-card text-left group rounded-2xl bg-white dark:bg-slate-900/90 p-5 cursor-pointer">
          <div class="flex items-center justify-between text-[10px] font-bold tracking-wider uppercase text-indigo-600 dark:text-indigo-400 mb-2">
            <span><?= htmlspecialchars($fc['tag'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="text-slate-400 group-hover:text-indigo-600 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition">&#8599;</span>
          </div>
          <h3 class="text-base font-extrabold text-slate-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-300 transition"><?= htmlspecialchars($fc['name'], ENT_QUOTES, 'UTF-8') ?></h3>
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
    // Interactive Preview Card Tabs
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
          t.classList.toggle('text-slate-600', !active);
        });
        pPanels.forEach(function (p) {
          p.style.display = p.getAttribute('data-preview-panel') === target ? 'block' : 'none';
        });
      });
    });

    // Single Unified Command Bar Mode Switcher
    var mode = 'geo';
    var tGeo = document.getElementById('cmd-tab-geo');
    var tYt  = document.getElementById('cmd-tab-yt');
    var tIg  = document.getElementById('cmd-tab-ig');
    var form = document.getElementById('yt-search-form');
    var input = document.getElementById('yt-query-input');
    var btn = document.getElementById('yt-analyze-btn');
    var btnText = document.getElementById('yt-analyze-btn-text');
    var sGeo = document.getElementById('cmd-samples-geo');
    var sYt  = document.getElementById('cmd-samples-yt');
    var sIg  = document.getElementById('cmd-samples-ig');

    function setTabStyle(el, active, activeBg) {
      if (!el) return;
      el.setAttribute('aria-selected', String(active));
      el.style.background = active ? activeBg : 'transparent';
      el.style.color = active ? '#ffffff' : '';
      el.classList.toggle('shadow-sm', active);
    }

    function setMode(next) {
      mode = next;
      setTabStyle(tGeo, mode === 'geo', '#4f46e5');
      setTabStyle(tYt,  mode === 'yt',  '#dc2626');
      setTabStyle(tIg,  mode === 'ig',  'linear-gradient(90deg,#db2777,#f59e0b)');
      if (sGeo) sGeo.style.display = mode === 'geo' ? 'flex' : 'none';
      if (sYt)  sYt.style.display  = mode === 'yt'  ? 'flex' : 'none';
      if (sIg)  sIg.style.display  = mode === 'ig'  ? 'flex' : 'none';

      if (mode === 'geo') {
        form.setAttribute('action', '/geo-audit');
        input.setAttribute('name', 'url');
        input.placeholder = 'Paste any website domain (e.g. clientdomain.com)';
        btnText.textContent = 'Run Free GEO Audit';
        btn.style.backgroundImage = 'linear-gradient(90deg,#4f46e5,#7c3aed,#9333ea)';
      } else if (mode === 'yt') {
        form.removeAttribute('action');
        input.setAttribute('name', 'q');
        input.placeholder = 'e.g. @dgbhaktideep, @MrBeast, or YouTube channel URL';
        btnText.textContent = 'Deep Analyze';
        btn.style.backgroundImage = 'linear-gradient(90deg,#dc2626,#e11d48)';
      } else {
        form.removeAttribute('action');
        input.setAttribute('name', 'ig');
        input.placeholder = 'e.g. @natgeo, @mrbeast, or Instagram handle';
        btnText.textContent = 'Analyze Profile';
        btn.style.backgroundImage = 'linear-gradient(90deg,#db2777,#f43f5e,#f59e0b)';
      }
    }

    if (tGeo) tGeo.addEventListener('click', function () { setMode('geo'); });
    if (tYt)  tYt.addEventListener('click', function () { setMode('yt'); });
    if (tIg)  tIg.addEventListener('click', function () { setMode('ig'); });

    // Auto-switch to YouTube tab if user came with ?q= or clicked a creator card
    if (input && input.value.trim().startsWith('@')) setMode('yt');
    document.querySelectorAll('[data-quick-query]').forEach(function (el) {
      el.addEventListener('click', function () { setMode('yt'); });
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        if (mode === 'geo') {
          e.stopImmediatePropagation();
          var urlVal = (input.value || '').trim();
          if (urlVal) {
            e.preventDefault();
            window.location.href = '/geo-audit?url=' + encodeURIComponent(urlVal);
          }
        } else if (mode === 'ig') {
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
