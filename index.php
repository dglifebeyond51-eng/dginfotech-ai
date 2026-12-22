<?php
// index.php — Unified Command Bar Hero with Fully Dynamic Context-Aware Preview Card
require_once __DIR__ . '/header.php';
$initialQuery = trim((string)($_GET['q'] ?? ''));
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
  <!-- UNIFIED HERO -->
  <div class="dg-hero-card dg-fade-up">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:2rem;align-items:center;">
      <!-- Left: One Headline + Single Command Bar -->
      <div style="display:flex;flex-direction:column;gap:1.1rem;">
        <div style="display:inline-flex;align-items:center;gap:8px;padding:5px 12px;border-radius:999px;background:rgba(79,70,229,0.10);border:1px solid rgba(79,70,229,0.28);font-size:12px;font-weight:700;color:#4f46e5;width:fit-content;">
          <span class="dg-pulse-dot" style="width:8px;height:8px;border-radius:999px;background:#10b981;display:inline-block;"></span>
          <span>AI Search (GEO) &amp; Creator Intelligence</span>
        </div>

        <h1 style="font-size:clamp(2rem,3.4vw,2.9rem);line-height:1.14;letter-spacing:-0.03em;font-weight:900;margin:0;color:var(--dg-text);">
          Audit Any Website or Channel <span class="dg-grad-text">in 60 Seconds.</span>
        </h1>

        <p style="font-size:15px;line-height:1.6;color:var(--dg-text-muted);margin:0;max-width:560px;">
          Generate <strong>white-label AI Search (GEO) PDF audits</strong> for ChatGPT &amp; Perplexity — or switch tabs for free <strong>YouTube &amp; Instagram</strong> analytics.
        </p>

        <!-- Single Unified Command Bar -->
        <div style="border-radius:16px;background:var(--dg-surface-2);border:1.5px solid var(--dg-border);padding:8px;display:flex;flex-direction:column;gap:8px;box-shadow:0 8px 24px -10px rgba(79,70,229,0.16);">
          <div style="display:flex;flex-wrap:wrap;gap:6px;" role="tablist" aria-label="Select Audit Mode">
            <button type="button" id="cmd-tab-geo" class="dg-mode-tab is-active-geo" role="tab" aria-selected="true">&#127760; GEO Audit</button>
            <button type="button" id="cmd-tab-yt"  class="dg-mode-tab" role="tab" aria-selected="false">&#9654; YouTube</button>
            <button type="button" id="cmd-tab-ig"  class="dg-mode-tab" role="tab" aria-selected="false">&#9678; Instagram</button>
          </div>

          <form id="yt-search-form" method="GET" action="/geo-audit" style="display:flex;flex-wrap:wrap;gap:8px;margin:0;">
            <input
              type="text"
              id="yt-query-input"
              name="url"
              value="<?= htmlspecialchars($initialQuery, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="Paste any website domain (e.g. clientdomain.com)"
              style="flex:1;min-width:210px;padding:12px 14px;font-size:14px;"
              required
            >
            <button
              type="submit"
              id="yt-analyze-btn"
              class="dg-glow-btn"
              style="padding:12px 22px;border-radius:12px;font-size:14px;font-weight:700;cursor:pointer;white-space:nowrap;display:inline-flex;align-items:center;gap:6px;"
            >
              <span id="yt-analyze-btn-text">Run Free GEO Audit</span>
              <span aria-hidden="true">&rarr;</span>
            </button>
          </form>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:12px;">
          <div id="cmd-samples-geo" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;color:var(--dg-text-subtle);">
            <span style="font-weight:700;color:var(--dg-text-muted);">Try:</span>
            <a href="/geo-audit?url=stripe.com" style="padding:3px 10px;border-radius:999px;background:var(--dg-surface);border:1px solid var(--dg-border);color:var(--dg-text);font-weight:600;">stripe.com</a>
            <a href="/geo-audit?url=shopify.com" style="padding:3px 10px;border-radius:999px;background:var(--dg-surface);border:1px solid var(--dg-border);color:var(--dg-text);font-weight:600;">shopify.com</a>
          </div>
          <div id="cmd-samples-yt" style="display:none;flex-wrap:wrap;align-items:center;gap:6px;color:var(--dg-text-subtle);">
            <span style="font-weight:700;color:var(--dg-text-muted);">Try:</span>
            <button type="button" data-quick-query="@dgbhaktideep" style="padding:3px 10px;border-radius:999px;background:var(--dg-surface);border:1px solid var(--dg-border);color:var(--dg-text);font-weight:600;cursor:pointer;">@dgbhaktideep</button>
            <button type="button" data-quick-query="@MrBeast" style="padding:3px 10px;border-radius:999px;background:var(--dg-surface);border:1px solid var(--dg-border);color:var(--dg-text);font-weight:600;cursor:pointer;">@MrBeast</button>
            <button type="button" data-quick-query="@dhruvrathee" style="padding:3px 10px;border-radius:999px;background:var(--dg-surface);border:1px solid var(--dg-border);color:var(--dg-text);font-weight:600;cursor:pointer;">@dhruvrathee</button>
          </div>
          <div id="cmd-samples-ig" style="display:none;flex-wrap:wrap;align-items:center;gap:6px;color:var(--dg-text-subtle);">
            <span style="font-weight:700;color:var(--dg-text-muted);">Try:</span>
            <a href="/instagram/@natgeo" style="padding:3px 10px;border-radius:999px;background:var(--dg-surface);border:1px solid var(--dg-border);color:var(--dg-text);font-weight:600;">@natgeo</a>
            <a href="/instagram/@mrbeast" style="padding:3px 10px;border-radius:999px;background:var(--dg-surface);border:1px solid var(--dg-border);color:var(--dg-text);font-weight:600;">@mrbeast</a>
          </div>
          <a href="/pricing" style="color:#4f46e5;font-weight:700;">Agency Plans ($79/mo) &rarr;</a>
        </div>
        <div id="api-status-banner" style="font-size:12px;color:var(--dg-text-subtle);"></div>
      </div>

      <!-- Right: FULLY DYNAMIC CONTEXT-AWARE PREVIEW CARD -->
      <div class="dg-crisp-card" style="background:var(--dg-surface-2);border:1.5px solid var(--dg-border);border-radius:20px;padding:1.25rem;display:flex;flex-direction:column;gap:14px;">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding-bottom:10px;border-bottom:1px solid var(--dg-border-soft);">
          <div>
            <span id="pv-eyebrow" style="font-size:10px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#4f46e5;display:block;">Interactive Preview</span>
            <span id="pv-title" style="font-size:15px;font-weight:800;color:var(--dg-text);">Client-Ready Deliverable</span>
          </div>
          <span id="pv-badge" style="padding:4px 10px;border-radius:999px;background:rgba(16,185,129,0.14);border:1px solid rgba(16,185,129,0.32);color:#059669;font-size:11px;font-weight:700;white-space:nowrap;">White-Label</span>
        </div>

        <div id="pv-tabs" style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;padding:4px;border-radius:12px;background:var(--dg-bg);border:1px solid var(--dg-border-soft);" role="tablist"></div>

        <div id="pv-body" style="min-height:118px;display:flex;flex-direction:column;justify-content:center;gap:12px;"></div>
      </div>
    </div>
  </div>


  <!-- Highlighted Feature: DG Affiliate Manager -->
  <div class="dg-crisp-card" style="border-radius:20px;background:var(--dg-surface);border:1.5px solid var(--dg-border);padding:22px 26px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:18px;box-shadow:0 8px 24px -12px rgba(15,23,42,0.12);">
    <div style="display:flex;align-items:flex-start;gap:14px;max-width:720px;">
      <div style="width:42px;height:42px;border-radius:12px;background:rgba(79,70,229,0.12);border:1px solid rgba(79,70,229,0.24);display:flex;align-items:center;justify-content:center;font-size:19px;flex-shrink:0;">
        &#10024;
      </div>
      <div style="display:flex;flex-direction:column;gap:4px;">
        <div style="font-size:11px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#4f46e5;">
          New Feature &bull; Creator Monetization
        </div>
        <h2 style="font-size:19px;font-weight:800;margin:0;color:var(--dg-text);line-height:1.25;">DG Affiliate Manager</h2>
        <p style="font-size:13px;margin:0;color:var(--dg-text-muted);line-height:1.5;">
          Automatically match relevant affiliate products to your YouTube videos, generate ready-to-use promotional copy, and preview safely with backups.
        </p>
      </div>
    </div>
    <a href="/affiliate-manager.php" class="dg-glow-btn" style="padding:11px 22px;border-radius:12px;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap;">
      Launch Affiliate Manager &rarr;
    </a>
  </div>

  <!-- Live YouTube Results Container -->
  <div id="yt-results-container" class="hidden space-y-6"></div>

  <!-- Popular YouTube Channels -->
  <div>
    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px;margin-bottom:14px;padding:0 4px;">
      <div>
        <span style="font-size:11px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#4f46e5;">1-Click Live Telemetry</span>
        <h2 style="font-size:24px;font-weight:900;letter-spacing:-0.02em;margin:2px 0 0;color:var(--dg-text);">
          Popular Channels <span class="dg-grad-text">to Inspect</span>
        </h2>
      </div>
      <a href="/kit.php?handle=@lifebeyond51" style="padding:8px 14px;border-radius:10px;background:var(--dg-surface);border:1px solid var(--dg-border);font-size:12px;font-weight:700;color:var(--dg-text);">
        Try Live Media Kit &rarr;
      </a>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;">
      <?php
      $featuredCreators = [
          ['handle' => '@dgbhaktideep', 'tag' => 'MARATHI BIOGRAPHY', 'name' => 'Bhakti Deep', 'sub' => '@dgbhaktideep • Cultural Storytelling'],
          ['handle' => '@TSeries', 'tag' => 'MUSIC & ENTERTAINMENT', 'name' => 'T-Series', 'sub' => '@TSeries • India Mega-Channel'],
          ['handle' => '@dhruvrathee', 'tag' => 'EXPLAINERS & AFFAIRS', 'name' => 'Dhruv Rathee', 'sub' => '@dhruvrathee • High-Engagement'],
          ['handle' => '@MrBeast', 'tag' => 'GLOBAL BENCHMARK', 'name' => 'MrBeast', 'sub' => '@MrBeast • Global Scale'],
          ['handle' => '@OshoOriginalSpeech', 'tag' => 'DISCOURSE & PHILOSOPHY', 'name' => 'OshoOriginalSpeech', 'sub' => '@OshoOriginalSpeech • Deep-Dive Talks'],
      ];
      foreach ($featuredCreators as $fc): ?>
        <button type="button" data-quick-query="<?= htmlspecialchars($fc['handle'], ENT_QUOTES, 'UTF-8') ?>" class="dg-crisp-card" style="text-align:left;background:var(--dg-surface);border:1px solid var(--dg-border);border-radius:16px;padding:16px;cursor:pointer;">
          <div style="display:flex;justify-content:space-between;font-size:10px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#4f46e5;margin-bottom:6px;">
            <span><?= htmlspecialchars($fc['tag'], ENT_QUOTES, 'UTF-8') ?></span>
            <span>&#8599;</span>
          </div>
          <div style="font-size:15px;font-weight:800;color:var(--dg-text);"><?= htmlspecialchars($fc['name'], ENT_QUOTES, 'UTF-8') ?></div>
          <div style="font-size:12px;color:var(--dg-text-subtle);margin-top:3px;"><?= htmlspecialchars($fc['sub'], ENT_QUOTES, 'UTF-8') ?></div>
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
    // Dynamic Preview Data mapped to each Command Bar mode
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
              '<div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-radius:14px;background:var(--dg-surface);border:1px solid var(--dg-border-soft);">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">AI Citation Readiness</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">ChatGPT, Perplexity &amp; AI Overviews</p></div>' +
                '<span style="padding:5px 11px;border-radius:999px;background:rgba(16,185,129,0.14);color:#059669;font-size:13px;font-weight:800;">92/100</span>' +
              '</div>' +
              '<div><div style="display:flex;justify-content:space-between;font-size:11px;font-weight:700;color:var(--dg-text-muted);margin-bottom:5px;"><span>Entity &amp; FAQ Schema</span><span style="color:#059669;">Strong</span></div>' +
              '<div style="height:8px;border-radius:999px;background:var(--dg-border-soft);overflow:hidden;"><div style="height:100%;width:92%;border-radius:999px;background:linear-gradient(90deg,#4f46e5,#7c3aed,#10b981);"></div></div></div>'
          },
          {
            label: '02 Schema',
            html:
              '<pre style="margin:0;padding:12px;border-radius:12px;background:#0f172a;color:#6ee7b7;font-size:11px;font-family:ui-monospace,monospace;overflow-x:auto;line-height:1.5;">{\n  "@context": "https://schema.org",\n  "@type": "FAQPage",\n  "mainEntity": [{"@type": "Question"}]\n}</pre>'
          },
          {
            label: '03 PDF',
            html:
              '<div style="padding:14px;border-radius:14px;background:rgba(79,70,229,0.08);border:1px solid rgba(79,70,229,0.28);display:flex;align-items:center;justify-content:space-between;gap:10px;">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">YourAgency_GEO_Audit.pdf</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">Your logo, colors &amp; email — zero watermark.</p></div>' +
                '<span style="padding:4px 10px;border-radius:8px;background:#4f46e5;color:#fff;font-size:11px;font-weight:700;">Ready</span>' +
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
              '<div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-radius:14px;background:var(--dg-surface);border:1px solid var(--dg-border-soft);">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">Blended Monthly AdSense</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">Long-form + Shorts RPM model</p></div>' +
                '<span style="padding:5px 11px;border-radius:999px;background:rgba(16,185,129,0.14);color:#059669;font-size:13px;font-weight:800;">$1,420/mo</span>' +
              '</div>' +
              '<div><div style="display:flex;justify-content:space-between;font-size:11px;font-weight:700;color:var(--dg-text-muted);margin-bottom:5px;"><span>YPP Monetization Health</span><span style="color:#dc2626;">Grade A</span></div>' +
              '<div style="height:8px;border-radius:999px;background:var(--dg-border-soft);overflow:hidden;"><div style="height:100%;width:84%;border-radius:999px;background:linear-gradient(90deg,#dc2626,#f59e0b);"></div></div></div>'
          },
          {
            label: '02 Outliers',
            html:
              '<div style="padding:12px 14px;border-radius:14px;background:var(--dg-surface);border:1px solid var(--dg-border-soft);display:flex;justify-content:space-between;align-items:center;gap:10px;">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">Breakout Video Scanner</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">Compares every upload vs. median views</p></div>' +
                '<span style="padding:5px 11px;border-radius:999px;background:rgba(220,38,38,0.12);color:#dc2626;font-size:13px;font-weight:800;">5.4x</span>' +
              '</div>'
          },
          {
            label: '03 SEO',
            html:
              '<div style="padding:14px;border-radius:14px;background:rgba(220,38,38,0.06);border:1px solid rgba(220,38,38,0.22);display:flex;justify-content:space-between;align-items:center;gap:10px;">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">Title &amp; Tag Optimizer</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">Auto-capped at &le;100 title &amp; &le;500 tag chars</p></div>' +
                '<span style="padding:4px 10px;border-radius:8px;background:#dc2626;color:#fff;font-size:11px;font-weight:700;">88/100</span>' +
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
              '<div style="display:flex;align-items:center;justify-content:space-between;padding:12px 14px;border-radius:14px;background:var(--dg-surface);border:1px solid var(--dg-border-soft);">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">Engagement Rate</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">(Avg Likes + Comments) &divide; Followers</p></div>' +
                '<span style="padding:5px 11px;border-radius:999px;background:rgba(219,39,119,0.12);color:#db2777;font-size:13px;font-weight:800;">4.6%</span>' +
              '</div>' +
              '<div><div style="display:flex;justify-content:space-between;font-size:11px;font-weight:700;color:var(--dg-text-muted);margin-bottom:5px;"><span>Reels vs. Carousel Mix</span><span style="color:#db2777;">72% Reels</span></div>' +
              '<div style="height:8px;border-radius:999px;background:var(--dg-border-soft);overflow:hidden;"><div style="height:100%;width:72%;border-radius:999px;background:linear-gradient(90deg,#db2777,#f59e0b);"></div></div></div>'
          },
          {
            label: '02 Deals',
            html:
              '<div style="padding:12px 14px;border-radius:14px;background:var(--dg-surface);border:1px solid var(--dg-border-soft);display:flex;justify-content:space-between;align-items:center;gap:10px;">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">Est. Reel Deal Rate</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">Brand sponsorship pricing estimate</p></div>' +
                '<span style="padding:5px 11px;border-radius:999px;background:rgba(16,185,129,0.14);color:#059669;font-size:13px;font-weight:800;">$650–$950</span>' +
              '</div>'
          },
          {
            label: '03 Hooks',
            html:
              '<div style="padding:14px;border-radius:14px;background:rgba(219,39,119,0.06);border:1px solid rgba(219,39,119,0.22);display:flex;justify-content:space-between;align-items:center;gap:10px;">' +
                '<div><p style="font-size:13px;font-weight:700;color:var(--dg-text);margin:0;">Reel Hook Generator</p><p style="font-size:11px;color:var(--dg-text-subtle);margin:2px 0 0;">&le;125-char hooks &amp; top niche hashtags</p></div>' +
                '<span style="padding:4px 10px;border-radius:8px;background:linear-gradient(90deg,#db2777,#f59e0b);color:#fff;font-size:11px;font-weight:700;">Ready</span>' +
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
            ? 'background:' + cfg.accent + ';color:#ffffff;box-shadow:0 4px 10px -2px rgba(15,23,42,0.25);'
            : 'background:transparent;color:var(--dg-text-subtle);';
          return '<button type="button" data-pv-idx="' + i + '" style="padding:7px 10px;border-radius:9px;font-size:11px;font-weight:700;border:none;cursor:pointer;transition:all 0.16s ease;' + style + '">' + t.label + '</button>';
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

    // Unified Command Bar Mode Switcher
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

      // Sync the right-side Interactive Preview Card immediately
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
