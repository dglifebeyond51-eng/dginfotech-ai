<?php
// index.php — Fluid, Responsive SaaS Homepage (Zero Hardcoded px Layout Spacing)
require_once __DIR__ . '/header.php';
$initialQuery = trim((string)($_GET['q'] ?? ''));
?>

<style>
  /* Fluid Design Tokens — scale dynamically across every viewport */
  .dg-home-wrap {
    width: min(100%, 82rem);
    margin-inline: auto;
    padding-block: clamp(1rem, 3vw, 2.5rem) clamp(2rem, 5vw, 4rem);
    padding-inline: clamp(0.875rem, 3vw, 2rem);
    display: flex;
    flex-direction: column;
    gap: clamp(1.5rem, 3.5vw, 2.75rem);
  }
  .dg-hero-modern {
    position: relative;
    padding-block: clamp(1rem, 3.5vw, 2.5rem) clamp(0.75rem, 2.5vw, 1.75rem);
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 22rem), 1fr));
    gap: clamp(1.5rem, 4vw, 3rem);
    align-items: center;
  }
  .dg-hero-modern::before {
    content: "";
    position: absolute;
    inset-block-start: -10%;
    inset-inline-end: -5%;
    width: clamp(14rem, 36vw, 30rem);
    aspect-ratio: 1 / 1;
    border-radius: 999rem;
    background: radial-gradient(circle, rgba(99,102,241,0.18) 0%, rgba(16,185,129,0.08) 45%, transparent 72%);
    pointer-events: none;
    z-index: 0;
  }
  .dg-hero-left, .dg-hero-right {
    position: relative;
    z-index: 1;
    min-width: 0;
  }
  .dg-eyebrow-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.35em 0.85em;
    border-radius: 999rem;
    background: rgba(99,102,241,0.10);
    border: 1px solid rgba(99,102,241,0.22);
    color: #6366f1;
    font-size: clamp(0.68rem, 1vw, 0.75rem);
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    width: fit-content;
  }
  .dg-hero-h1 {
    font-size: clamp(1.9rem, 4.2vw, 3.25rem);
    line-height: 1.08;
    letter-spacing: -0.035em;
    font-weight: 900;
    margin-block: clamp(0.65rem, 1.5vw, 1rem) clamp(0.5rem, 1.2vw, 0.85rem);
    color: var(--dg-text);
  }
  .dg-hero-sub {
    font-size: clamp(0.9rem, 1.4vw, 1rem);
    line-height: 1.6;
    color: var(--dg-text-muted);
    margin: 0 0 clamp(1rem, 2vw, 1.5rem);
    max-width: 48ch;
  }
  .dg-cmd-shell {
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    border-radius: clamp(0.875rem, 1.8vw, 1.25rem);
    padding: clamp(0.5rem, 1.2vw, 0.75rem);
    box-shadow: 0 1rem 2.5rem -1.25rem rgba(15,23,42,0.28);
    display: flex;
    flex-direction: column;
    gap: clamp(0.5rem, 1vw, 0.75rem);
  }
  .dg-cmd-form {
    display: flex;
    flex-wrap: wrap;
    gap: clamp(0.45rem, 1vw, 0.65rem);
    margin: 0;
  }
  .dg-cmd-input {
    flex: 1 1 14rem;
    min-width: 0;
    padding: 0.75em 0.95em;
    font-size: clamp(0.85rem, 1.2vw, 0.95rem);
    border-radius: 0.75rem;
  }
  .dg-cmd-btn {
    flex: 0 1 auto;
    padding: 0.75em 1.35em;
    border-radius: 0.75rem;
    font-size: clamp(0.85rem, 1.2vw, 0.92rem);
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.4rem;
  }
  .dg-samples-row {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: clamp(0.75rem, 1vw, 0.82rem);
    margin-top: clamp(0.6rem, 1.2vw, 0.85rem);
  }
  .dg-sample-chip {
    padding: 0.25em 0.75em;
    border-radius: 999rem;
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    color: var(--dg-text);
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
  }
  .dg-trust-row {
    display: flex;
    flex-wrap: wrap;
    gap: clamp(0.75rem, 2vw, 1.25rem);
    margin-top: clamp(0.75rem, 1.5vw, 1rem);
    font-size: clamp(0.74rem, 1vw, 0.8rem);
    color: var(--dg-text-subtle);
    font-weight: 600;
  }
  .dg-trust-row span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
  }
  .dg-preview-shell {
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    border-radius: clamp(1rem, 2vw, 1.4rem);
    padding: clamp(1rem, 2vw, 1.5rem);
    box-shadow: 0 1.5rem 3.5rem -1.5rem rgba(15,23,42,0.32);
    display: flex;
    flex-direction: column;
    gap: clamp(0.75rem, 1.4vw, 1rem);
  }
  .dg-spotlight {
    border-radius: clamp(1rem, 2vw, 1.4rem);
    background: linear-gradient(135deg, rgba(79,70,229,0.09) 0%, rgba(16,185,129,0.06) 100%), var(--dg-surface);
    border: 1px solid rgba(99,102,241,0.24);
    padding: clamp(1.25rem, 3vw, 2rem);
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 19rem), 1fr));
    gap: clamp(1.25rem, 3vw, 2rem);
    align-items: center;
    box-shadow: 0 1rem 2.25rem -1.4rem rgba(79,70,229,0.35);
  }
  .dg-spot-steps {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 7.5rem), 1fr));
    gap: clamp(0.5rem, 1.2vw, 0.75rem);
  }
  .dg-spot-step {
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    border-radius: 0.875rem;
    padding: clamp(0.65rem, 1.4vw, 0.9rem) clamp(0.5rem, 1vw, 0.75rem);
    text-align: center;
  }
  .dg-spot-step b {
    display: block;
    font-size: clamp(0.65rem, 0.9vw, 0.72rem);
    font-weight: 800;
    color: #6366f1;
    margin-bottom: 0.2rem;
  }
  .dg-spot-step span {
    font-size: clamp(0.7rem, 0.95vw, 0.78rem);
    font-weight: 600;
    color: var(--dg-text);
  }
  .dg-section-head {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: clamp(0.75rem, 1.5vw, 1.15rem);
  }
  .dg-chan-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr));
    gap: clamp(0.75rem, 1.5vw, 1rem);
  }
  .dg-chan-card {
    text-align: left;
    background: var(--dg-surface);
    border: 1px solid var(--dg-border);
    border-radius: 1rem;
    padding: clamp(0.875rem, 1.6vw, 1.1rem);
    cursor: pointer;
    transition: transform 0.16s ease, border-color 0.16s ease, box-shadow 0.16s ease;
    display: flex;
    flex-direction: column;
    gap: 0.65rem;
    min-width: 0;
  }
  .dg-chan-card:hover {
    transform: translateY(-0.15rem);
    border-color: rgba(99,102,241,0.5);
    box-shadow: 0 0.75rem 1.6rem -0.9rem rgba(79,70,229,0.32);
  }
  .dg-chan-avatar {
    width: 2.15rem;
    height: 2.15rem;
    border-radius: 0.65rem;
    background: linear-gradient(135deg, #4f46e5, #7c3aed);
    color: #fff;
    font-size: 0.75rem;
    font-weight: 800;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
</style>

<section class="dg-home-wrap">
  <!-- FLUID OPEN HERO -->
  <div class="dg-hero-modern dg-fade-up">
    <div class="dg-hero-left">
      <div class="dg-eyebrow-pill">
        <span class="dg-pulse-dot" style="width:0.45rem;height:0.45rem;border-radius:999rem;background:#10b981;display:inline-block;"></span>
        <span>AI Search (GEO) &amp; Creator Intelligence</span>
      </div>

      <h1 class="dg-hero-h1">
        Audit Any Website or Channel <span class="dg-grad-text">in 60 Seconds.</span>
      </h1>

      <p class="dg-hero-sub">
        Generate <strong>white-label AI Search (GEO) PDF audits</strong> for ChatGPT &amp; Perplexity — or switch tabs for live <strong>YouTube &amp; Instagram</strong> analytics.
      </p>

      <!-- Responsive Glass Command Bar -->
      <div class="dg-cmd-shell">
        <div style="display:flex;flex-wrap:wrap;gap:0.4rem;" role="tablist" aria-label="Select Audit Mode">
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

      <div class="dg-samples-row">
        <div id="cmd-samples-geo" style="display:flex;flex-wrap:wrap;align-items:center;gap:0.4rem;color:var(--dg-text-subtle);">
          <span style="font-weight:700;color:var(--dg-text-muted);">Try:</span>
          <a href="/geo-audit?url=stripe.com" class="dg-sample-chip">stripe.com</a>
          <a href="/geo-audit?url=shopify.com" class="dg-sample-chip">shopify.com</a>
        </div>
        <div id="cmd-samples-yt" style="display:none;flex-wrap:wrap;align-items:center;gap:0.4rem;color:var(--dg-text-subtle);">
          <span style="font-weight:700;color:var(--dg-text-muted);">Try:</span>
          <button type="button" data-quick-query="@dgbhaktideep" class="dg-sample-chip">@dgbhaktideep</button>
          <button type="button" data-quick-query="@MrBeast" class="dg-sample-chip">@MrBeast</button>
          <button type="button" data-quick-query="@dhruvrathee" class="dg-sample-chip">@dhruvrathee</button>
        </div>
        <div id="cmd-samples-ig" style="display:none;flex-wrap:wrap;align-items:center;gap:0.4rem;color:var(--dg-text-subtle);">
          <span style="font-weight:700;color:var(--dg-text-muted);">Try:</span>
          <a href="/instagram/@natgeo" class="dg-sample-chip">@natgeo</a>
          <a href="/instagram/@mrbeast" class="dg-sample-chip">@mrbeast</a>
        </div>
        <a href="/pricing" style="color:#6366f1;font-weight:700;text-decoration:none;">Agency Plans ($79/mo) &rarr;</a>
      </div>

      <div class="dg-trust-row">
        <span>&#10003; Live API Telemetry</span>
        <span>&#10003; White-Label PDFs</span>
        <span>&#10003; Free Audits Included</span>
      </div>
      <div id="api-status-banner" style="font-size:0.78rem;color:var(--dg-text-subtle);margin-top:0.35rem;"></div>
    </div>

    <!-- Right: Fluid Interactive Preview Card -->
    <div class="dg-hero-right">
      <div class="dg-preview-shell">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding-bottom:0.75rem;border-bottom:1px solid var(--dg-border-soft);">
          <div>
            <span id="pv-eyebrow" style="font-size:0.65rem;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#6366f1;display:block;">Interactive Preview</span>
            <span id="pv-title" style="font-size:clamp(0.9rem,1.3vw,1rem);font-weight:800;color:var(--dg-text);">Client-Ready Deliverable</span>
          </div>
          <span id="pv-badge" style="padding:0.25em 0.7em;border-radius:999rem;background:rgba(16,185,129,0.14);border:1px solid rgba(16,185,129,0.32);color:#10b981;font-size:0.7rem;font-weight:700;white-space:nowrap;">White-Label</span>
        </div>

        <div id="pv-tabs" style="display:grid;grid-template-columns:repeat(3,1fr);gap:0.35rem;padding:0.25rem;border-radius:0.75rem;background:var(--dg-bg);border:1px solid var(--dg-border-soft);" role="tablist"></div>

        <div id="pv-body" style="min-height:7.5rem;display:flex;flex-direction:column;justify-content:center;gap:0.75rem;"></div>
      </div>
    </div>
  </div>

  <!-- Live YouTube Results Container -->
  <div id="yt-results-container" class="hidden space-y-6"></div>

  <!-- FLUID AFFILIATE MANAGER SPOTLIGHT -->
  <div class="dg-spotlight">
    <div style="display:flex;flex-direction:column;gap:0.65rem;">
      <div style="font-size:clamp(0.68rem,0.95vw,0.75rem);font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#6366f1;">
        New &bull; Creator Monetization
      </div>
      <h2 style="font-size:clamp(1.25rem,2.4vw,1.75rem);font-weight:900;letter-spacing:-0.02em;margin:0;color:var(--dg-text);line-height:1.2;">
        DG Affiliate Manager
      </h2>
      <p style="font-size:clamp(0.85rem,1.2vw,0.92rem);margin:0;color:var(--dg-text-muted);line-height:1.55;max-width:46ch;">
        Automatically discover high-rated affiliate products for your YouTube videos, generate promotional copy, and preview safely with automatic backups.
      </p>
      <div style="padding-top:0.25rem;">
        <a href="/affiliate-manager.php" class="dg-glow-btn" style="display:inline-flex;align-items:center;gap:0.4rem;padding:0.7em 1.35em;border-radius:0.75rem;font-size:clamp(0.82rem,1.1vw,0.88rem);font-weight:700;text-decoration:none;">
          Launch Affiliate Manager &rarr;
        </a>
      </div>
    </div>

    <div class="dg-spot-steps">
      <div class="dg-spot-step">
        <b>STEP 01</b>
        <span>AI Auto-Discover</span>
      </div>
      <div class="dg-spot-step">
        <b>STEP 02</b>
        <span>Smart Video Match</span>
      </div>
      <div class="dg-spot-step">
        <b>STEP 03</b>
        <span>Safe Backups</span>
      </div>
    </div>
  </div>

  <!-- FLUID POPULAR CHANNELS GRID -->
  <div>
    <div class="dg-section-head">
      <div>
        <span style="font-size:clamp(0.68rem,0.95vw,0.75rem);font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#6366f1;">1-Click Live Telemetry</span>
        <h2 style="font-size:clamp(1.25rem,2.2vw,1.65rem);font-weight:900;letter-spacing:-0.02em;margin:0.15rem 0 0;color:var(--dg-text);">
          Popular Channels <span class="dg-grad-text">to Inspect</span>
        </h2>
      </div>
      <a href="/kit.php?handle=@lifebeyond51" style="padding:0.55em 0.95em;border-radius:0.65rem;background:var(--dg-surface);border:1px solid var(--dg-border);font-size:clamp(0.75rem,1vw,0.82rem);font-weight:700;color:var(--dg-text);text-decoration:none;">
        Try Live Media Kit &rarr;
      </a>
    </div>

    <div class="dg-chan-grid">
      <?php
      $featuredCreators = [
          ['handle' => '@dgbhaktideep', 'init' => 'BD', 'tag' => 'BIOGRAPHY', 'name' => 'Bhakti Deep', 'sub' => '@dgbhaktideep • Storytelling'],
          ['handle' => '@TSeries', 'init' => 'TS', 'tag' => 'MUSIC', 'name' => 'T-Series', 'sub' => '@TSeries • Mega-Channel'],
          ['handle' => '@dhruvrathee', 'init' => 'DR', 'tag' => 'EXPLAINERS', 'name' => 'Dhruv Rathee', 'sub' => '@dhruvrathee • High-Engagement'],
          ['handle' => '@MrBeast', 'init' => 'MB', 'tag' => 'GLOBAL', 'name' => 'MrBeast', 'sub' => '@MrBeast • Global Scale'],
          ['handle' => '@OshoOriginalSpeech', 'init' => 'OS', 'tag' => 'DISCOURSE', 'name' => 'OshoOriginalSpeech', 'sub' => '@OshoOriginalSpeech • Talks'],
      ];
      foreach ($featuredCreators as $fc): ?>
        <button type="button" data-quick-query="<?= htmlspecialchars($fc['handle'], ENT_QUOTES, 'UTF-8') ?>" class="dg-chan-card">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;width:100%;">
            <div style="display:flex;align-items:center;gap:0.65rem;min-width:0;">
              <div class="dg-chan-avatar"><?= htmlspecialchars($fc['init'], ENT_QUOTES, 'UTF-8') ?></div>
              <span style="font-size:0.65rem;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#6366f1;"><?= htmlspecialchars($fc['tag'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <span style="font-size:0.75rem;color:var(--dg-text-subtle);">&#8599;</span>
          </div>
          <div>
            <div style="font-size:clamp(0.9rem,1.2vw,0.98rem);font-weight:800;color:var(--dg-text);"><?= htmlspecialchars($fc['name'], ENT_QUOTES, 'UTF-8') ?></div>
            <div style="font-size:clamp(0.74rem,1vw,0.8rem);color:var(--dg-text-subtle);margin-top:0.15rem;"><?= htmlspecialchars($fc['sub'], ENT_QUOTES, 'UTF-8') ?></div>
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
    var PREVIEW_DATA = {
      geo: {
        eyebrow: 'Interactive Preview',
        title: 'Client-Ready Deliverable',
        badge: 'White-Label',
        accent: '#4f46e5',
        tabs: [
          {
            label: '01 Score',
            html:
              '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.75rem 0.9rem;border-radius:0.875rem;background:var(--dg-surface-2);border:1px solid var(--dg-border-soft);">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">AI Citation Readiness</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">ChatGPT, Perplexity &amp; AI Overviews</p></div>' +
                '<span style="padding:0.3em 0.7em;border-radius:999rem;background:rgba(16,185,129,0.14);color:#10b981;font-size:0.8rem;font-weight:800;white-space:nowrap;">92/100</span>' +
              '</div>' +
              '<div><div style="display:flex;justify-content:space-between;font-size:0.7rem;font-weight:700;color:var(--dg-text-muted);margin-bottom:0.35rem;"><span>Entity &amp; FAQ Schema</span><span style="color:#10b981;">Strong</span></div>' +
              '<div style="height:0.5rem;border-radius:999rem;background:var(--dg-border-soft);overflow:hidden;"><div style="height:100%;width:92%;border-radius:999rem;background:linear-gradient(90deg,#4f46e5,#7c3aed,#10b981);"></div></div></div>'
          },
          {
            label: '02 Schema',
            html:
              '<pre style="margin:0;padding:0.75rem;border-radius:0.75rem;background:#0f172a;color:#6ee7b7;font-size:0.7rem;font-family:ui-monospace,monospace;overflow-x:auto;line-height:1.5;">{\n  "@context": "https://schema.org",\n  "@type": "FAQPage",\n  "mainEntity": [{"@type": "Question"}]\n}</pre>'
          },
          {
            label: '03 PDF',
            html:
              '<div style="padding:0.875rem;border-radius:0.875rem;background:rgba(79,70,229,0.08);border:1px solid rgba(79,70,229,0.28);display:flex;align-items:center;justify-content:space-between;gap:0.6rem;">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">YourAgency_GEO_Audit.pdf</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">Your logo, colors &amp; email — zero watermark.</p></div>' +
                '<span style="padding:0.25em 0.65em;border-radius:0.5rem;background:#4f46e5;color:#fff;font-size:0.7rem;font-weight:700;">Ready</span>' +
              '</div>'
          }
        ]
      },
      yt: {
        eyebrow: 'YouTube Data API v3',
        title: 'Channel & Revenue Audit',
        badge: 'Live Free',
        accent: '#dc2626',
        tabs: [
          {
            label: '01 Revenue',
            html:
              '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.75rem 0.9rem;border-radius:0.875rem;background:var(--dg-surface-2);border:1px solid var(--dg-border-soft);">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">Blended Monthly AdSense</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">Long-form + Shorts RPM model</p></div>' +
                '<span style="padding:0.3em 0.7em;border-radius:999rem;background:rgba(16,185,129,0.14);color:#10b981;font-size:0.8rem;font-weight:800;white-space:nowrap;">$1,420/mo</span>' +
              '</div>' +
              '<div><div style="display:flex;justify-content:space-between;font-size:0.7rem;font-weight:700;color:var(--dg-text-muted);margin-bottom:0.35rem;"><span>YPP Monetization Health</span><span style="color:#dc2626;">Grade A</span></div>' +
              '<div style="height:0.5rem;border-radius:999rem;background:var(--dg-border-soft);overflow:hidden;"><div style="height:100%;width:84%;border-radius:999rem;background:linear-gradient(90deg,#dc2626,#f59e0b);"></div></div></div>'
          },
          {
            label: '02 Outliers',
            html:
              '<div style="padding:0.75rem 0.9rem;border-radius:0.875rem;background:var(--dg-surface-2);border:1px solid var(--dg-border-soft);display:flex;justify-content:space-between;align-items:center;gap:0.6rem;">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">Breakout Video Scanner</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">Compares every upload vs. median views</p></div>' +
                '<span style="padding:0.3em 0.7em;border-radius:999rem;background:rgba(220,38,38,0.12);color:#dc2626;font-size:0.8rem;font-weight:800;">5.4x</span>' +
              '</div>'
          },
          {
            label: '03 SEO',
            html:
              '<div style="padding:0.875rem;border-radius:0.875rem;background:rgba(220,38,38,0.06);border:1px solid rgba(220,38,38,0.22);display:flex;justify-content:space-between;align-items:center;gap:0.6rem;">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">Title &amp; Tag Optimizer</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">Auto-capped at &le;100 title &amp; &le;500 tag chars</p></div>' +
                '<span style="padding:0.25em 0.65em;border-radius:0.5rem;background:#dc2626;color:#fff;font-size:0.7rem;font-weight:700;">88/100</span>' +
              '</div>'
          }
        ]
      },
      ig: {
        eyebrow: 'Meta Graph API',
        title: 'Instagram Reels Signals',
        badge: 'API Ready',
        accent: '#db2777',
        tabs: [
          {
            label: '01 ER %',
            html:
              '<div style="display:flex;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.75rem 0.9rem;border-radius:0.875rem;background:var(--dg-surface-2);border:1px solid var(--dg-border-soft);">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">Engagement Rate</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">(Avg Likes + Comments) &divide; Followers</p></div>' +
                '<span style="padding:0.3em 0.7em;border-radius:999rem;background:rgba(219,39,119,0.12);color:#db2777;font-size:0.8rem;font-weight:800;">4.6%</span>' +
              '</div>' +
              '<div><div style="display:flex;justify-content:space-between;font-size:0.7rem;font-weight:700;color:var(--dg-text-muted);margin-bottom:0.35rem;"><span>Reels vs. Carousel Mix</span><span style="color:#db2777;">72% Reels</span></div>' +
              '<div style="height:0.5rem;border-radius:999rem;background:var(--dg-border-soft);overflow:hidden;"><div style="height:100%;width:72%;border-radius:999rem;background:linear-gradient(90deg,#db2777,#f59e0b);"></div></div></div>'
          },
          {
            label: '02 Deals',
            html:
              '<div style="padding:0.75rem 0.9rem;border-radius:0.875rem;background:var(--dg-surface-2);border:1px solid var(--dg-border-soft);display:flex;justify-content:space-between;align-items:center;gap:0.6rem;">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">Est. Reel Deal Rate</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">Brand sponsorship pricing estimate</p></div>' +
                '<span style="padding:0.3em 0.7em;border-radius:999rem;background:rgba(16,185,129,0.14);color:#10b981;font-size:0.8rem;font-weight:800;">$650–$950</span>' +
              '</div>'
          },
          {
            label: '03 Hooks',
            html:
              '<div style="padding:0.875rem;border-radius:0.875rem;background:rgba(219,39,119,0.06);border:1px solid rgba(219,39,119,0.22);display:flex;justify-content:space-between;align-items:center;gap:0.6rem;">' +
                '<div><p style="font-size:0.82rem;font-weight:700;color:var(--dg-text);margin:0;">Reel Hook Generator</p><p style="font-size:0.7rem;color:var(--dg-text-subtle);margin:0.15rem 0 0;">&le;125-char hooks &amp; top niche hashtags</p></div>' +
                '<span style="padding:0.25em 0.65em;border-radius:0.5rem;background:linear-gradient(90deg,#db2777,#f59e0b);color:#fff;font-size:0.7rem;font-weight:700;">Ready</span>' +
              '</div>'
          }
        ]
      }
    };

    var pvEyebrow = document.getElementById('pv-eyebrow');
    var pvTitle   = document.getElementById('pv-title');
    var pvBadge   = document.getElementById('pv-badge');
    var pvTabs    = document.getElementById('pv-tabs');
    var pvBody    = document.getElementById('pv-body');

    function renderPreview(modeKey, tabIndex) {
      var cfg = PREVIEW_DATA[modeKey] || PREVIEW_DATA.geo;
      var idx = tabIndex || 0;
      if (pvEyebrow) { pvEyebrow.textContent = cfg.eyebrow; pvEyebrow.style.color = cfg.accent; }
      if (pvTitle)   pvTitle.textContent = cfg.title;
      if (pvBadge)   pvBadge.textContent = cfg.badge;

      if (pvTabs) {
        pvTabs.innerHTML = cfg.tabs.map(function (t, i) {
          var isAct = i === idx;
          var style = isAct
            ? 'background:' + cfg.accent + ';color:#ffffff;box-shadow:0 0.25rem 0.6rem -0.15rem rgba(15,23,42,0.25);'
            : 'background:transparent;color:var(--dg-text-subtle);';
          return '<button type="button" data-pv-idx="' + i + '" style="padding:0.45em 0.6em;border-radius:0.55rem;font-size:0.72rem;font-weight:700;border:none;cursor:pointer;transition:all 0.16s ease;' + style + '">' + t.label + '</button>';
        }).join('');

        pvTabs.querySelectorAll('[data-pv-idx]').forEach(function (b) {
          b.addEventListener('click', function () {
            renderPreview(modeKey, Number(b.getAttribute('data-pv-idx')));
          });
        });
      }

      if (pvBody && cfg.tabs[idx]) {
        pvBody.innerHTML = cfg.tabs[idx].html;
      }
    }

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

    function setMode(next) {
      mode = next;
      [tGeo, tYt, tIg].forEach(function (el) {
        if (!el) return;
        el.classList.remove('is-active-geo', 'is-active-yt', 'is-active-ig');
        el.setAttribute('aria-selected', 'false');
      });
      if (sGeo) sGeo.style.display = mode === 'geo' ? 'flex' : 'none';
      if (sYt)  sYt.style.display  = mode === 'yt'  ? 'flex' : 'none';
      if (sIg)  sIg.style.display  = mode === 'ig'  ? 'flex' : 'none';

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

      renderPreview(mode, 0);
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

<?php require_once __DIR__ . '/footer.php'; ?>
