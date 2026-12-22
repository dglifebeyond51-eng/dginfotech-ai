<?php
// index.php — Focused, Tight, Fluid SaaS Homepage (Zero Clutter, Clear Single CTA)
require_once __DIR__ . '/header.php';
$initialQuery = trim((string)($_GET['q'] ?? ''));
?>

<style>
  /* Tight, Fluid Layout — adapts cleanly to every screen without huge empty gaps */
  .dg-home-wrap {
    width: min(100%, 78rem);
    margin-inline: auto;
    padding-block: clamp(0.75rem, 2vw, 1.5rem) clamp(1.25rem, 3vw, 2.25rem);
    padding-inline: clamp(0.75rem, 2.5vw, 1.5rem);
    display: flex;
    flex-direction: column;
    gap: clamp(1rem, 2vw, 1.5rem);
  }
  .dg-hero-focus {
    text-align: center;
    padding-block: clamp(1.25rem, 3.5vw, 2.75rem) clamp(1rem, 2.5vw, 2rem);
    padding-inline: clamp(1rem, 3vw, 2rem);
    border-radius: clamp(1rem, 2vw, 1.5rem);
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    box-shadow: 0 0.75rem 2rem -1.25rem rgba(15, 23, 42, 0.16);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: clamp(0.65rem, 1.4vw, 0.95rem);
  }
  .dg-hero-h1 {
    font-size: clamp(1.75rem, 3.8vw, 2.9rem);
    line-height: 1.12;
    letter-spacing: -0.03em;
    font-weight: 900;
    margin: 0;
    color: var(--dg-text);
    max-width: 22ch;
  }
  .dg-hero-sub {
    font-size: clamp(0.88rem, 1.3vw, 1rem);
    line-height: 1.5;
    color: var(--dg-text-muted);
    margin: 0;
    max-width: 52ch;
  }
  .dg-cmd-shell {
    width: min(100%, 44rem);
    margin-top: clamp(0.25rem, 1vw, 0.5rem);
    background: var(--dg-surface-2);
    border: 1px solid var(--dg-border);
    border-radius: 1rem;
    padding: clamp(0.45rem, 1vw, 0.6rem);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
  .dg-cmd-tabs {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 0.35rem;
  }
  .dg-cmd-form {
    display: flex;
    flex-wrap: wrap;
    gap: 0.45rem;
    margin: 0;
  }
  .dg-cmd-input {
    flex: 1 1 14rem;
    min-width: 0;
    padding: 0.72em 0.95em;
    font-size: clamp(0.85rem, 1.15vw, 0.95rem);
    border-radius: 0.75rem;
  }
  .dg-cmd-btn {
    flex: 0 1 auto;
    padding: 0.72em 1.35em;
    border-radius: 0.75rem;
    font-size: clamp(0.85rem, 1.15vw, 0.92rem);
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
  }
  .dg-aff-strip {
    border-radius: 1.15rem;
    background: linear-gradient(135deg, rgba(79,70,229,0.08) 0%, rgba(16,185,129,0.05) 100%), var(--dg-surface);
    border: 1px solid rgba(99,102,241,0.22);
    padding: clamp(1rem, 2vw, 1.35rem) clamp(1.1rem, 2.4vw, 1.6rem);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: clamp(0.75rem, 1.8vw, 1.25rem);
  }
  .dg-chan-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 12.5rem), 1fr));
    gap: clamp(0.6rem, 1.2vw, 0.85rem);
  }
  .dg-chan-card {
    text-align: left;
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    border-radius: 0.9rem;
    padding: clamp(0.75rem, 1.4vw, 0.95rem);
    cursor: pointer;
    transition: transform 0.15s ease, border-color 0.15s ease;
    display: flex;
    align-items: center;
    gap: 0.7rem;
    min-width: 0;
  }
  .dg-chan-card:hover {
    transform: translateY(-0.1rem);
    border-color: rgba(99,102,241,0.5);
  }
  .dg-chan-avatar {
    width: 2.1rem;
    height: 2.1rem;
    border-radius: 0.6rem;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    font-size: 0.72rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }

  /* v2.2.165: 2-Column Hero + Dynamic Geo-Matched Creator Collage */
  .dg-hero-split {
    display: grid;
    grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
    align-items: center;
    gap: clamp(1.25rem, 3vw, 2.5rem);
    text-align: left;
  }
  .dg-hero-split .dg-hero-left {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: clamp(0.65rem, 1.4vw, 0.95rem);
  }
  .dg-hero-split .dg-cmd-tabs { justify-content: flex-start; }
  .dg-hero-collage {
    position: relative;
    min-height: clamp(19rem, 30vw, 25rem);
    width: 100%;
    border-radius: 1.25rem;
    background-image:
      linear-gradient(to right, rgba(148, 163, 184, 0.14) 1px, transparent 1px),
      linear-gradient(to bottom, rgba(148, 163, 184, 0.14) 1px, transparent 1px);
    background-size: 3rem 3rem;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .dg-hc-center-badge {
    position: absolute;
    z-index: 30;
    width: clamp(3.4rem, 4.6vw, 4.4rem);
    height: clamp(3.4rem, 4.6vw, 4.4rem);
    border-radius: 999rem;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    font-weight: 900;
    font-size: clamp(1.05rem, 1.4vw, 1.35rem);
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 12px 28px -6px rgba(79, 70, 229, 0.55);
    border: 3px solid var(--dg-surface, #fff);
  }
  .dg-hc-cards {
    position: relative;
    width: 100%;
    height: 100%;
    min-height: clamp(19rem, 30vw, 25rem);
  }
  .dg-hc-card {
    position: absolute;
    width: clamp(7rem, 31%, 10.75rem);
    text-decoration: none;
    transition: transform 0.2s ease;
  }
  .dg-hc-card:hover { transform: translateY(-0.25rem) scale(1.04); z-index: 40; }
  .dg-hc-thumb {
    width: 100%;
    aspect-ratio: 4 / 3;
    object-fit: cover;
    border-radius: 0.85rem;
    display: block;
    box-shadow: 0 12px 24px -10px rgba(15, 23, 42, 0.35);
    border: 2px solid var(--dg-surface, #fff);
  }
  .dg-hc-pill {
    position: relative;
    margin: -1.1rem 0 0 -0.45rem;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.3rem 0.6rem 0.3rem 0.35rem;
    border-radius: 0.65rem;
    background: var(--dg-surface, #ffffff);
    border: 1px solid var(--dg-border, #e2e8f0);
    box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.2);
    max-width: 11.5rem;
  }
  .dg-hc-avatar {
    width: 1.6rem;
    height: 1.6rem;
    border-radius: 999rem;
    object-fit: cover;
    flex-shrink: 0;
  }
  .dg-hc-handle {
    font-size: 0.7rem;
    font-weight: 800;
    color: var(--dg-text, #0f172a);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .dg-hc-subs {
    font-size: 0.62rem;
    color: var(--dg-text-muted, #64748b);
    white-space: nowrap;
  }
  .dg-hc-pos-0 { top: 7%;    left: 10%;  z-index: 12; }
  .dg-hc-pos-1 { top: 3%;    right: 5%;  z-index: 11; }
  .dg-hc-pos-2 { bottom: 16%; left: 2%;  z-index: 13; }
  .dg-hc-pos-3 { bottom: 3%; left: 33%;  z-index: 14; }
  .dg-hc-pos-4 { bottom: 14%; right: 3%; z-index: 12; }
  @media (max-width: 900px) {
    .dg-hero-split { grid-template-columns: 1fr; text-align: center; }
    .dg-hero-split .dg-hero-left { align-items: center; }
    .dg-hero-split .dg-cmd-tabs { justify-content: center; }
  }


  /* v2.2.167: Executive SaaS Mode-Aware Hero Collage */
  .dg-hc-mini-geo {
    width: 100%;
    padding: 0.7rem 0.75rem;
    border-radius: 0.9rem;
    background: var(--dg-surface, #ffffff);
    border: 1px solid var(--dg-border, #e2e8f0);
    box-shadow: 0 12px 26px -12px rgba(15, 23, 42, 0.22);
    display: flex;
    flex-direction: column;
    gap: 0.45rem;
  }
  .dg-hc-score-ring {
    width: 2.3rem;
    height: 2.3rem;
    border-radius: 999rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.78rem;
    font-weight: 900;
    color: #059669;
    background: rgba(16, 185, 129, 0.12);
    border: 2px solid #10b981;
    flex-shrink: 0;
  }
  .dg-hc-tag-row {
    display: flex;
    flex-wrap: wrap;
    gap: 0.25rem;
  }
  .dg-hc-tag {
    font-size: 0.6rem;
    font-weight: 700;
    padding: 0.15rem 0.42rem;
    border-radius: 999rem;
    background: rgba(79, 70, 229, 0.09);
    color: #4f46e5;
  }
  .dg-hc-mini-ig {
    width: 100%;
    padding: 0.75rem;
    border-radius: 0.95rem;
    background: var(--dg-surface, #ffffff);
    border: 1px solid var(--dg-border, #e2e8f0);
    box-shadow: 0 14px 28px -12px rgba(219, 39, 119, 0.22);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
  }
  .dg-hc-ig-ring {
    width: 2.4rem;
    height: 2.4rem;
    border-radius: 999rem;
    padding: 2px;
    background: linear-gradient(135deg, #f59e0b, #db2777, #7c3aed);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .dg-hc-ig-inner {
    width: 100%;
    height: 100%;
    border-radius: 999rem;
    background: var(--dg-surface, #fff);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.7rem;
    font-weight: 900;
    color: #db2777;
    overflow: hidden;
  }
  .dg-hc-er-pill {
    display: inline-flex;
    align-items: center;
    padding: 0.16rem 0.45rem;
    border-radius: 999rem;
    background: rgba(219, 39, 119, 0.1);
    color: #db2777;
    font-size: 0.62rem;
    font-weight: 800;
    width: fit-content;
  }

</style>

<section class="dg-home-wrap">
  <!-- SINGLE, FOCUSED HERO -->
  <div class="dg-hero-focus dg-hero-split dg-fade-up">
    <div class="dg-hero-left">
    <h1 class="dg-hero-h1">
      Audit Any Website or Channel <span class="dg-grad-text">in 60 Seconds.</span>
    </h1>
    <p class="dg-hero-sub">
      Choose a tool below, paste your domain or channel handle, and get an instant live audit.
    </p>

    <div class="dg-cmd-shell">
      <div class="dg-cmd-tabs" role="tablist" aria-label="Select Audit Mode">
        <button type="button" id="cmd-tab-geo" class="dg-mode-tab is-active-geo" role="tab" aria-selected="true">&#127760; GEO Audit</button>
        <button type="button" id="cmd-tab-yt"  class="dg-mode-tab" role="tab" aria-selected="false">&#9654; YouTube</button>
        <button type="button" id="cmd-tab-ig"  class="dg-mode-tab" role="tab" aria-selected="false">&#9678; Instagram</button>
      </div>

      <form id="yt-search-form" method="GET" action="/geo-audit" class="dg-cmd-form">
        <input
          type="text"
          id="yt-query-input"
          name="url"
          value="<?= htmlspecialchars($initialQuery, ENT_QUOTES, 'UTF-8') ?>"
          placeholder="Paste any website domain (e.g. clientdomain.com)"
          class="dg-cmd-input"
          required
        >
        <button type="submit" id="yt-analyze-btn" class="dg-glow-btn dg-cmd-btn">
          <span id="yt-analyze-btn-text">Run Free GEO Audit</span>
          <span aria-hidden="true">&rarr;</span>
        </button>
      </form>
    </div>

    <div id="api-status-banner" style="font-size:0.78rem;color:var(--dg-text-subtle);"></div>
    </div>
    <div id="dg-hero-collage" class="dg-hero-collage" aria-label="Featured creators in your region">
      <div class="dg-hc-center-badge" aria-hidden="true">DG</div>
      <div class="dg-hc-cards" id="dg-hc-cards"></div>
    </div>
  </div>

  <!-- Live YouTube Results Container -->
  <div id="yt-results-container" class="hidden space-y-6"></div>

  <!-- COMPACT AFFILIATE MANAGER STRIP -->
  <div class="dg-aff-strip">
    <div style="display:flex;flex-direction:column;gap:0.2rem;min-width:0;max-width:46ch;">
      <span style="font-size:0.68rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#6366f1;">New &bull; Creator Monetization</span>
      <h2 style="font-size:clamp(1.05rem,1.6vw,1.25rem);font-weight:800;margin:0;color:var(--dg-text);">DG Affiliate Manager</h2>
      <p style="font-size:clamp(0.78rem,1.05vw,0.86rem);margin:0;color:var(--dg-text-muted);line-height:1.45;">
        Auto-discover affiliate products for your YouTube videos and match them safely with backups.
      </p>
    </div>
    <a href="/affiliate-manager.php" class="dg-glow-btn" style="padding:0.65em 1.25em;border-radius:0.75rem;font-size:clamp(0.8rem,1.05vw,0.86rem);font-weight:700;text-decoration:none;white-space:nowrap;">
      Launch Affiliate Manager &rarr;
    </a>
  </div>

  <!-- COMPACT POPULAR CHANNELS -->
  <div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.5rem;margin-bottom:0.65rem;">
      <h2 style="font-size:clamp(1rem,1.5vw,1.2rem);font-weight:800;margin:0;color:var(--dg-text);">
        Quick-Inspect Popular Channels
      </h2>
      <a href="/top-channels" style="font-size:0.78rem;font-weight:700;color:#6366f1;text-decoration:none;">
        View All Rankings &rarr;
      </a>
    </div>

    <div class="dg-chan-grid">
      <?php
      $featuredCreators = [
          ['handle' => '@dgbhaktideep', 'init' => 'BD', 'name' => 'Bhakti Deep', 'sub' => '@dgbhaktideep'],
          ['handle' => '@TSeries', 'init' => 'TS', 'name' => 'T-Series', 'sub' => '@TSeries'],
          ['handle' => '@dhruvrathee', 'init' => 'DR', 'name' => 'Dhruv Rathee', 'sub' => '@dhruvrathee'],
          ['handle' => '@MrBeast', 'init' => 'MB', 'name' => 'MrBeast', 'sub' => '@MrBeast'],
          ['handle' => '@OshoOriginalSpeech', 'init' => 'OS', 'name' => 'OshoOriginalSpeech', 'sub' => '@OshoOriginalSpeech'],
      ];
      foreach ($featuredCreators as $fc): ?>
        <button type="button" data-quick-query="<?= htmlspecialchars($fc['handle'], ENT_QUOTES, 'UTF-8') ?>" class="dg-chan-card">
          <div class="dg-chan-avatar"><?= htmlspecialchars($fc['init'], ENT_QUOTES, 'UTF-8') ?></div>
          <div style="min-width:0;">
            <div style="font-size:0.86rem;font-weight:800;color:var(--dg-text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($fc['name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div style="font-size:0.72rem;color:var(--dg-text-subtle);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($fc['sub'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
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
    var mode = 'geo';
    var tGeo = document.getElementById('cmd-tab-geo');
    var tYt  = document.getElementById('cmd-tab-yt');
    var tIg  = document.getElementById('cmd-tab-ig');
    var form = document.getElementById('yt-search-form');
    var input = document.getElementById('yt-query-input');
    var btn = document.getElementById('yt-analyze-btn');
    var btnText = document.getElementById('yt-analyze-btn-text');

    function setMode(next) {
      mode = next;
      [tGeo, tYt, tIg].forEach(function (el) {
        if (!el) return;
        el.classList.remove('is-active-geo', 'is-active-yt', 'is-active-ig');
        el.setAttribute('aria-selected', 'false');
      });

      if (mode === 'geo') {
        tGeo.classList.add('is-active-geo');
        tGeo.setAttribute('aria-selected', 'true');
        form.setAttribute('action', '/geo-audit');
        input.setAttribute('name', 'url');
        input.placeholder = 'Paste any website domain (e.g. clientdomain.com)';
        btnText.textContent = 'Run Free GEO Audit';
        btn.style.background = 'linear-gradient(135deg,#4f46e5,#6d28d9)';
      } else if (mode === 'yt') {
        tYt.classList.add('is-active-yt');
        tYt.setAttribute('aria-selected', 'true');
        form.removeAttribute('action');
        input.setAttribute('name', 'q');
        input.placeholder = 'e.g. @dgbhaktideep, @MrBeast, or YouTube channel URL';
        btnText.textContent = 'Deep Analyze';
        btn.style.background = 'linear-gradient(135deg,#dc2626,#e11d48)';
      } else {
        tIg.classList.add('is-active-ig');
        tIg.setAttribute('aria-selected', 'true');
        form.removeAttribute('action');
        input.setAttribute('name', 'ig');
        input.placeholder = 'e.g. @natgeo, @mrbeast, or Instagram handle';
        btnText.textContent = 'Analyze Profile';
        btn.style.background = 'linear-gradient(135deg,#db2777,#f59e0b)';
      }
    }

    if (tGeo) tGeo.addEventListener('click', function () { setMode('geo'); });
    if (tYt)  tYt.addEventListener('click', function () { setMode('yt'); });
    if (tIg)  tIg.addEventListener('click', function () { setMode('ig'); });

    setMode(input && input.value.trim().startsWith('@') ? 'yt' : 'geo');
    document.querySelectorAll('[data-quick-query]').forEach(function (el) {
      el.addEventListener('click', function () { setMode('yt'); });
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        if (mode === 'geo') {
          e.preventDefault();
          e.stopImmediatePropagation();
          var urlVal = (input.value || '').trim();
          if (urlVal) window.location.href = '/geo-audit?url=' + encodeURIComponent(urlVal);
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





<script>
(function () {
  var wrap = document.getElementById('dg-hc-cards');
  var centerBadge = document.querySelector('.dg-hc-center-badge');
  if (!wrap) return;

  function escHtml(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function renderInstantFallback(mode) {
    if (mode === 'geo') {
      return [
        { handle: 'dginfotech.ai', score: 94, tags: ['SSL ✓', 'Schema ✓'], avatar: 'https://www.google.com/s2/favicons?sz=128&domain=dginfotech.ai', href: '/geo-audit?url=dginfotech.ai' },
        { handle: 'youtube.com', score: 91, tags: ['AI Ready', 'Fast ✓'], avatar: 'https://www.google.com/s2/favicons?sz=128&domain=youtube.com', href: '/geo-audit?url=youtube.com' },
        { handle: 'github.com', score: 89, tags: ['SSL ✓', 'OG Tags ✓'], avatar: 'https://www.google.com/s2/favicons?sz=128&domain=github.com', href: '/geo-audit?url=github.com' },
        { handle: 'openai.com', score: 87, tags: ['Schema ✓', 'Sitemap ✓'], avatar: 'https://www.google.com/s2/favicons?sz=128&domain=openai.com', href: '/geo-audit?url=openai.com' },
        { handle: 'stripe.com', score: 96, tags: ['SSL ✓', 'Robots ✓'], avatar: 'https://www.google.com/s2/favicons?sz=128&domain=stripe.com', href: '/geo-audit?url=stripe.com' }
      ];
    }
    if (mode === 'instagram') {
      return [
        { handle: '@natgeo', subsFmt: '280M followers', er: '2.8% ER', href: '/instagram/@natgeo' },
        { handle: '@instagram', subsFmt: '670M followers', er: '1.9% ER', href: '/instagram/@instagram' },
        { handle: '@virat.kohli', subsFmt: '270M followers', er: '4.4% ER', href: '/instagram/@virat.kohli' },
        { handle: '@mrbeast', subsFmt: '60M followers', er: '5.1% ER', href: '/instagram/@mrbeast' },
        { handle: '@nike', subsFmt: '300M followers', er: '1.6% ER', href: '/instagram/@nike' }
      ];
    }
    return [
      { handle: '@dgbhaktideep', subsFmt: 'Bhakti & Stories', badge: 'BD', href: '/?q=%40dgbhaktideep' },
      { handle: '@TSeries', subsFmt: '285M subscribers', badge: 'TS', href: '/?q=%40TSeries' },
      { handle: '@dhruvrathee', subsFmt: '27M subscribers', badge: 'DR', href: '/?q=%40dhruvrathee' },
      { handle: '@MrBeast', subsFmt: '340M subscribers', badge: 'MB', href: '/?q=%40MrBeast' },
      { handle: '@MarquesBrownlee', subsFmt: '19M subscribers', badge: 'MK', href: '/?q=%40MarquesBrownlee' }
    ];
  }

  function paintCards(mode, items) {
    wrap.innerHTML = items.slice(0, 5).map(function (c, i) {
      var safeH = escHtml(c.handle || '');
      var safeS = escHtml(c.subsFmt || '');
      var href = c.href || ('/?q=' + encodeURIComponent(c.handle || ''));

      if (mode === 'geo') {
        var tags = (c.tags || ['SSL ✓', 'AI Ready']).map(function (t) {
          return '<span class="dg-hc-tag">' + escHtml(t) + '</span>';
        }).join('');
        return (
          '<a href="' + href + '" class="dg-hc-card dg-hc-pos-' + i + '" title="GEO Audit ' + safeH + '">' +
            '<div class="dg-hc-mini-geo">' +
              '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.4rem;">' +
                '<div style="display:flex;align-items:center;gap:0.4rem;min-width:0;">' +
                  '<img src="' + escHtml(c.avatar || '') + '" alt="" style="width:1.35rem;height:1.35rem;border-radius:0.35rem;flex-shrink:0;" loading="lazy">' +
                  '<span class="dg-hc-handle">' + safeH + '</span>' +
                '</div>' +
                '<div class="dg-hc-score-ring">' + (c.score || 85) + '</div>' +
              '</div>' +
              '<div class="dg-hc-tag-row">' + tags + '</div>' +
            '</div>' +
          '</a>'
        );
      }

      if (mode === 'instagram') {
        var av = c.avatar
          ? '<img src="' + escHtml(c.avatar) + '" alt="' + safeH + '" style="width:100%;height:100%;object-fit:cover;" loading="lazy">'
          : escHtml((c.handle || 'IG').replace('@', '').slice(0, 2).toUpperCase());
        return (
          '<a href="' + href + '" class="dg-hc-card dg-hc-pos-' + i + '" title="Analyze ' + safeH + '">' +
            '<div class="dg-hc-mini-ig">' +
              '<div style="display:flex;align-items:center;gap:0.5rem;min-width:0;">' +
                '<div class="dg-hc-ig-ring"><div class="dg-hc-ig-inner">' + av + '</div></div>' +
                '<div style="min-width:0;">' +
                  '<div class="dg-hc-handle">' + safeH + '</div>' +
                  '<div class="dg-hc-subs">' + safeS + '</div>' +
                '</div>' +
              '</div>' +
              '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.35rem;">' +
                '<span class="dg-hc-er-pill">' + escHtml(c.er || '3.2% ER') + '</span>' +
                '<span style="font-size:0.62rem;font-weight:700;color:var(--dg-text-muted);">Audit &rarr;</span>' +
              '</div>' +
            '</div>' +
          '</a>'
        );
      }

      var thumbHtml = c.thumb
        ? '<img class="dg-hc-thumb" src="' + escHtml(c.thumb) + '" alt="' + safeH + '" loading="lazy">'
        : '<div class="dg-hc-thumb" style="display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#1e1b4b,#dc2626);color:#fff;font-weight:900;font-size:1.25rem;letter-spacing:0.04em;">' + escHtml(c.badge || 'YT') + '</div>';
      var avatarHtml = c.avatar
        ? '<img class="dg-hc-avatar" src="' + escHtml(c.avatar) + '" alt="' + safeH + '" loading="lazy">'
        : '<div class="dg-hc-avatar" style="display:flex;align-items:center;justify-content:center;background:#dc2626;color:#fff;font-size:0.62rem;font-weight:800;">' + escHtml(c.badge || 'YT') + '</div>';
      return (
        '<a href="' + href + '" class="dg-hc-card dg-hc-pos-' + i + '" title="Audit ' + safeH + '">' +
          thumbHtml +
          '<div class="dg-hc-pill">' +
            avatarHtml +
            '<div style="min-width:0;">' +
              '<div class="dg-hc-handle">' + safeH + '</div>' +
              '<div class="dg-hc-subs">' + safeS + '</div>' +
            '</div>' +
          '</div>' +
        '</a>'
      );
    }).join('');
  }

  var activeReq = 0;
  function loadHeroCollage(mode) {
    mode = (mode === 'yt') ? 'youtube' : (mode === 'ig' ? 'instagram' : (mode || 'geo'));
    activeReq++;
    var reqId = activeReq;

    if (centerBadge) {
      centerBadge.style.background =
        mode === 'geo' ? 'linear-gradient(135deg,#4f46e5,#6d28d9)' :
        mode === 'instagram' ? 'linear-gradient(135deg,#db2777,#f59e0b)' :
        'linear-gradient(135deg,#dc2626,#e11d48)';
      centerBadge.textContent = mode === 'geo' ? 'AI' : (mode === 'instagram' ? 'IG' : 'DG');
    }

    // 1) Switch cards IMMEDIATELY so there's zero lag or stale mode
    paintCards(mode, renderInstantFallback(mode));

    // 2) Then hydrate with live data from api.php (cache-busted)
    fetch('/api.php?action=hero_creators&mode=' + encodeURIComponent(mode) + '&_t=' + Date.now())
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (reqId !== activeReq) return;
        if (d && d.ok && Array.isArray(d.creators) && d.creators.length) {
          paintCards(mode, d.creators);
        }
      })
      .catch(function () {});
  }

  window.dgLoadHeroCollage = loadHeroCollage;

  var tGeo = document.getElementById('cmd-tab-geo');
  var tYt  = document.getElementById('cmd-tab-yt');
  var tIg  = document.getElementById('cmd-tab-ig');
  if (tGeo) tGeo.addEventListener('click', function () { loadHeroCollage('geo'); });
  if (tYt)  tYt.addEventListener('click', function () { loadHeroCollage('youtube'); });
  if (tIg)  tIg.addEventListener('click', function () { loadHeroCollage('instagram'); });

  var initMode = (tYt && tYt.classList.contains('is-active-yt')) ? 'youtube'
               : (tIg && tIg.classList.contains('is-active-ig')) ? 'instagram'
               : 'geo';
  loadHeroCollage(initMode);
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
