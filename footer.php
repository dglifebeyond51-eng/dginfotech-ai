<?php
// footer.php — Balanced 4-Column Dual-Theme Global Footer
if (!defined('SUPPORT_EMAIL') && file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';
?>
<?php
// footer.php — Balanced 4-Column Dual-Theme Global Footer (Single-Line Links, Crisp Light/Dark Borders), CLS-Safe Ad Slot Containers, Fixed Rounded FAQ Card Box, Compact Centered Channel Header Buttons, Phase 3 Retention Suite (<=100 Char Titles & <=500 Char Tags), Per-Page Query Tracking, Format Filter on Outlier Videos, 2x2 Grids & Unified FAQ System
?>
  </main>

  <footer id="dg-global-footer" class="dg-footer mt-5 border-t border-slate-800/90 bg-gradient-to-b from-slate-950 via-[#0b1020] to-[#070a14] text-slate-400">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-8">
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 pb-10 border-b border-slate-800/80">
        <!-- Brand & Value Column -->
        <div class="space-y-4">
          <a href="/" class="notranslate inline-flex items-center gap-2.5 sm:gap-3 group" aria-label="dginfotech.ai Home">
            <span class="dg-brand-badge relative w-9 h-9 shrink-0 rounded-xl bg-gradient-to-br from-indigo-500 via-indigo-600 to-purple-600 flex items-center justify-center shadow-lg shadow-indigo-500/25 ring-1 ring-white/15 group-hover:scale-105 transition-all duration-200">
              <svg class="w-9 h-9" viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 46 L22 37 L30 42 L48 25" stroke="#ffffff" stroke-opacity="0.32" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <text x="31" y="40" text-anchor="middle" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif" font-weight="900" font-size="25" letter-spacing="-1" fill="#ffffff">DG</text>
                <circle cx="51" cy="15" r="4.2" fill="#34d399"/>
              </svg>
            </span>

            <span class="flex flex-col leading-none whitespace-nowrap">
              <span class="dg-brand-name text-lg sm:text-xl font-extrabold tracking-tight text-white flex items-center">
                <span>dginfotech</span><span class="dg-brand-ai bg-gradient-to-r from-indigo-400 via-purple-400 to-emerald-400 bg-clip-text text-transparent">.ai</span>
              </span>
              <span class="dg-brand-sub text-[10px] font-semibold tracking-widest uppercase text-slate-400 mt-0.5 group-hover:text-indigo-300 transition">
                Creator &amp; Web Intelligence
              </span>
            </span>
          </a>

          <p class="text-xs sm:text-sm text-slate-400 leading-relaxed">
            Real-time YouTube channel intelligence, viral outlier detection, blended Long-Form &amp; Shorts RPM modeling, and multi-year growth forecasting.
          </p>

          <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-[11px] font-semibold">
            <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
            <span>YouTube Data API v3 &bull; Live Telemetry</span>
          </div>
        </div>

        <!-- Creator Tools Column -->
        <div class="space-y-3">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-200">Creator Tools</h3>
          <ul class="space-y-2.5 text-xs sm:text-sm">
            <li><a href="/" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Channel Audit &amp; Analyzer</a></li>
            <li><a href="/compare" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Compare Channels Side-by-Side</a></li>
            <li><a href="/revenue-estimator" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">YouTube Revenue &amp; RPM Estimator</a></li>
            <li><a href="/outliers-seo" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Viral Outliers &amp; SEO Scanner</a></li>
            <li><a href="/growth-forecaster" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">1/3/5-Year Growth Forecaster</a></li>
          </ul>
        </div>

        <!-- Rankings & Intelligence Column -->
        <div class="space-y-3">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-200">Rankings &amp; Intelligence</h3>
          <ul class="space-y-2.5 text-xs sm:text-sm">
            <li><a href="/directory" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Audited Channels Directory</a></li>
            <li><a href="/top-channels" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Top YouTube Channels</a></li>
            <li><a href="/niche-benchmarks" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Niche &amp; Country RPM Benchmarks</a></li>
            <li><a href="/top-websites" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Live Domain &amp; Website Checker</a></li>
            <li><a href="/sitemap.xml" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">XML Sitemap</a></li>
          </ul>
        </div>

        <!-- Account & Legal Column -->
        <div class="space-y-3">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-200">Account &amp; Legal</h3>
          <ul class="space-y-2.5 text-xs sm:text-sm">
            <li><a href="/login" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Sign In / Sign Up</a></li>
            <li><a href="/dashboard" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Dashboard &amp; Watchlist</a></li>
            <li><a href="/methodology" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Analytics Methodology</a></li>
            <li><a href="/pricing" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Pricing &amp; Plans</a></li>
            <li><a href="/privacy-policy" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Privacy Policy</a></li>
            <li><a href="/terms" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Terms of Service</a></li>
<li><a href="/contact" class="dg-footer-link inline-flex items-center gap-1.5 hover:text-indigo-400 transition">Contact Support</a></li>
            <li><a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" class="dg-footer-link inline-flex items-center gap-1.5 text-indigo-400 hover:text-indigo-300 transition"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a></li>
          </ul>
        </div>
      </div>

      <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
        <p>&copy; <?= date('Y') ?> dginfotech.ai — Creator &amp; Web Intelligence Platform. All rights reserved.</p>
        <p>Built for creators, analysts &amp; digital publishers.</p>
      </div>
    </div>
  </footer>

  <!-- Pure-CSS Site-Wide Uniform Width, CLS-Safe Ad Slot Containers, Unified FAQ Card Box, Dual-Theme Button System & 20px Vertical Rhythm -->
  <style id="dg-unified-faq-styles">
    .dg-faq-item summary::-webkit-details-marker {
      display: none;
    }
    .dg-faq-item summary {
      list-style: none;
    }
    .dg-faq-chevron {
      transition: transform 0.2s ease;
    }
    .dg-faq-item[open] .dg-faq-chevron {
      transform: rotate(180deg);
    }
    .dg-trajectory-2x2 {
      display: grid !important;
      grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
      gap: 1rem !important;
      width: 100% !important;
    }
    @media (max-width: 639px) {
      .dg-trajectory-2x2 {
        grid-template-columns: minmax(0, 1fr) !important;
      }
    }

    /* CLS-Safe Fixed-Height Ad Slot Containers */
    .dg-ad-slot-container {
      box-sizing: border-box !important;
      width: calc(100% - 2rem) !important;
      max-width: 76rem !important;
      min-height: 100px;
      margin: 1.25rem auto 0 auto !important;
      border-radius: 1.25rem;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }
    @media (min-width: 640px) {
      .dg-ad-slot-container {
        width: calc(100% - 3rem) !important;
      }
    }
    @media (min-width: 1024px) {
      .dg-ad-slot-container {
        width: calc(100% - 4rem) !important;
      }
    }

    /* 1. Eliminate excess bottom padding on <main> so footer sits at a uniform 20px gap */
    main {
      padding-bottom: 0 !important;
      margin-bottom: 0 !important;
    }

    /* 2. Exact card width matching `max-w-7xl (80rem) minus px-4 / sm:px-6 / lg:px-8` across EVERY top-level page container */
    main > section:not(:has(input[type="password"])),
    main > div[class*="max-w-"]:not(:has(input[type="password"])),
    #dg-title-optimizer-section,
    #dg-format-videos-section,
    #dg-growth-chart-section,
    #dg-daily-history-section,
    #dg-unified-faq-wrapper,
    .dg-bottom-static-section {
      box-sizing: border-box !important;
      width: calc(100% - 2rem) !important;
      max-width: 76rem !important;
      margin-left: auto !important;
      margin-right: auto !important;
    }
    @media (min-width: 640px) {
      main > section:not(:has(input[type="password"])),
      main > div[class*="max-w-"]:not(:has(input[type="password"])),
      #dg-title-optimizer-section,
      #dg-format-videos-section,
      #dg-growth-chart-section,
      #dg-daily-history-section,
      #dg-unified-faq-wrapper,
      .dg-bottom-static-section {
        width: calc(100% - 3rem) !important;
      }
    }
    @media (min-width: 1024px) {
      main > section:not(:has(input[type="password"])),
      main > div[class*="max-w-"]:not(:has(input[type="password"])),
      #dg-title-optimizer-section,
      #dg-format-videos-section,
      #dg-growth-chart-section,
      #dg-daily-history-section,
      #dg-unified-faq-wrapper,
      .dg-bottom-static-section {
        width: calc(100% - 4rem) !important;
      }
    }

    /* 3. Widen nested max-w-3xl / max-w-4xl / max-w-5xl / max-w-6xl sections to 100% of the 76rem container */
    main section section[class*="max-w-"]:not(:has(input[type="password"])),
    main section div[class*="max-w-"]:not(:has(input[type="password"])),
    main div[class*="max-w-"] section[class*="max-w-"]:not(:has(input[type="password"])),
    main div[class*="max-w-"] div[class*="max-w-"]:not(:has(input[type="password"])) {
      width: 100% !important;
      max-width: 100% !important;
      margin-left: 0 !important;
      margin-right: 0 !important;
    }

    /* Ensure inner direct card inside any section fills 100% of that exact 76rem width */
    main > section > div[class*="rounded-"],
    main > div[class*="max-w-"] > div[class*="rounded-"],
    main section section > div[class*="rounded-"],
    main div[class*="max-w-"] section > div[class*="rounded-"],
    .dg-bottom-static-section > div[class*="rounded-"] {
      width: 100% !important;
      max-width: 100% !important;
      margin-left: 0 !important;
      margin-right: 0 !important;
    }

    /* 4. Uniform 20px (1.25rem) vertical gap between all stacked sections & footer */
    main > section + section:not(.dg-static-faq-card),
    main > div[class*="max-w-"] + section:not(.dg-static-faq-card),
    main > section + div[class*="max-w-"]:not(.dg-static-faq-card),
    main > div[class*="max-w-"] + div[class*="max-w-"]:not(.dg-static-faq-card),
    main section + section:not(.dg-static-faq-card),
    #dg-title-optimizer-section,
    #dg-format-videos-section,
    #dg-growth-chart-section,
    #dg-daily-history-section,
    #dg-unified-faq-wrapper,
    .dg-bottom-static-section {
      margin-top: 1.25rem !important;
      margin-bottom: 0 !important;
    }

    /* 5. Restored Rounded Card Styling & Balanced Inner Padding for Static "Frequently asked questions" Cards across ALL pages */
    .dg-static-faq-card,
    main .dg-static-faq-card {
      box-sizing: border-box !important;
      padding: 2rem !important;
      margin-top: 1.25rem !important;
      margin-bottom: 0 !important;
      border-radius: 1.5rem !important;
      border: 1px solid rgba(30, 41, 59, 0.9) !important;
      background-color: rgba(15, 23, 42, 0.72) !important;
      box-shadow: 0 12px 30px -10px rgba(2, 6, 23, 0.55) !important;
    }
    
    html.dark .dg-static-faq-card,
    html.dark main .dg-static-faq-card,
    html[data-theme="dark"] .dg-static-faq-card {
      background-color: rgba(15, 23, 42, 0.85) !important;
      border-color: rgba(51, 65, 85, 0.85) !important;
      color: #f1f5f9 !important;
    }
    html.dark .dg-static-faq-card summary,
    html.dark .dg-static-faq-card p,
    html.dark .dg-static-faq-card h2,
    html.dark .dg-static-faq-card h3 {
      color: #e2e8f0 !important;
    }

    html.light .dg-static-faq-card,
    html.light main .dg-static-faq-card,
    html.light-theme .dg-static-faq-card,
    html.light-theme main .dg-static-faq-card,
    html[data-theme="light"] .dg-static-faq-card {
      background-color: #ffffff !important;
      border: 1px solid #e2e8f0 !important;
      box-shadow: 0 8px 24px -8px rgba(15, 23, 42, 0.08) !important;
    }
    @media (max-width: 639px) {
      .dg-static-faq-card,
      main .dg-static-faq-card {
        padding: 1.5rem !important;
      }
    }
    .dg-static-faq-card > h2,
    .dg-static-faq-card > h3,
    .dg-static-faq-heading {
      font-size: 1.25rem !important;
      line-height: 1.75rem !important;
      font-weight: 800 !important;
      letter-spacing: -0.015em !important;
      margin-top: 0 !important;
      margin-bottom: 1rem !important;
    }
    .dg-static-faq-card details {
      padding-top: 1rem !important;
      padding-bottom: 1rem !important;
      margin: 0 !important;
    }
    .dg-static-faq-card details:last-child {
      padding-bottom: 0.25rem !important;
      border-bottom: none !important;
    }
    .dg-static-faq-card details > summary {
      font-size: 0.9375rem !important;
      line-height: 1.45rem !important;
      font-weight: 600 !important;
      padding: 0 !important;
    }
    .dg-static-faq-card details > p,
    .dg-static-faq-card details > div {
      font-size: 0.875rem !important;
      line-height: 1.5rem !important;
      margin-top: 0.625rem !important;
      margin-bottom: 0 !important;
      padding-right: 1.5rem !important;
    }
    .dg-static-faq-card details > summary > span:last-child,
    .dg-static-faq-card details > summary > svg:last-child {
      border: none !important;
      background: transparent !important;
      box-shadow: none !important;
      width: 1rem !important;
      height: 1rem !important;
      padding: 0 !important;
    }

    /* 6. Guarantee balanced inner padding on feature/step cards */
    #dg-bottom-static-how .grid > div[class*="rounded-"],
    main div[class*="rounded-2xl"][class*="border"] {
      padding: 1.5rem !important;
    }

    /* 7. Consistent 24px (1.5rem) rounded corners on major outer cards across all pages */
    main section > div.rounded-2xl,
    main > div[class*="max-w-"] > div.rounded-2xl,
    main > div.rounded-2xl {
      border-radius: 1.5rem !important;
    }

    /* 8. High-Contrast Dual-Theme Primary Buttons */
    .dg-brand-badge,
    header a[href="/"] > span:first-child,
    footer a[href="/"] > span:first-child {
      background-image: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%) !important;
      color: #ffffff !important;
      box-shadow: 0 4px 12px -2px rgba(79, 70, 229, 0.4) !important;
    }

    a[class*="bg-indigo-600"],
    button[class*="bg-indigo-600"]:not([data-lang]):not([data-locale]),
    a[class*="bg-indigo-500"],
    button[class*="bg-indigo-500"]:not([data-lang]):not([data-locale]),
    a[class*="from-indigo-"],
    button[class*="from-indigo-"],
    a[class*="bg-violet-"],
    button[class*="bg-violet-"],
    table a[class*="bg-indigo-"],
    table button[class*="bg-indigo-"],
    table td a[class*="rounded-"],
    html.light a[class*="bg-indigo-"],
    html.light button[class*="bg-indigo-"]:not([data-lang]):not([data-locale]),
    html.light a[class*="from-indigo-"],
    html.light button[class*="from-indigo-"],
    html.light table a[class*="bg-indigo-"],
    html.light table button[class*="bg-indigo-"],
    html.light table td a[class*="rounded-"],
    html.light-theme a[class*="bg-indigo-"],
    html.light-theme button[class*="bg-indigo-"]:not([data-lang]):not([data-locale]),
    html.light-theme table a[class*="bg-indigo-"],
    html.light-theme table button[class*="bg-indigo-"],
    html.light-theme table td a[class*="rounded-"] {
      background-image: linear-gradient(135deg, #4f46e5 0%, #6d28d9 100%) !important;
      background-color: #4f46e5 !important;
      color: #ffffff !important;
      border: 1px solid rgba(255, 255, 255, 0.16) !important;
      box-shadow: 0 6px 16px -4px rgba(79, 70, 229, 0.38) !important;
      font-weight: 700 !important;
      transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease !important;
    }

    a[class*="bg-indigo-"]:hover,
    button[class*="bg-indigo-"]:not([data-lang]):not([data-locale]):hover,
    a[class*="from-indigo-"]:hover,
    button[class*="from-indigo-"]:hover,
    table a[class*="bg-indigo-"]:hover,
    table button[class*="bg-indigo-"]:hover,
    table td a[class*="rounded-"]:hover {
      filter: brightness(1.08) !important;
      transform: translateY(-1px) !important;
      box-shadow: 0 10px 20px -4px rgba(79, 70, 229, 0.48) !important;
      color: #ffffff !important;
    }

    a[class*="bg-indigo-"] *,
    button[class*="bg-indigo-"]:not([data-lang]):not([data-locale]) *,
    a[class*="from-indigo-"] *,
    button[class*="from-indigo-"] *,
    table a[class*="bg-indigo-"] *,
    table button[class*="bg-indigo-"] *,
    table td a[class*="rounded-"] * {
      color: #ffffff !important;
    }

    /* 9. Compact Uniform 40px Height & Vertical Centering for Channel Header Action Buttons */
    .dg-channel-action-bar,
    main div:has(> #dg-watchlist-action-btn) {
      display: flex !important;
      flex-wrap: wrap !important;
      align-items: center !important;
      gap: 0.625rem !important;
    }
    .dg-channel-action-bar > a,
    .dg-channel-action-bar > button,
    main div:has(> #dg-watchlist-action-btn) > a,
    main div:has(> #dg-watchlist-action-btn) > button {
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      gap: 0.375rem !important;
      height: 2.5rem !important;
      min-height: 2.5rem !important;
      max-height: 2.5rem !important;
      padding: 0 1rem !important;
      border-radius: 0.75rem !important;
      font-size: 0.8125rem !important;
      line-height: 1 !important;
      white-space: nowrap !important;
      vertical-align: middle !important;
    }

    /* 10. Polished Footer Link Hover & Dual-Theme Contrast */
    footer .dg-footer-link {
      transition: transform 0.15s ease, color 0.15s ease;
    }
    footer .dg-footer-link:hover {
      transform: translateX(3px);
    }
  </style>

  <!-- Master Light Mode Override Stylesheet -->
  <style id="dg-light-theme-overrides">
    html.light,
    html.light body,
    html.light-theme,
    html.light-theme body,
    body.light,
    html[data-theme="light"],
    html[data-theme="light"] body {
      background-color: #f8fafc !important;
      color: #0f172a !important;
    }

    html.light header,
    html.light nav,
    html.light-theme header,
    html.light-theme nav,
    body.light header,
    body.light nav,
    html[data-theme="light"] header,
    html[data-theme="light"] nav {
      background-color: rgba(255, 255, 255, 0.96) !important;
      border-color: #e2e8f0 !important;
      color: #0f172a !important;
    }

    html.light header a:not([class*="bg-indigo-"]):not([class*="from-indigo-"]),
    html.light nav a:not([class*="bg-indigo-"]):not([class*="from-indigo-"]),
    html.light-theme header a:not([class*="bg-indigo-"]):not([class*="from-indigo-"]),
    html.light-theme nav a:not([class*="bg-indigo-"]):not([class*="from-indigo-"]) {
      color: #1e293b !important;
    }

    html.light header a:not([class*="bg-indigo-"]):not([class*="from-indigo-"]):hover,
    html.light nav a:not([class*="bg-indigo-"]):not([class*="from-indigo-"]):hover {
      color: #4f46e5 !important;
    }

    html.light .dg-nav-pill,
    html.light .dg-signin-link,
    html.light [data-theme-toggle],
    html.light main button[class*="bg-slate-800"],
    html.light main a[class*="bg-slate-800"],
    html.light-theme .dg-nav-pill,
    html.light-theme .dg-signin-link,
    html.light-theme [data-theme-toggle],
    html.light-theme main button[class*="bg-slate-800"],
    html.light-theme main a[class*="bg-slate-800"] {
      background-color: #f1f5f9 !important;
      border: 1px solid #cbd5e1 !important;
      color: #1e293b !important;
      box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
    }
    html.light .dg-nav-pill:hover,
    html.light .dg-signin-link:hover,
    html.light [data-theme-toggle]:hover,
    html.light main button[class*="bg-slate-800"]:hover,
    html.light main a[class*="bg-slate-800"]:hover,
    html.light-theme .dg-nav-pill:hover,
    html.light-theme [data-theme-toggle]:hover,
    html.light-theme main button[class*="bg-slate-800"]:hover {
      background-color: #eef2ff !important;
      border-color: #a5b4fc !important;
      color: #4338ca !important;
    }

    html.light [class*="bg-slate-950"],
    html.light [class*="bg-slate-900"],
    html.light-theme [class*="bg-slate-950"],
    html.light-theme [class*="bg-slate-900"],
    html[data-theme="light"] [class*="bg-slate-950"],
    html[data-theme="light"] [class*="bg-slate-900"] {
      background-color: #ffffff !important;
      border-color: #e2e8f0 !important;
      color: #0f172a !important;
      box-shadow: 0 6px 20px -8px rgba(15, 23, 42, 0.08) !important;
    }

    html.light [class*="bg-slate-800"]:not(button):not(a),
    html.light-theme [class*="bg-slate-800"]:not(button):not(a),
    html[data-theme="light"] [class*="bg-slate-800"]:not(button):not(a) {
      background-color: #f1f5f9 !important;
      border-color: #cbd5e1 !important;
      color: #0f172a !important;
    }

    html.light [class*="from-slate-9"],
    html.light [class*="via-indigo-950"],
    html.light [class*="via-slate-9"],
    html.light [class*="to-slate-9"],
    html.light-theme [class*="from-slate-9"],
    html.light-theme [class*="via-indigo-950"],
    html.light-theme [class*="to-slate-9"] {
      background-image: linear-gradient(135deg, #ffffff 0%, #f1f5ff 55%, #f8fafc 100%) !important;
      background-color: #ffffff !important;
      border-color: #cbd5e1 !important;
      color: #0f172a !important;
      box-shadow: 0 12px 30px -10px rgba(15, 23, 42, 0.08) !important;
    }

    html.light a.bg-amber-500,
    html.light button.bg-amber-500,
    html.light-theme a.bg-amber-500,
    html.light-theme button.bg-amber-500 {
      color: #0f172a !important;
    }

    html.light [data-lang-menu],
    html.light-theme [data-lang-menu],
    html.light #lang-menu,
    html.light #language-menu,
    html.light [id*="lang-menu"],
    html.light [id*="lang-dropdown"],
    html.light header [role="menu"],
    html[data-theme="light"] [data-lang-menu] {
      background: #ffffff !important;
      background-color: #ffffff !important;
      background-image: none !important;
      color: #0f172a !important;
      border: 1px solid #cbd5e1 !important;
      box-shadow: 0 16px 32px -8px rgba(15, 23, 42, 0.16) !important;
    }

    html.light [data-lang-menu] button,
    html.light-theme [data-lang-menu] button,
    html.light [id*="lang-menu"] button,
    html.light header [role="menu"] button {
      background: transparent !important;
      background-color: transparent !important;
      background-image: none !important;
      color: #0f172a !important;
    }

    html.light [data-lang-menu] *,
    html.light-theme [data-lang-menu] *,
    html.light [id*="lang-menu"] *,
    html.light header [role="menu"] * {
      color: #0f172a !important;
    }

    html.light [data-lang-menu] button:hover,
    html.light-theme [data-lang-menu] button:hover,
    html.light [id*="lang-menu"] button:hover {
      background-color: #eef2ff !important;
      color: #4338ca !important;
    }

    html.light [data-lang-menu] button:hover *,
    html.light-theme [data-lang-menu] button:hover * {
      color: #4338ca !important;
    }

    html.light h1,
    html.light h2,
    html.light h3,
    html.light h4,
    html.light .text-slate-100,
    html.light .text-slate-200,
    html.light-theme h1,
    html.light-theme h2,
    html.light-theme h3,
    html.light-theme h4,
    html.light-theme .text-slate-100,
    html.light-theme .text-slate-200 {
      color: #0f172a !important;
    }

    html.light .text-white:not(.dg-brand-badge):not([class*="bg-indigo-"]):not([class*="from-indigo-"]):not([class*="bg-violet-"]),
    html.light-theme .text-white:not(.dg-brand-badge):not([class*="bg-indigo-"]):not([class*="from-indigo-"]):not([class*="bg-violet-"]) {
      color: #0f172a !important;
    }

    html.light .text-amber-200,
    html.light .text-amber-300,
    html.light .text-amber-400,
    html.light .text-yellow-200,
    html.light .text-yellow-300,
    html.light .text-yellow-400,
    html.light-theme .text-amber-200,
    html.light-theme .text-amber-300,
    html.light-theme .text-amber-400,
    html.light-theme .text-yellow-200,
    html.light-theme .text-yellow-300,
    html.light-theme .text-yellow-400 {
      color: #92400e !important;
    }

    html.light [class*="bg-amber-500/"],
    html.light [class*="bg-yellow-500/"],
    html.light-theme [class*="bg-amber-500/"],
    html.light-theme [class*="bg-yellow-500/"] {
      background-color: #fef3c7 !important;
      border-color: #f59e0b !important;
      color: #92400e !important;
    }

    html.light .text-purple-200,
    html.light .text-purple-300,
    html.light .text-purple-400,
    html.light .text-fuchsia-300,
    html.light-theme .text-purple-200,
    html.light-theme .text-purple-300,
    html.light-theme .text-purple-400,
    html.light-theme .text-fuchsia-300 {
      color: #6d28d9 !important;
    }

    html.light .text-pink-200,
    html.light .text-pink-300,
    html.light .text-pink-400,
    html.light .text-rose-200,
    html.light .text-rose-300,
    html.light .text-rose-400,
    html.light-theme .text-pink-200,
    html.light-theme .text-pink-300,
    html.light-theme .text-pink-400,
    html.light-theme .text-rose-200,
    html.light-theme .text-rose-300,
    html.light-theme .text-rose-400 {
      color: #be123c !important;
    }

    html.light [class*="bg-purple-500/"],
    html.light [class*="bg-fuchsia-500/"],
    html.light-theme [class*="bg-purple-500/"],
    html.light-theme [class*="bg-fuchsia-500/"] {
      background-color: #f3e8ff !important;
      border-color: #c084fc !important;
      color: #6d28d9 !important;
    }

    html.light [class*="bg-rose-500/"],
    html.light [class*="bg-pink-500/"],
    html.light-theme [class*="bg-rose-500/"],
    html.light-theme [class*="bg-pink-500/"] {
      background-color: #ffe4e6 !important;
      border-color: #fb7185 !important;
      color: #be123c !important;
    }

    html.light .text-indigo-300,
    html.light .text-indigo-400,
    html.light .text-cyan-300,
    html.light .text-cyan-400,
    html.light-theme .text-indigo-300,
    html.light-theme .text-indigo-400,
    html.light-theme .text-cyan-300,
    html.light-theme .text-cyan-400 {
      color: #4338ca !important;
    }

    html.light .text-emerald-300,
    html.light .text-emerald-400,
    html.light-theme .text-emerald-300,
    html.light-theme .text-emerald-400 {
      color: #047857 !important;
    }

    html.light .text-slate-300,
    html.light .text-slate-400,
    html.light-theme .text-slate-300,
    html.light-theme .text-slate-400 {
      color: #475569 !important;
    }

    html.light .text-slate-500,
    html.light-theme .text-slate-500 {
      color: #64748b !important;
    }

    html.light input,
    html.light select,
    html.light textarea,
    html.light-theme input,
    html.light-theme select,
    html.light-theme textarea {
      background-color: #ffffff !important;
      border-color: #cbd5e1 !important;
      color: #0f172a !important;
    }

    html.light input::placeholder,
    html.light-theme input::placeholder {
      color: #64748b !important;
    }

    html.light table thead tr,
    html.light table th,
    html.light-theme table thead tr,
    html.light-theme table th {
      background-color: #f1f5f9 !important;
      color: #0f172a !important;
      border-color: #cbd5e1 !important;
    }

    html.light table td:not(:has(a[class*="bg-indigo-"])):not(:has(button[class*="bg-indigo-"])),
    html.light table tbody tr,
    html.light-theme table td:not(:has(a[class*="bg-indigo-"])):not(:has(button[class*="bg-indigo-"])),
    html.light-theme table tbody tr {
      color: #0f172a !important;
      border-color: #e2e8f0 !important;
    }

    html.light details.dg-faq-item,
    html.light summary,
    html.light-theme details.dg-faq-item,
    html.light-theme summary {
      background-color: transparent !important;
      color: #0f172a !important;
      border-color: #e2e8f0 !important;
    }

    html.light footer.dg-footer,
    html.light-theme footer.dg-footer,
    html[data-theme="light"] footer.dg-footer {
      background-image: linear-gradient(180deg, #ffffff 0%, #f1f5ff 100%) !important;
      background-color: #ffffff !important;
      border-top: 1px solid #cbd5e1 !important;
      color: #334155 !important;
      box-shadow: 0 -8px 24px -12px rgba(15, 23, 42, 0.08) !important;
    }

    html.light footer.dg-footer h3,
    html.light footer.dg-footer a:not([class*="bg-indigo-"]),
    html.light-theme footer.dg-footer h3,
    html.light-theme footer.dg-footer a:not([class*="bg-indigo-"]) {
      color: #0f172a !important;
    }

    html.light footer.dg-footer a.dg-footer-link:hover,
    html.light-theme footer.dg-footer a.dg-footer-link:hover {
      color: #4f46e5 !important;
    }

    html.light footer.dg-footer .border-slate-800\/80,
    html.light-theme footer.dg-footer .border-slate-800\/80 {
      border-color: #cbd5e1 !important;
    }
  </style>

  <?php if (file_exists(__DIR__ . '/app.js')): ?>
    <script src="/app.js?v=<?= filemtime(__DIR__ . '/app.js') ?>" defer></script>
  <?php endif; ?>

  <!-- Phase 3 Retention Suite (<=100 Char Titles & <=500 Char Tags) + Compact Centered Channel Action Buttons + Restored Rounded FAQ Cards + Per-Page Query Tracking + Outlier Format Filter + Compare Quick Matchup + 2x2 Grids + /channel/@handle URL Sync + Format Split + Chart.js Growth Visualization + Daily/Monthly Ledger -->
  <script>
    (function () {
      var STORAGE_KEYS = ['dg_theme', 'theme', 'color-theme'];
      var lastAuditData = null;
      var isSyncingDom = false;
      var ledgerMode = 'daily';
      var ledgerExpanded = false;
      var chartMetric = 'views';
      var growthChartInstance = null;
      var videoSortTab = 'top';
      var videoFormatTab = 'all';
      var outlierFormatTab = 'all';
      var formatTimeframe = 'YTD';

      function isChannelAuditPage() {
        var path = (window.location.pathname || '/').replace(/\/+$/, '') || '/';
        return path === '/' || path === '/index.php' || path.indexOf('/channel/') === 0;
      }

      function fmtNum(n) {
        var num = Number(n || 0);
        return isNaN(num) ? '0' : num.toLocaleString('en-US');
      }

      function fmtCompact(n) {
        var num = Number(n || 0);
        if (num >= 1e9) return (num / 1e9).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1') + 'B';
        if (num >= 1e6) return (num / 1e6).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1') + 'M';
        if (num >= 1e3) return (num / 1e3).toFixed(2).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1') + 'K';
        return fmtNum(num);
      }

      function escHtml(s) {
        return String(s == null ? '' : s)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;');
      }

      function formatJoinDate(iso) {
        if (!iso) return 'an undisclosed date';
        var d = new Date(iso);
        if (isNaN(d.getTime())) return iso;
        return d.toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric' });
      }

      function getSavedTheme() {
        for (var i = 0; i < STORAGE_KEYS.length; i++) {
          try {
            var val = localStorage.getItem(STORAGE_KEYS[i]);
            if (val === 'light' || val === 'dark') return val;
          } catch (e) {}
        }
        return (document.documentElement.classList.contains('light') || document.documentElement.classList.contains('light-theme')) ? 'light' : 'dark';
      }

      function syncLanguageMenuTheme(isLight) {
        var candidates = document.querySelectorAll(
          '[data-lang-menu], #lang-menu, #language-menu, #lang-dropdown, #language-dropdown, [id*="lang-menu"], [id*="lang-dropdown"], header [role="menu"]'
        );
        candidates.forEach(function (menu) {
          if (isLight) {
            menu.style.setProperty('background', '#ffffff', 'important');
            menu.style.setProperty('background-color', '#ffffff', 'important');
            menu.style.setProperty('background-image', 'none', 'important');
            menu.style.setProperty('color', '#0f172a', 'important');
            menu.style.setProperty('border-color', '#cbd5e1', 'important');
            menu.querySelectorAll('a, button, li, span, div').forEach(function (el) {
              el.style.setProperty('background-image', 'none', 'important');
              el.style.setProperty('color', '#0f172a', 'important');
            });
          } else {
            menu.style.removeProperty('background');
            menu.style.removeProperty('background-color');
            menu.style.removeProperty('background-image');
            menu.style.removeProperty('color');
            menu.style.removeProperty('border-color');
            menu.querySelectorAll('a, button, li, span, div').forEach(function (el) {
              el.style.removeProperty('background-image');
              el.style.removeProperty('background-color');
              el.style.removeProperty('color');
            });
          }
        });
      }

      function applyDgTheme(mode) {
        var isLight = (mode === 'light');
        var html = document.documentElement;
        var body = document.body;

        html.classList.toggle('light', isLight);
        html.classList.toggle('light-theme', isLight);
        html.classList.toggle('dark', !isLight);
        html.setAttribute('data-theme', isLight ? 'light' : 'dark');
        html.style.backgroundColor = isLight ? '#f8fafc' : '#090d16';
        html.style.colorScheme = isLight ? 'light' : 'dark';

        if (body) {
          body.classList.toggle('light', isLight);
          body.classList.toggle('dark', !isLight);
          body.style.backgroundColor = isLight ? '#f8fafc' : '#090d16';
        }

        for (var i = 0; i < STORAGE_KEYS.length; i++) {
          try { localStorage.setItem(STORAGE_KEYS[i], mode); } catch (e) {}
        }

        document.querySelectorAll('[data-theme-sun]').forEach(function (el) { el.classList.toggle('hidden', isLight); });
        document.querySelectorAll('[data-theme-moon]').forEach(function (el) { el.classList.toggle('hidden', !isLight); });
        document.querySelectorAll('[data-theme-label]').forEach(function (el) { el.textContent = isLight ? 'Dark' : 'Light'; });

        syncLanguageMenuTheme(isLight);
        normalizeStaticFaqCards();
        if (lastAuditData && isChannelAuditPage()) {
          renderGrowthChartSection(lastAuditData);
        }
      }

      window.applyDgTheme = applyDgTheme;
      window.toggleTheme = function () {
        var currentlyLight = document.documentElement.classList.contains('light') ||
                             document.documentElement.classList.contains('light-theme') ||
                             document.documentElement.getAttribute('data-theme') === 'light';
        applyDgTheme(currentlyLight ? 'dark' : 'light');
      };

      function extractYouTubeId(url) {
        if (!url) return '';
        var m = String(url).match(/(?:[?&]v=|\/shorts\/|youtu\.be\/)([A-Za-z0-9_-]{11})/);
        return m ? m[1] : '';
      }

      function enhanceOutlierCardsWithFormatFilter(payload) {
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var headings = mainEl.querySelectorAll('h2, h3');
        var headingEl = null;
        for (var i = 0; i < headings.length; i++) {
          if (/Top\s+Performing\s*&\s*Outlier\s+Videos/i.test((headings[i].textContent || '').trim())) {
            headingEl = headings[i];
            break;
          }
        }
        if (!headingEl) return;

        var headerBar = headingEl.parentElement;
        var cardWrapper = headerBar ? headerBar.parentElement : null;
        if (!headerBar || !cardWrapper) return;

        var shortById = {};
        if (payload && Array.isArray(payload.videos)) {
          payload.videos.forEach(function (v) {
            var vid = v.id || extractYouTubeId(v.url || '');
            if (vid) shortById[vid] = Boolean(v.isShort);
          });
        }

        var gridEl = null;
        var divs = cardWrapper.querySelectorAll('div');
        for (var g = 0; g < divs.length; g++) {
          if (divs[g].querySelector('a[href*="youtube.com/watch"], a[href*="youtu.be/"], a[href*="/shorts/"]') && divs[g].children.length >= 1) {
            var firstChild = divs[g].children[0];
            if (firstChild && firstChild.querySelector('a[href*="youtube.com/watch"], a[href*="youtu.be/"], a[href*="/shorts/"]')) {
              gridEl = divs[g];
              break;
            }
          }
        }
        if (!gridEl) return;

        var cards = Array.prototype.slice.call(gridEl.children);
        var totalAll = 0, totalLong = 0, totalShorts = 0;

        cards.forEach(function (card) {
          var link = card.querySelector('a[href*="youtube.com/watch"], a[href*="youtu.be/"], a[href*="/shorts/"]');
          var href = link ? (link.getAttribute('href') || '') : '';
          var vid = extractYouTubeId(href);
          var isShort = false;

          if (vid && Object.prototype.hasOwnProperty.call(shortById, vid)) {
            isShort = shortById[vid];
          } else if (/\/shorts\//i.test(href) || /#shorts\b/i.test(card.textContent || '')) {
            isShort = true;
          }

          card.setAttribute('data-dg-video-format', isShort ? 'shorts' : 'long');
          totalAll++;
          if (isShort) totalShorts++;
          else totalLong++;
        });

        var filterBar = document.getElementById('dg-outlier-format-filter-bar');
        if (!filterBar) {
          filterBar = document.createElement('div');
          filterBar.id = 'dg-outlier-format-filter-bar';
          filterBar.className = 'inline-flex items-center p-1 rounded-xl bg-slate-950/90 border border-slate-800 gap-1';

          var rightSide = headerBar.children.length > 1 ? headerBar.children[1] : null;
          if (rightSide && rightSide !== headingEl) {
            var rightWrap = document.createElement('div');
            rightWrap.className = 'flex flex-wrap items-center gap-3';
            headerBar.insertBefore(rightWrap, rightSide);
            rightWrap.appendChild(filterBar);
            rightWrap.appendChild(rightSide);
          } else {
            headerBar.appendChild(filterBar);
          }
        }

        function pillCls(active) {
          return active
            ? 'px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow cursor-pointer transition'
            : 'dg-nav-pill px-3 py-1 rounded-lg text-xs font-semibold text-slate-300 hover:text-white cursor-pointer transition';
        }

        filterBar.innerHTML =
          '<button type="button" data-dg-outlier-fmt="all" class="' + pillCls(outlierFormatTab === 'all') + '">All (' + totalAll + ')</button>' +
          '<button type="button" data-dg-outlier-fmt="long" class="' + pillCls(outlierFormatTab === 'long') + '">Long-form (' + totalLong + ')</button>' +
          '<button type="button" data-dg-outlier-fmt="shorts" class="' + pillCls(outlierFormatTab === 'shorts') + '">Shorts (' + totalShorts + ')</button>';

        var visibleCount = 0;
        cards.forEach(function (card) {
          var fmt = card.getAttribute('data-dg-video-format') || 'long';
          var show = (outlierFormatTab === 'all') || (outlierFormatTab === fmt);
          card.style.display = show ? '' : 'none';
          if (show) visibleCount++;
        });

        var emptyNotice = document.getElementById('dg-outlier-empty-notice');
        if (visibleCount === 0 && totalAll > 0) {
          if (!emptyNotice) {
            emptyNotice = document.createElement('div');
            emptyNotice.id = 'dg-outlier-empty-notice';
            emptyNotice.className = 'col-span-full py-8 text-center text-xs sm:text-sm text-slate-400';
            gridEl.appendChild(emptyNotice);
          }
          emptyNotice.textContent = outlierFormatTab === 'shorts'
            ? 'No Shorts found in the last 30 uploads.'
            : 'No long-form videos found in the last 30 uploads.';
          emptyNotice.style.display = '';
        } else if (emptyNotice) {
          emptyNotice.style.display = 'none';
        }

        filterBar.querySelectorAll('[data-dg-outlier-fmt]').forEach(function (btn) {
          btn.onclick = function () {
            outlierFormatTab = btn.getAttribute('data-dg-outlier-fmt') || 'all';
            enhanceOutlierCardsWithFormatFilter(lastAuditData);
          };
        });
      }

      function injectCompareQuickMatchup() {
        var path = (window.location.pathname || '').replace(/\/+$/, '');
        if (path !== '/compare') return;
        if (document.getElementById('dg-compare-matchup-lifebeyond51')) return;

        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var spans = mainEl.querySelectorAll('span, div, p');
        for (var i = 0; i < spans.length; i++) {
          if (/Quick\s+matchups:/i.test((spans[i].textContent || '').trim()) && spans[i].children.length === 0) {
            var row = spans[i].parentElement;
            if (!row) break;
            var existingChip = row.querySelector('button, a');
            var newChip = document.createElement(existingChip ? existingChip.tagName : 'button');
            newChip.id = 'dg-compare-matchup-lifebeyond51';
            if (newChip.tagName === 'BUTTON') newChip.type = 'button';
            if (newChip.tagName === 'A') newChip.href = '/compare?a=@lifebeyond51&b=@dgbhaktideep';
            newChip.className = existingChip
              ? existingChip.className
              : 'px-3 py-1 rounded-full bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-medium text-slate-300 transition cursor-pointer';
            newChip.setAttribute('data-a', '@lifebeyond51');
            newChip.setAttribute('data-b', '@dgbhaktideep');
            newChip.setAttribute('data-channel-a', '@lifebeyond51');
            newChip.setAttribute('data-channel-b', '@dgbhaktideep');
            newChip.textContent = '@lifebeyond51 vs @dgbhaktideep';

            newChip.addEventListener('click', function (ev) {
              var inputs = mainEl.querySelectorAll('input[type="text"], input[type="search"]');
              if (inputs.length >= 2) {
                ev.preventDefault();
                inputs[0].value = '@lifebeyond51';
                inputs[1].value = '@dgbhaktideep';
                inputs[0].dispatchEvent(new Event('input', { bubbles: true }));
                inputs[1].dispatchEvent(new Event('input', { bubbles: true }));
                var submitBtn = mainEl.querySelector('button[type="submit"], button[class*="bg-indigo-"], button[class*="from-indigo-"]');
                if (submitBtn) submitBtn.click();
              }
            });

            row.appendChild(newChip);
            break;
          }
        }
      }

      function syncChannelCleanUrl(payload) {
        if (!payload || !payload.ok || !payload.channel || !isChannelAuditPage()) return;
        var handle = (payload.channel.handle || '').trim();
        var slug = handle !== '' ? handle : (payload.channel.id || '');
        if (!slug) return;

        var targetPath = '/channel/' + encodeURIComponent(slug).replace(/%40/g, '@');
        try {
          if (window.location.pathname !== targetPath) {
            window.history.replaceState({ channel: slug }, '', targetPath);
          }
        } catch (e) {}

        if (payload.channel.title) {
          document.title = payload.channel.title + ' (' + slug + ') YouTube Channel Stats, Revenue & SEO Audit — dginfotech.ai';
        }
      }

      function autoTriggerChannelFromPath() {
        if (!isChannelAuditPage()) return;
        var path = window.location.pathname || '';
        var m = path.match(/^\/channel\/([^\/]+)\/?$/i);
        var queryParam = new URLSearchParams(window.location.search).get('q') || '';
        var targetChannel = m ? decodeURIComponent(m[1]) : queryParam;

        if (!targetChannel) return;

        var inputEl = document.querySelector('main input[type="text"], main input[type="search"], #channel-input, #search-input, input[name="q"]');
        if (inputEl) {
          inputEl.value = targetChannel;
          var formEl = inputEl.closest('form');
          if (formEl) {
            formEl.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
          } else {
            var submitBtn = document.querySelector('main button[type="submit"], #audit-btn, #search-btn');
            if (submitBtn) submitBtn.click();
          }
        }
      }

      function enforceTwoByTwoTrajectoryGrid() {
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var candidateGrids = mainEl.querySelectorAll('div');
        for (var j = 0; j < candidateGrids.length; j++) {
          var g = candidateGrids[j];
          if (g.children.length === 4) {
            var txt = g.textContent || '';
            var isForecastGrid = (/0-Year\s+Forecast/i.test(txt) && /5-Year\s+Forecast/i.test(txt)) ||
                                 (/0-YEAR\s+MILESTONE/i.test(txt) && /5-YEAR\s+MILESTONE/i.test(txt));
            if (isForecastGrid) {
              g.classList.remove('grid-cols-1', 'grid-cols-3', 'grid-cols-4', 'sm:grid-cols-3', 'md:grid-cols-3', 'md:grid-cols-4', 'lg:grid-cols-3', 'lg:grid-cols-4');
              g.classList.add('grid', 'grid-cols-1', 'sm:grid-cols-2', 'gap-4', 'dg-trajectory-2x2');
            }
          }
        }
      }

      function normalizeStaticFaqCards() {
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var isLight = document.documentElement.classList.contains('light') ||
                      document.documentElement.classList.contains('light-theme') ||
                      document.documentElement.getAttribute('data-theme') === 'light';

        var headings = mainEl.querySelectorAll('h2, h3');
        for (var i = 0; i < headings.length; i++) {
          var h = headings[i];
          if (h.closest('#dg-unified-faq-wrapper')) continue;
          if (/Frequently\s+asked\s+questions/i.test((h.textContent || '').trim())) {
            h.classList.add('dg-static-faq-heading');

            var card = h.parentElement;
            if (card && card !== mainEl && !card.querySelector('input')) {
              if (!card.querySelector('details') && card.parentElement && card.parentElement !== mainEl && card.parentElement.querySelector('details')) {
                card = card.parentElement;
              }
              card.classList.add('dg-static-faq-card', 'rounded-3xl', 'border', 'shadow-xl');
              card.style.setProperty('padding', '2rem', 'important');
              card.style.setProperty('border-radius', '1.5rem', 'important');
              card.style.removeProperty('background-color');
              card.style.removeProperty('border-color');
            }
          }
        }
      }

      function buildChannelFaqItems(payload) {
        var ch = payload.channel || {};
        var m  = payload.metrics || ch;
        var fc = payload.forecast || {};

        var name       = ch.title || 'This YouTube channel';
        var handle     = ch.handle || '';
        var subs       = Number(ch.subscribers || 0);
        var views      = Number(ch.totalViews || 0);
        var videos     = Number(ch.videoCount || 0);
        var avgViews   = Number(ch.avgViewsPerVideo || m.avgViews || 0);
        var monthlyV   = Number(ch.monthlyViews || m.monthlyViews || 0);
        var country    = ch.country || 'GLOBAL';
        var niche      = ch.niche || 'Creator & Entertainment';
        var grade      = ch.grade || m.grade || 'B';
        var gradeLabel = ch.gradeLabel || m.gradeLabel || 'Verified Channel';
        var seoScore   = Number(ch.seoScore || m.seoScore || 0);
        var engRate    = Number(ch.engagementRate || m.engagementRate || 0);
        var outliers   = Number(m.outlierCount || 0);
        var shortsPct  = Number(ch.shortsSharePct || m.shortsSharePct || 0);
        var joined     = formatJoinDate(ch.publishedAt);
        var todayStr   = new Date().toISOString().slice(0, 10);

        var isMonetized = Boolean(ch.monetized) && subs >= 1000;
        var rpm         = Number(m.rpm != null ? m.rpm : (ch.rpm || 0));
        var monthlyRev  = isMonetized ? Math.round(Number(m.monthlyRevenue != null ? m.monthlyRevenue : (ch.monthlyRevenue || 0))) : 0;
        var annualRev   = isMonetized ? Math.round(Number(m.annualRevenue != null ? m.annualRevenue : (monthlyRev * 12))) : 0;

        var y1Subs = Number(fc.year1Subs || subs);
        var y5Subs = Number(fc.year5Subs || subs);

        var incomeAnswer = isMonetized
          ? name + ' (' + handle + ') generates an estimated $' + fmtNum(monthlyRev) + ' USD per month (around $' + fmtNum(annualRev) + ' USD per year) from YouTube ad revenue, modeled on ~' + fmtCompact(monthlyV) + ' monthly views at an estimated blended RPM of $' + rpm.toFixed(2) + ' (' + shortsPct.toFixed(0) + '% Shorts view mix in ' + country + ').'
          : name + ' currently has ' + fmtNum(subs) + ' subscribers, which is below YouTube Partner Program’s 1,000-subscriber threshold required for Watch Page and Shorts ad revenue sharing—so estimated ad earnings are currently $0/month.';

        return [
          {
            q: 'How many subscribers does ' + name + ' have?',
            a: name + ' (' + handle + ') has ' + fmtNum(subs) + ' subscribers (' + fmtCompact(subs) + ') as of ' + todayStr + '.'
          },
          {
            q: 'How many views does ' + name + ' have?',
            a: name + ' has accumulated ' + fmtNum(views) + ' total lifetime views (' + fmtCompact(views) + ') across all public uploads, averaging ' + fmtNum(avgViews) + ' views per recent video.'
          },
          {
            q: 'How many videos has ' + name + ' uploaded?',
            a: name + ' has published ' + fmtNum(videos) + ' total videos on YouTube.'
          },
          {
            q: 'How much money does ' + name + ' make on YouTube?',
            a: incomeAnswer
          },
          {
            q: 'What is ' + name + '’s channel grade and SEO score?',
            a: name + ' holds a Grade ' + grade + ' (' + gradeLabel + ') rating with an average video SEO score of ' + seoScore + '/100 based on title optimization, description depth, tag coverage, and keyword alignment.'
          },
          {
            q: 'How many monthly views does ' + name + ' get?',
            a: 'Based on recent upload cadence and average view velocity, ' + name + ' generates approximately ' + fmtNum(monthlyV) + ' views (' + fmtCompact(monthlyV) + ') every 30 days.'
          },
          {
            q: 'What is ' + name + '’s engagement rate and viral outlier count?',
            a: name + ' maintains an average audience engagement rate of ' + engRate.toFixed(2) + '% (likes + comments relative to views) and has ' + outliers + ' viral outlier video(s) performing at 2x or higher above the channel’s median view baseline.'
          },
          {
            q: 'How much could ' + name + ' grow over the next 1 to 5 years?',
            a: 'At its current upload and view trajectory, ' + name + ' is projected to reach ~' + fmtCompact(y1Subs) + ' subscribers within 1 year and ~' + fmtCompact(y5Subs) + ' subscribers over a 5-year horizon.'
          },
          {
            q: 'When did ' + name + ' start YouTube?',
            a: name + ' created its YouTube channel on ' + joined + '.'
          },
          {
            q: 'What country and niche is ' + name + ' in?',
            a: name + ' is registered under country code ' + country + ' and is categorized in the ' + niche + ' niche.'
          }
        ];
      }

      function injectFaqSchema(items) {
        var existing = document.getElementById('dg-dynamic-faq-schema');
        if (existing) existing.remove();

        var schemaObj = {
          '@context': 'https://schema.org',
          '@type': 'FAQPage',
          'mainEntity': items.map(function (item) {
            return {
              '@type': 'Question',
              'name': item.q,
              'acceptedAnswer': {
                '@type': 'Answer',
                'text': item.a
              }
            };
          })
        };

        var script = document.createElement('script');
        script.id = 'dg-dynamic-faq-schema';
        script.type = 'application/ld+json';
        script.textContent = JSON.stringify(schemaObj);
        document.head.appendChild(script);
      }

      function hideLegacyStaticFaqIfPresent() {
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var headings = mainEl.querySelectorAll('h2, h3');
        for (var i = 0; i < headings.length; i++) {
          var h = headings[i];
          if (h.closest('#dg-unified-faq-wrapper')) continue;
          if (/Frequently\s+asked\s+questions/i.test((h.textContent || '').trim())) {
            var legacyCard = h.closest('.dg-static-faq-card') || h.closest('section') || h.closest('div[class*="rounded-"]');
            if (legacyCard && legacyCard !== mainEl && !legacyCard.querySelector('input')) {
              legacyCard.style.display = 'none';
            }
          }
        }
      }

      function buildDonutSvg(longPct, shortsPct) {
        var r = 28;
        var c = 2 * Math.PI * r;
        var lPct = Math.max(0, Math.min(100, Number(longPct || 0)));
        var sPct = Math.max(0, Math.min(100, Number(shortsPct || 0)));
        if (lPct === 0 && sPct === 0) {
          return (
            '<svg width="72" height="72" viewBox="0 0 72 72" class="shrink-0">' +
              '<circle cx="36" cy="36" r="' + r + '" fill="none" stroke="#334155" stroke-width="8" />' +
            '</svg>'
          );
        }
        var longDash = (lPct / 100) * c;
        var shortDash = (sPct / 100) * c;

        return (
          '<svg width="72" height="72" viewBox="0 0 72 72" class="shrink-0 -rotate-90">' +
            '<circle cx="36" cy="36" r="' + r + '" fill="none" stroke="#1e293b" stroke-width="8" />' +
            '<circle cx="36" cy="36" r="' + r + '" fill="none" stroke="#38bdf8" stroke-width="8" stroke-dasharray="' + longDash.toFixed(2) + ' ' + c.toFixed(2) + '" stroke-dashoffset="0" />' +
            '<circle cx="36" cy="36" r="' + r + '" fill="none" stroke="#fb7185" stroke-width="8" stroke-dasharray="' + shortDash.toFixed(2) + ' ' + c.toFixed(2) + '" stroke-dashoffset="' + (-longDash).toFixed(2) + '" />' +
          '</svg>'
        );
      }

      function renderFormatAndTopVideosSection(payload) {
        if (!payload || !payload.ok || !payload.channel || !isChannelAuditPage()) return;
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var container = document.getElementById('dg-format-videos-section');
        if (!container) {
          container = document.createElement('section');
          container.id = 'dg-format-videos-section';
          mainEl.appendChild(container);
        }

        var ch = payload.channel;
        var chName = escHtml(ch.title || 'Channel');
        var allVideos = Array.isArray(payload.videos) ? payload.videos.slice() : [];

        var filteredVideos = allVideos.filter(function (v) {
          var isS = Boolean(v.isShort);
          if (videoFormatTab === 'shorts') return isS;
          if (videoFormatTab === 'long') return !isS;
          return true;
        });

        filteredVideos.sort(function (a, b) {
          if (videoSortTab === 'latest') {
            return (new Date(b.publishedAt || 0).getTime()) - (new Date(a.publishedAt || 0).getTime());
          }
          return Number(b.views || 0) - Number(a.views || 0);
        });

        var topSlice = filteredVideos.slice(0, 5);
        var nowMs = Date.now();

        var videoRowsHtml = topSlice.length > 0 ? topSlice.map(function (v) {
          var views = Number(v.views || 0);
          var pubMs = v.publishedAt ? new Date(v.publishedAt).getTime() : NaN;
          var hoursAlive = !isNaN(pubMs) ? Math.max(1, (nowMs - pubMs) / 3600000) : 24;
          var vph = views / hoursAlive;
          var vphLabel = vph >= 1000 ? fmtCompact(Math.round(vph)) : (vph >= 10 ? Math.round(vph).toLocaleString('en-US') : vph.toFixed(1));
          var outRatio = Number(v.outlierRatio || 0);
          var outBadge = outRatio >= 2.0
            ? '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 border border-emerald-500/30 text-emerald-400">' + outRatio.toFixed(1) + 'x</span>'
            : '<span class="text-xs font-mono text-slate-400">' + outRatio.toFixed(1) + 'x</span>';
          var fmtPill = v.isShort
            ? '<span class="ml-1.5 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-500/15 text-rose-300 border border-rose-500/30">Short</span>'
            : '';

          return (
            '<tr class="hover:bg-slate-800/35 transition">' +
              '<td class="py-3 pr-3">' +
                '<div class="flex items-center gap-3 min-w-[200px] max-w-[300px]">' +
                  '<a href="' + escHtml(v.url || '#') + '" target="_blank" rel="noopener" class="shrink-0">' +
                    '<img src="' + escHtml(v.thumbnail || '') + '" alt="" class="w-16 h-10 rounded-lg object-cover bg-slate-800 border border-slate-700/70" loading="lazy" />' +
                  '</a>' +
                  '<div class="min-w-0">' +
                    '<a href="' + escHtml(v.url || '#') + '" target="_blank" rel="noopener" class="font-bold text-xs text-white hover:text-indigo-400 transition line-clamp-1 block">' +
                      escHtml(v.title || 'Untitled Video') +
                    '</a>' +
                    '<span class="text-[11px] text-slate-400 block mt-0.5">' + escHtml(v.date || '') + fmtPill + '</span>' +
                  '</div>' +
                '</div>' +
              '</td>' +
              '<td class="py-3 px-3 font-extrabold text-white whitespace-nowrap">' + fmtCompact(views) + '</td>' +
              '<td class="py-3 px-3 font-mono text-slate-300 whitespace-nowrap">' + vphLabel + '</td>' +
              '<td class="py-3 px-3 whitespace-nowrap">' + outBadge + '</td>' +
              '<td class="py-3 pl-3 text-right whitespace-nowrap">' +
                '<a href="' + escHtml(v.url || '#') + '" target="_blank" rel="noopener" class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-600 hover:bg-indigo-500 text-white text-[11px] font-bold transition">' +
                  'Watch &rarr;' +
                '</a>' +
              '</td>' +
            '</tr>'
          );
        }).join('') : (
          '<tr><td colspan="5" class="py-8 text-center text-xs text-slate-400">No videos found in this format filter.</td></tr>'
        );

        var cutoffMs = 0;
        var nowDate = new Date();
        if (formatTimeframe === '7D') cutoffMs = nowMs - (7 * 86400000);
        else if (formatTimeframe === '28D') cutoffMs = nowMs - (28 * 86400000);
        else if (formatTimeframe === '3M') cutoffMs = nowMs - (90 * 86400000);
        else if (formatTimeframe === '1Y') cutoffMs = nowMs - (365 * 86400000);
        else if (formatTimeframe === 'YTD') cutoffMs = new Date(nowDate.getFullYear(), 0, 1).getTime();

        var tfVideos = allVideos.filter(function (v) {
          if (!v.publishedAt) return true;
          var t = new Date(v.publishedAt).getTime();
          return isNaN(t) || t >= cutoffMs;
        });
        if (tfVideos.length === 0) tfVideos = allVideos;

        var longCount = 0, shortCount = 0, longViews = 0, shortViews = 0;
        tfVideos.forEach(function (v) {
          if (v.isShort) {
            shortCount++;
            shortViews += Number(v.views || 0);
          } else {
            longCount++;
            longViews += Number(v.views || 0);
          }
        });

        var totalUpl = longCount + shortCount;
        var longUplPct = totalUpl > 0 ? Math.round((longCount / totalUpl) * 100) : 0;
        var shortUplPct = totalUpl > 0 ? (100 - longUplPct) : 0;

        var totalVw = longViews + shortViews;
        var longVwPct = totalVw > 0 ? Math.round((longViews / totalVw) * 100) : 0;
        var shortVwPct = totalVw > 0 ? (100 - longVwPct) : 0;

        function sortBtnCls(active) {
          return active
            ? 'pb-2 text-xs sm:text-sm font-extrabold text-white border-b-2 border-indigo-500 cursor-pointer'
            : 'pb-2 text-xs sm:text-sm font-semibold text-slate-400 hover:text-white border-b-2 border-transparent cursor-pointer transition';
        }
        function fmtBtnCls(active) {
          return active
            ? 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-indigo-600 text-white cursor-pointer'
            : 'px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-400 hover:text-white cursor-pointer transition';
        }
        function tfBtnCls(active) {
          return active
            ? 'px-2.5 py-1 rounded-lg text-[11px] font-bold bg-slate-800 text-white border border-slate-700 cursor-pointer'
            : 'px-2.5 py-1 rounded-lg text-[11px] font-semibold text-slate-400 hover:text-white cursor-pointer transition';
        }

        var tfTabsHtml = ['7D', '28D', '3M', '1Y', 'YTD'].map(function (tf) {
          return '<button type="button" data-dg-tf="' + tf + '" class="' + tfBtnCls(formatTimeframe === tf) + '">' + tf + '</button>';
        }).join('');

        container.innerHTML =
          '<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">' +
            '<div class="lg:col-span-8 rounded-3xl bg-slate-900/70 border border-slate-800 p-6 shadow-xl flex flex-col justify-between space-y-4">' +
              '<div class="space-y-4">' +
                '<div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-800/80">' +
                  '<div class="flex items-center gap-5">' +
                    '<button type="button" id="dg-vid-sort-top" class="' + sortBtnCls(videoSortTab === 'top') + '">Top videos</button>' +
                    '<button type="button" id="dg-vid-sort-latest" class="' + sortBtnCls(videoSortTab === 'latest') + '">Latest videos</button>' +
                  '</div>' +
                  '<div class="inline-flex items-center p-1 mb-1.5 rounded-xl bg-slate-950/90 border border-slate-800">' +
                    '<button type="button" id="dg-vid-fmt-all" class="' + fmtBtnCls(videoFormatTab === 'all') + '">All</button>' +
                    '<button type="button" id="dg-vid-fmt-long" class="' + fmtBtnCls(videoFormatTab === 'long') + '">Long-form</button>' +
                    '<button type="button" id="dg-vid-fmt-shorts" class="' + fmtBtnCls(videoFormatTab === 'shorts') + '">Shorts</button>' +
                  '</div>' +
                '</div>' +
                '<div class="overflow-x-auto">' +
                  '<table class="w-full text-left border-collapse text-xs sm:text-sm">' +
                    '<thead>' +
                      '<tr class="border-b border-slate-800/80 text-[11px] uppercase tracking-wider text-slate-400">' +
                        '<th class="py-2.5 pr-3">Videos</th>' +
                        '<th class="py-2.5 px-3">Total views</th>' +
                        '<th class="py-2.5 px-3">VPH</th>' +
                        '<th class="py-2.5 px-3">Outlier score</th>' +
                        '<th class="py-2.5 pl-3 text-right">Action</th>' +
                      '</tr>' +
                    '</thead>' +
                    '<tbody class="divide-y divide-slate-800/70">' + videoRowsHtml + '</tbody>' +
                  '</table>' +
                '</div>' +
              '</div>' +
              '<div class="pt-2">' +
                '<a href="' + escHtml(ch.url || '#') + '" target="_blank" rel="noopener" class="w-full inline-flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold transition shadow">' +
                  'View full channel on YouTube &rarr;' +
                '</a>' +
              '</div>' +
            '</div>' +

            '<div class="lg:col-span-4 rounded-3xl bg-slate-900/70 border border-slate-800 p-6 shadow-xl flex flex-col justify-between space-y-5">' +
              '<div class="space-y-4">' +
                '<h3 class="text-base sm:text-lg font-extrabold text-white leading-snug">' +
                  chName + '’s long-form vs Shorts performance' +
                '</h3>' +
                '<div class="flex flex-wrap items-center gap-1.5">' + tfTabsHtml + '</div>' +
              '</div>' +

              '<div class="space-y-2 pt-2 border-t border-slate-800/80">' +
                '<p class="text-xs font-bold uppercase tracking-wider text-slate-400">Uploads</p>' +
                '<div class="flex items-center justify-between gap-4">' +
                  '<div class="space-y-2.5">' +
                    '<div class="pl-2.5 border-l-2 border-sky-400">' +
                      '<span class="text-[11px] text-slate-400 block">Long-form</span>' +
                      '<span class="text-sm font-extrabold text-white">' + fmtNum(longCount) + ' <span class="text-xs font-normal text-slate-400">' + longUplPct + '%</span></span>' +
                    '</div>' +
                    '<div class="pl-2.5 border-l-2 border-rose-400">' +
                      '<span class="text-[11px] text-slate-400 block">Shorts</span>' +
                      '<span class="text-sm font-extrabold text-white">' + fmtNum(shortCount) + ' <span class="text-xs font-normal text-slate-400">' + shortUplPct + '%</span></span>' +
                    '</div>' +
                  '</div>' +
                  buildDonutSvg(longUplPct, shortUplPct) +
                '</div>' +
              '</div>' +

              '<div class="space-y-2 pt-3 border-t border-slate-800/80">' +
                '<p class="text-xs font-bold uppercase tracking-wider text-slate-400">Views</p>' +
                '<div class="flex items-center justify-between gap-4">' +
                  '<div class="space-y-2.5">' +
                    '<div class="pl-2.5 border-l-2 border-sky-400">' +
                      '<span class="text-[11px] text-slate-400 block">Long-form</span>' +
                      '<span class="text-sm font-extrabold text-white">' + fmtCompact(longViews) + ' <span class="text-xs font-normal text-slate-400">' + longVwPct + '%</span></span>' +
                    '</div>' +
                    '<div class="pl-2.5 border-l-2 border-rose-400">' +
                      '<span class="text-[11px] text-slate-400 block">Shorts</span>' +
                      '<span class="text-sm font-extrabold text-white">' + fmtCompact(shortViews) + ' <span class="text-xs font-normal text-slate-400">' + shortVwPct + '%</span></span>' +
                    '</div>' +
                  '</div>' +
                  buildDonutSvg(longVwPct, shortVwPct) +
                '</div>' +
              '</div>' +
            '</div>' +
          '</div>';

        var btnTop = document.getElementById('dg-vid-sort-top');
        var btnLatest = document.getElementById('dg-vid-sort-latest');
        var btnAll = document.getElementById('dg-vid-fmt-all');
        var btnLong = document.getElementById('dg-vid-fmt-long');
        var btnShorts = document.getElementById('dg-vid-fmt-shorts');

        if (btnTop) btnTop.onclick = function () { videoSortTab = 'top'; renderFormatAndTopVideosSection(lastAuditData); };
        if (btnLatest) btnLatest.onclick = function () { videoSortTab = 'latest'; renderFormatAndTopVideosSection(lastAuditData); };
        if (btnAll) btnAll.onclick = function () { videoFormatTab = 'all'; renderFormatAndTopVideosSection(lastAuditData); };
        if (btnLong) btnLong.onclick = function () { videoFormatTab = 'long'; renderFormatAndTopVideosSection(lastAuditData); };
        if (btnShorts) btnShorts.onclick = function () { videoFormatTab = 'shorts'; renderFormatAndTopVideosSection(lastAuditData); };

        container.querySelectorAll('[data-dg-tf]').forEach(function (btn) {
          btn.onclick = function () {
            formatTimeframe = btn.getAttribute('data-dg-tf') || 'YTD';
            renderFormatAndTopVideosSection(lastAuditData);
          };
        });
      }

      function renderGrowthChartSection(payload) {
        if (!payload || !payload.ok || !payload.channel || !payload.history || !isChannelAuditPage()) return;
        if (typeof window.Chart === 'undefined') return;
        var dailyRows = Array.isArray(payload.history.daily) ? payload.history.daily : [];
        if (dailyRows.length < 2) return;

        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var container = document.getElementById('dg-growth-chart-section');
        if (!container) {
          container = document.createElement('section');
          container.id = 'dg-growth-chart-section';
          mainEl.appendChild(container);
        }

        var ordered = dailyRows.slice(0, 30).reverse();
        var labels = ordered.map(function (r) { return r.date; });

        var seriesData = [];
        var seriesLabel = '';
        var strokeColor = '#6366f1';
        var fillColor = 'rgba(99, 102, 241, 0.16)';

        if (chartMetric === 'subscribers') {
          seriesLabel = 'Total Subscribers';
          strokeColor = '#38bdf8';
          fillColor = 'rgba(56, 189, 248, 0.16)';
          seriesData = ordered.map(function (r) { return Number(r.subscribers || 0); });
        } else if (chartMetric === 'earnings') {
          seriesLabel = 'Estimated Daily Earnings (USD)';
          strokeColor = '#10b981';
          fillColor = 'rgba(16, 185, 129, 0.16)';
          seriesData = ordered.map(function (r) { return Number(r.estimatedEarnings || 0); });
        } else {
          seriesLabel = 'Daily Views Gained';
          strokeColor = '#818cf8';
          fillColor = 'rgba(129, 140, 248, 0.18)';
          seriesData = ordered.map(function (r) { return Number(r.viewsChange || 0); });
        }

        function metricBtnCls(active) {
          return active
            ? 'px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow cursor-pointer'
            : 'px-3 py-1 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition cursor-pointer';
        }

        var chName = escHtml(payload.channel.title || 'Channel');
        container.innerHTML =
          '<div class="w-full rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
            '<div class="flex flex-wrap items-start justify-between gap-3">' +
              '<div>' +
                '<h2 class="text-lg sm:text-xl font-extrabold text-white">' +
                  chName + ' — 30-Day Growth Trend' +
                '</h2>' +
                '<p class="text-xs text-slate-400 mt-1">Interactive daily velocity visualization across views, subscribers &amp; estimated earnings.</p>' +
              '</div>' +
              '<div class="inline-flex items-center p-1 rounded-xl bg-slate-950/90 border border-slate-800">' +
                '<button type="button" data-dg-chart-metric="views" class="' + metricBtnCls(chartMetric === 'views') + '">Daily Views</button>' +
                '<button type="button" data-dg-chart-metric="subscribers" class="' + metricBtnCls(chartMetric === 'subscribers') + '">Subscribers</button>' +
                '<button type="button" data-dg-chart-metric="earnings" class="' + metricBtnCls(chartMetric === 'earnings') + '">Earnings ($)</button>' +
              '</div>' +
            '</div>' +
            '<div class="relative h-64 sm:h-72 w-full">' +
              '<canvas id="dg-growth-canvas"></canvas>' +
            '</div>' +
          '</div>';

        container.querySelectorAll('[data-dg-chart-metric]').forEach(function (btn) {
          btn.onclick = function () {
            chartMetric = btn.getAttribute('data-dg-chart-metric') || 'views';
            renderGrowthChartSection(lastAuditData);
          };
        });

        var canvas = document.getElementById('dg-growth-canvas');
        if (!canvas) return;
        if (growthChartInstance) {
          try { growthChartInstance.destroy(); } catch (e) {}
          growthChartInstance = null;
        }

        var isLight = document.documentElement.classList.contains('light') ||
                      document.documentElement.classList.contains('light-theme');
        var tickColor = isLight ? '#475569' : '#94a3b8';
        var gridColor = isLight ? 'rgba(203, 213, 225, 0.5)' : 'rgba(51, 65, 85, 0.35)';

        growthChartInstance = new window.Chart(canvas.getContext('2d'), {
          type: 'line',
          data: {
            labels: labels,
            datasets: [{
              label: seriesLabel,
              data: seriesData,
              borderColor: strokeColor,
              backgroundColor: fillColor,
              borderWidth: 2.5,
              fill: true,
              tension: 0.32,
              pointRadius: 2.5,
              pointHoverRadius: 5
            }]
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
              legend: { display: false },
              tooltip: {
                callbacks: {
                  label: function (ctx) {
                    var v = Number(ctx.parsed.y || 0);
                    if (chartMetric === 'earnings') {
                      return ' ' + seriesLabel + ': $' + v.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                    return ' ' + seriesLabel + ': ' + v.toLocaleString('en-US');
                  }
                }
              }
            },
            scales: {
              x: {
                grid: { display: false },
                ticks: { color: tickColor, maxTicksLimit: 8, font: { size: 11 } }
              },
              y: {
                grid: { color: gridColor },
                ticks: {
                  color: tickColor,
                  font: { size: 11 },
                  callback: function (val) {
                    if (chartMetric === 'earnings') return '$' + fmtCompact(val);
                    return fmtCompact(val);
                  }
                }
              }
            }
          }
        });
      }

      function renderDailyHistoryLedger(payload) {
        if (!payload || !payload.ok || !payload.channel || !payload.history || !isChannelAuditPage()) return;
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var container = document.getElementById('dg-daily-history-section');
        if (!container) {
          container = document.createElement('section');
          container.id = 'dg-daily-history-section';
          mainEl.appendChild(container);
        }

        var chName = escHtml(payload.channel.title || 'Channel');
        var rows = (ledgerMode === 'monthly')
          ? (payload.history.monthly || [])
          : (payload.history.daily || []);

        var visibleRows = (ledgerMode === 'daily' && !ledgerExpanded) ? rows.slice(0, 14) : rows;
        var hiddenCount = Math.max(0, rows.length - visibleRows.length);

        var tbodyHtml = visibleRows.map(function (r) {
          var subDelta = Number(r.subsChange || 0);
          var subBadge = subDelta > 0
            ? '<span class="ml-1.5 text-xs font-bold text-emerald-400">+' + fmtCompact(subDelta) + '</span>'
            : (subDelta < 0
                ? '<span class="ml-1.5 text-xs font-bold text-rose-400">' + fmtCompact(subDelta) + '</span>'
                : '');

          var viewDelta = Number(r.viewsChange || 0);
          var viewChangeHtml = viewDelta > 0
            ? '<span class="text-emerald-400 font-semibold">+' + fmtCompact(viewDelta) + '</span>'
            : '<span class="text-slate-400">0</span>';

          var earnVal = Number(r.estimatedEarnings || 0);
          var earnHtml = '$' + (earnVal >= 100 ? Math.round(earnVal).toLocaleString('en-US') : earnVal.toFixed(earnVal > 0 && earnVal < 1 ? 2 : 0));

          return (
            '<tr class="hover:bg-slate-800/35 transition">' +
              '<td class="py-3 pr-4 font-medium text-slate-300 whitespace-nowrap">' + escHtml(r.date) + '</td>' +
              '<td class="py-3 px-4 font-bold text-white whitespace-nowrap">' + fmtCompact(r.subscribers) + subBadge + '</td>' +
              '<td class="py-3 px-4 font-semibold text-white whitespace-nowrap">' + fmtCompact(r.views) + '</td>' +
              '<td class="py-3 px-4 whitespace-nowrap">' + viewChangeHtml + '</td>' +
              '<td class="py-3 pl-4 font-bold text-white whitespace-nowrap">' + earnHtml + '</td>' +
            '</tr>'
          );
        }).join('');

        var dailyBtnClass = (ledgerMode === 'daily')
          ? 'px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow'
          : 'px-3 py-1 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition';
        var monthlyBtnClass = (ledgerMode === 'monthly')
          ? 'px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow'
          : 'px-3 py-1 rounded-lg text-xs font-semibold text-slate-400 hover:text-white transition';

        var expandBtnHtml = '';
        if (ledgerMode === 'daily' && rows.length > 14) {
          var btnText = ledgerExpanded ? 'Show fewer days' : ('View ' + hiddenCount + ' more days');
          expandBtnHtml =
            '<div class="pt-4 text-center border-t border-slate-800/70">' +
              '<button type="button" id="dg-ledger-expand-btn" class="text-xs sm:text-sm font-semibold text-slate-300 hover:text-indigo-400 transition cursor-pointer">' +
                btnText +
              '</button>' +
            '</div>';
        }

        var activeSinceNote = payload.history.activeSince ? ('Active since ' + escHtml(payload.history.activeSince) + '. ') : '';
        var subtitleText = (ledgerMode === 'monthly')
          ? activeSinceNote + 'Monthly subscriber growth, view velocity &amp; estimated earnings ledger (IST +05:30).'
          : activeSinceNote + 'Daily subscriber, view velocity &amp; estimated earnings ledger (IST +05:30).';

        container.innerHTML =
          '<div class="w-full rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
            '<div class="flex flex-wrap items-start justify-between gap-3">' +
              '<div>' +
                '<h2 class="text-lg sm:text-xl font-extrabold text-white">' +
                  (ledgerMode === 'monthly' ? 'Monthly' : 'Daily') + ' subscribers &amp; views for ' + chName +
                '</h2>' +
                '<p class="text-xs text-slate-400 mt-1">' + subtitleText + '</p>' +
              '</div>' +
              '<div class="inline-flex items-center p-1 rounded-xl bg-slate-950/90 border border-slate-800">' +
                '<button type="button" id="dg-ledger-daily-btn" class="' + dailyBtnClass + '">Daily</button>' +
                '<button type="button" id="dg-ledger-monthly-btn" class="' + monthlyBtnClass + '">Monthly</button>' +
              '</div>' +
            '</div>' +
            '<div class="overflow-x-auto">' +
              '<table class="w-full text-left border-collapse text-xs sm:text-sm">' +
                '<thead>' +
                  '<tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">' +
                    '<th class="py-3 pr-4">' + (ledgerMode === 'monthly' ? 'Month' : 'Date') + '</th>' +
                    '<th class="py-3 px-4">Subscribers</th>' +
                    '<th class="py-3 px-4">Views</th>' +
                    '<th class="py-3 px-4">' + (ledgerMode === 'monthly' ? 'Views Gained' : 'Views Change') + '</th>' +
                    '<th class="py-3 pl-4">Estimated earnings (USD)</th>' +
                  '</tr>' +
                '</thead>' +
                '<tbody class="divide-y divide-slate-800/70">' +
                  tbodyHtml +
                '</tbody>' +
              '</table>' +
            '</div>' +
            expandBtnHtml +
          '</div>';

        var dailyBtn = document.getElementById('dg-ledger-daily-btn');
        var monthlyBtn = document.getElementById('dg-ledger-monthly-btn');
        var expandBtn = document.getElementById('dg-ledger-expand-btn');

        if (dailyBtn) {
          dailyBtn.onclick = function () {
            ledgerMode = 'daily';
            renderDailyHistoryLedger(lastAuditData);
          };
        }
        if (monthlyBtn) {
          monthlyBtn.onclick = function () {
            ledgerMode = 'monthly';
            renderDailyHistoryLedger(lastAuditData);
          };
        }
        if (expandBtn) {
          expandBtn.onclick = function () {
            ledgerExpanded = !ledgerExpanded;
            renderDailyHistoryLedger(lastAuditData);
          };
        }
      }

      function renderUnifiedChannelFaq(payload) {
        if (!payload || !payload.ok || !payload.channel || !isChannelAuditPage()) return;
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        hideLegacyStaticFaqIfPresent();

        var items = buildChannelFaqItems(payload);
        injectFaqSchema(items);

        var targetSection = document.getElementById('dg-unified-faq-wrapper');
        if (!targetSection) {
          targetSection = document.createElement('section');
          targetSection.id = 'dg-unified-faq-wrapper';
          mainEl.appendChild(targetSection);
        }

        var headingTitle = escHtml(payload.channel.title || 'Channel') + ' Frequently Asked Questions';
        var rowsHtml = items.map(function (item, idx) {
          var openAttr = idx === 0 ? ' open' : '';
          return (
            '<details' + openAttr + ' class="dg-faq-item py-4 border-b border-slate-800/80">' +
              '<summary class="flex items-center justify-between gap-4 cursor-pointer font-semibold text-sm sm:text-base text-white hover:text-indigo-300 transition">' +
                '<span>' + escHtml(item.q) + '</span>' +
                '<svg class="dg-faq-chevron w-4 h-4 text-slate-400 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">' +
                  '<path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />' +
                '</svg>' +
              '</summary>' +
              '<p class="mt-2.5 text-xs sm:text-sm text-slate-400 leading-relaxed pr-6">' +
                escHtml(item.a) +
              '</p>' +
            '</details>'
          );
        }).join('');

        targetSection.innerHTML =
          '<div class="w-full rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl">' +
            '<h2 class="text-xl sm:text-2xl font-extrabold text-white mb-4">' + headingTitle + '</h2>' +
            '<div class="divide-y divide-slate-800/80 border-t border-slate-800/80">' +
              rowsHtml +
            '</div>' +
          '</div>';
      }

      function exportChannelAuditCsv(payload) {
        if (!payload || !payload.ok || !payload.channel) return;
        var ch = payload.channel;
        var m  = payload.metrics || ch;
        var rows = [
          ['dginfotech.ai Channel Intelligence Report', new Date().toISOString().slice(0, 10)],
          [],
          ['Channel Title', ch.title || ''],
          ['Handle', ch.handle || ''],
          ['Channel ID', ch.id || ''],
          ['Country', ch.country || ''],
          ['Niche', ch.niche || ''],
          ['Grade', (ch.grade || '') + ' (' + (ch.gradeLabel || '') + ')'],
          ['Subscribers', ch.subscribers || 0],
          ['Total Views', ch.totalViews || 0],
          ['Total Videos', ch.videoCount || 0],
          ['Est. Monthly Views', ch.monthlyViews || 0],
          ['Avg SEO Score', (ch.seoScore || 0) + '/100'],
          ['Engagement Rate (%)', ch.engagementRate || 0],
          ['Blended RPM (USD)', m.rpm || 0],
          ['Est. Monthly Ad Income (USD)', m.monthlyRevenue || 0],
          ['Est. Annual Ad Income (USD)', m.annualRevenue || 0],
          [],
          ['Top Videos (Last 30 Uploads)'],
          ['Title', 'Format', 'Published Date', 'Views', 'Likes', 'Comments', 'Outlier Ratio', 'SEO Score', 'URL']
        ];

        (payload.videos || []).forEach(function (v) {
          rows.push([
            v.title || '',
            v.isShort ? 'Short' : 'Long-Form',
            v.date || '',
            v.views || 0,
            v.likes || 0,
            v.comments || 0,
            (v.outlierRatio || 0) + 'x',
            (v.seoScore || 0) + '/100',
            v.url || ''
          ]);
        });

        rows.push([]);
        rows.push(['30-Day Daily Growth Ledger']);
        rows.push(['Date', 'Subscribers', 'Subs Change', 'Total Views', 'Views Change', 'Est. Earnings (USD)']);
        ((payload.history && payload.history.daily) || []).forEach(function (d) {
          rows.push([d.date || '', d.subscribers || 0, d.subsChange || 0, d.views || 0, d.viewsChange || 0, d.estimatedEarnings || 0]);
        });

        var csvContent = rows.map(function (r) {
          return r.map(function (cell) {
            var s = String(cell == null ? '' : cell).replace(/"/g, '""');
            return '"' + s + '"';
          }).join(',');
        }).join('\r\n');

        var blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' });
        var link = document.createElement('a');
        var slug = (ch.handle || ch.id || 'channel').replace(/[^a-zA-Z0-9@_-]/g, '');
        link.href = URL.createObjectURL(blob);
        link.download = 'dginfotech-audit-' + slug + '-' + new Date().toISOString().slice(0, 10) + '.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
      }

      function toggleChannelWatchlist(payload, btnEl) {
        if (!payload || !payload.ok || !payload.channel) return;
        var ch = payload.channel;
        var m  = payload.metrics || ch;
        btnEl.disabled = true;

        fetch('/api.php?action=watchlist_toggle', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          credentials: 'same-origin',
          body: JSON.stringify({
            channel_id: ch.id || '',
            channel_handle: ch.handle || '',
            channel_title: ch.title || '',
            channel_avatar: ch.avatar || '',
            niche: ch.niche || '',
            grade: ch.grade || 'B',
            subscribers: ch.subscribers || 0,
            total_views: ch.totalViews || 0,
            rpm: m.rpm || 0,
            monthly_revenue: m.monthlyRevenue || 0
          })
        })
        .then(function (r) {
          if (r.status === 401) {
            window.location.href = '/login';
            return null;
          }
          return r.json();
        })
        .then(function (res) {
          btnEl.disabled = false;
          if (!res || !res.ok) return;
          payload.watchlisted = Boolean(res.saved);
          btnEl.innerHTML = payload.watchlisted
            ? '&#9733; Saved in Watchlist'
            : '&#9734; Save to Watchlist';
        })
        .catch(function () {
          btnEl.disabled = false;
        });
      }

      function truncateAtWord(str, maxLen) {
        var clean = String(str || '').replace(/\s+/g, ' ').trim();
        if (clean.length <= maxLen) return clean;
        var sliced = clean.slice(0, maxLen);
        var lastSpace = sliced.lastIndexOf(' ');
        if (lastSpace > Math.floor(maxLen * 0.55)) {
          sliced = sliced.slice(0, lastSpace);
        }
        return sliced.replace(/[\s\-–:|,(]+$/, '').trim();
      }

      function buildCappedTitle(prefix, topic, suffix, maxTotal) {
        var limit = maxTotal || 100;
        var overhead = prefix.length + suffix.length;
        var availableForTopic = Math.max(16, limit - overhead);
        var fittedTopic = truncateAtWord(topic, availableForTopic);
        var full = (prefix + fittedTopic + suffix).replace(/\s+/g, ' ').trim();
        if (full.length > limit) {
          full = truncateAtWord(full, limit);
        }
        return full;
      }

      function generateHighCtrTitles(topic, payload) {
        var ch = (payload && payload.channel) || {};
        var videos = (payload && Array.isArray(payload.videos)) ? payload.videos : [];
        var rawTopic = (topic || '').trim();
        if (!rawTopic && videos.length > 0) {
          rawTopic = String(videos[0].title || '').split(/[|\-–:?]/)[0].trim();
        }
        if (!rawTopic) rawTopic = ch.niche || 'YouTube Growth';

        var baseTopic = truncateAtWord(rawTopic, 65);
        var topOutlier = videos[0] || {};
        var topRatio = Number(topOutlier.outlierRatio || 2.5).toFixed(1);
        var year = new Date().getFullYear();

        var rawTitles = [
          buildCappedTitle('', baseTopic, ' — What Nobody Tells You (' + year + ')', 100),
          buildCappedTitle('Why ', baseTopic, ' Is Exploding Right Now | Breakdown', 100),
          buildCappedTitle('', baseTopic, ': 7 Mistakes to Avoid Before It’s Too Late', 100),
          buildCappedTitle('How ', baseTopic, ' Actually Works (Step-by-Step Guide)', 100),
          buildCappedTitle('', baseTopic, ' vs Everything Else — What Matters in ' + year, 100)
        ];

        var seenTitles = {};
        var titles = [];
        rawTitles.forEach(function (t) {
          var safe = t.length > 100 ? truncateAtWord(t, 100) : t;
          var key = safe.toLowerCase();
          if (safe && !seenTitles[key]) {
            seenTitles[key] = true;
            titles.push(safe);
          }
        });

        var tagFreq = {};
        videos.slice(0, 12).forEach(function (v) {
          (v.tags || []).forEach(function (t) {
            var k = String(t || '').replace(/\s+/g, ' ').trim();
            if (k.length >= 2 && k.length <= 60) {
              tagFreq[k] = (tagFreq[k] || 0) + 1;
            }
          });
        });

        var candidateTags = [];
        var shortSeedTag = truncateAtWord(rawTopic, 45);
        if (shortSeedTag) candidateTags.push(shortSeedTag);
        Object.keys(tagFreq)
          .sort(function (a, b) { return tagFreq[b] - tagFreq[a]; })
          .forEach(function (t) { candidateTags.push(t); });
        if (ch.title) candidateTags.push(String(ch.title).trim());
        if (ch.niche) candidateTags.push(String(ch.niche).trim());

        var seenTags = {};
        var finalTags = [];
        var currentTagsLen = 0;

        for (var i = 0; i < candidateTags.length; i++) {
          var tag = String(candidateTags[i] || '').replace(/,/g, '').replace(/\s+/g, ' ').trim();
          if (!tag || tag.length < 2) continue;
          var lowerTag = tag.toLowerCase();
          if (seenTags[lowerTag]) continue;

          var addedLen = (finalTags.length === 0) ? tag.length : (2 + tag.length);
          if (currentTagsLen + addedLen > 500) {
            continue;
          }
          seenTags[lowerTag] = true;
          finalTags.push(tag);
          currentTagsLen += addedLen;
        }

        var tagsCsv = finalTags.join(', ');

        return {
          defaultInputTopic: baseTopic,
          titles: titles,
          tagsCsv: tagsCsv,
          tagsCharCount: tagsCsv.length,
          benchmarkNote: topOutlier.title
            ? ('Modeled on your #1 breakout video (' + topRatio + 'x median views): "' + truncateAtWord(topOutlier.title, 68) + '"')
            : 'Modeled on high-CTR curiosity + bracket structure (YouTube 100-char title & 500-char tag limits)'
        };
      }

      function styleActionBarButtons(bar) {
        if (!bar) return;
        bar.classList.add('dg-channel-action-bar');
        bar.style.setProperty('display', 'flex', 'important');
        bar.style.setProperty('flex-wrap', 'wrap', 'important');
        bar.style.setProperty('align-items', 'center', 'important');
        bar.style.setProperty('gap', '0.625rem', 'important');

        Array.prototype.slice.call(bar.children).forEach(function (el) {
          el.style.setProperty('display', 'inline-flex', 'important');
          el.style.setProperty('align-items', 'center', 'important');
          el.style.setProperty('justify-content', 'center', 'important');
          el.style.setProperty('height', '2.5rem', 'important');
          el.style.setProperty('min-height', '2.5rem', 'important');
          el.style.setProperty('max-height', '2.5rem', 'important');
          el.style.setProperty('padding', '0 1rem', 'important');
          el.style.setProperty('line-height', '1', 'important');
          el.style.setProperty('white-space', 'nowrap', 'important');
          el.style.setProperty('vertical-align', 'middle', 'important');
        });
      }



      function renderSponsorshipRateCard(payload) {
        if (!payload || !payload.ok || !payload.sponsorshipRates || !isChannelAuditPage()) return;
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var rc = payload.sponsorshipRates;
        var sec = document.getElementById('dg-sponsorship-rate-card');
        if (!sec) {
          sec = document.createElement('section');
          sec.id = 'dg-sponsorship-rate-card';
          var rlSec = document.getElementById('dg-revenue-leak-section');
          if (rlSec && rlSec.nextSibling) {
            mainEl.insertBefore(sec, rlSec.nextSibling);
          } else {
            mainEl.appendChild(sec);
          }
        }

        function fmtRange(obj) {
          return '$' + fmtNum(Number((obj && obj.min) || 0)) + ' – $' + fmtNum(Number((obj && obj.max) || 0));
        }

        sec.innerHTML =
          '<div class="w-full rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-5">' +
            '<div class="flex flex-wrap items-start justify-between gap-4">' +
              '<div>' +
                '<span class="inline-block px-2.5 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-[11px] font-bold uppercase tracking-wider mb-1.5">AI Sponsorship Rate Card</span>' +
                '<h2 class="text-lg sm:text-xl font-extrabold text-white">Estimated Brand-Deal Pricing</h2>' +
                '<p class="text-xs text-slate-400 mt-1">Modeled on ~' + fmtNum(Number(rc.expectedViews || 0)) + ' expected views/upload at an effective $' + Number(rc.effectiveCpm || 0).toFixed(2) + ' brand CPM.</p>' +
              '</div>' +
              '<a href="/kit.php?handle=' + encodeURIComponent((payload.channel && payload.channel.handle) || '') + '" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-xs font-bold text-slate-200">Open Full Media Kit &rarr;</a>' +
            '</div>' +
            '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">' +
              '<div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800">' +
                '<div class="text-[11px] font-semibold text-slate-400 uppercase">60s Mid-Roll</div>' +
                '<div class="text-lg font-extrabold text-white mt-1">' + fmtRange(rc.midRoll) + '</div>' +
              '</div>' +
              '<div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800">' +
                '<div class="text-[11px] font-semibold text-slate-400 uppercase">Dedicated Video</div>' +
                '<div class="text-lg font-extrabold text-emerald-400 mt-1">' + fmtRange(rc.dedicated) + '</div>' +
              '</div>' +
              '<div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800">' +
                '<div class="text-[11px] font-semibold text-slate-400 uppercase">YouTube Short</div>' +
                '<div class="text-lg font-extrabold text-white mt-1">' + fmtRange(rc.short) + '</div>' +
              '</div>' +
              '<div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800">' +
                '<div class="text-[11px] font-semibold text-slate-400 uppercase">1 Video + 2 Shorts Bundle</div>' +
                '<div class="text-lg font-extrabold text-indigo-400 mt-1">' + fmtRange(rc.bundle) + '</div>' +
              '</div>' +
            '</div>' +
            '<div class="relative p-4 rounded-2xl bg-slate-950/80 border border-slate-800 overflow-hidden">' +
              '<div style="filter:blur(4px);opacity:0.45;user-select:none;pointer-events:none;">' +
                '<div class="text-xs font-bold uppercase tracking-wider text-indigo-400 mb-1.5">Ready-to-Send Brand Pitch Email</div>' +
                '<pre style="white-space:pre-wrap;font-family:inherit;font-size:12px;line-height:1.5;margin:0;" class="text-slate-300">' + escHtml((rc.pitchEmail || '').slice(0, 260)) + '...</pre>' +
              '</div>' +
              '<div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;padding:16px;text-align:center;">' +
                '<div class="text-xs sm:text-sm font-bold text-white">Unlock Ready-to-Send Brand Pitch Email</div>' +
                '<div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center;">' +
                  '<a href="/signup" class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Sign Up Free to Copy &rarr;</a>' +
                  '<a href="/pricing" class="inline-flex items-center px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-xs font-bold text-slate-200">View Plans</a>' +
                '</div>' +
              '</div>' +
            '</div>' +
          '</div>';

        var copyBtn = document.getElementById('dg-copy-pitch-btn');
        if (copyBtn) {
          copyBtn.onclick = function () {
            var txt = document.getElementById('dg-pitch-email-text').textContent || '';
            if (navigator.clipboard) navigator.clipboard.writeText(txt).catch(function () {});
            copyBtn.textContent = 'Copied!';
            setTimeout(function () { copyBtn.textContent = 'Copy Pitch'; }, 1200);
          };
        }
      }

      function renderRevenueLeakDiagnostic(payload) {
        if (!payload || !payload.ok || !payload.revenueLeaks || !isChannelAuditPage()) return;
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var rl = payload.revenueLeaks;
        var leaks = Array.isArray(rl.leaks) ? rl.leaks : [];
        if (leaks.length === 0) return;

        var sec = document.getElementById('dg-revenue-leak-section');
        if (!sec) {
          sec = document.createElement('section');
          sec.id = 'dg-revenue-leak-section';
          var optSec = document.getElementById('dg-title-optimizer-section');
          if (optSec && optSec.parentElement === mainEl) {
            mainEl.insertBefore(sec, optSec);
          } else {
            mainEl.appendChild(sec);
          }
        }

        var cardsHtml = leaks.map(function (l) {
          var sevBadge = l.severity === 'high'
            ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-500/15 border border-rose-500/30 text-rose-400">High Impact</span>'
            : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/15 border border-amber-500/30 text-amber-400">Medium</span>';
          return (
            '<div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 flex flex-col gap-2">' +
              '<div class="flex items-center justify-between gap-2">' +
                sevBadge +
                '<span class="text-xs font-extrabold text-emerald-400">+$' + fmtNum(Math.round(Number(l.monthlyUpside || 0))) + '/mo</span>' +
              '</div>' +
              '<div class="text-sm font-bold text-white">' + escHtml(l.title || '') + '</div>' +
              '<p class="text-xs text-slate-400 leading-relaxed">' + escHtml(l.impact || '') + '</p>' +
              '<div class="text-xs text-indigo-300 font-semibold mt-auto pt-1">Fix: ' + escHtml(l.fix || '') + '</div>' +
            '</div>'
          );
        }).join('');

        sec.innerHTML =
          '<div class="w-full rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-5">' +
            '<div class="flex flex-wrap items-start justify-between gap-4">' +
              '<div>' +
                '<span class="inline-block px-2.5 py-0.5 rounded-full bg-rose-500/15 border border-rose-500/30 text-rose-300 text-[11px] font-bold uppercase tracking-wider mb-1.5">AI Revenue Leak Diagnostic</span>' +
                '<h2 class="text-lg sm:text-xl font-extrabold text-white">Estimated Money Left on the Table</h2>' +
                '<p class="text-xs text-slate-400 mt-1">' + leaks.length + ' fixable revenue gap(s) detected from your live uploads &amp; RPM mix.</p>' +
              '</div>' +
              '<div class="text-left sm:text-right">' +
                '<div class="text-2xl sm:text-3xl font-extrabold text-emerald-400">+$' + fmtNum(Math.round(Number(rl.totalMonthlyUpside || 0))) + '<span class="text-sm font-semibold text-slate-400">/mo</span></div>' +
                '<div class="text-xs text-slate-400">~+$' + fmtNum(Math.round(Number(rl.totalAnnualUpside || 0))) + '/year upside</div>' +
              '</div>' +
            '</div>' +
            '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">' + cardsHtml + '</div>' +
            '<div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-800/80">' +
              '<span class="text-xs text-slate-400">Want step-by-step AI rewrites for every leaked video?</span>' +
              '<div style="display:flex;gap:8px;flex-wrap:wrap;"><a href="/pricing" class="inline-flex items-center px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Fix My Leaked Videos &rarr;</a><a href="#dg-title-optimizer-section" class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Open AI Optimizer &rarr;</a></div>' +
            '</div>' +
          '</div>';
      }

      function renderRetentionTools(payload) {
        if (!payload || !payload.ok || !payload.channel) return;
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var actionAnchor = mainEl.querySelector('a[href*="outliers-seo"], a[href*="revenue-estimator"]');
        if (actionAnchor && actionAnchor.parentElement) {
          var bar = actionAnchor.parentElement;

          if (!document.getElementById('dg-watchlist-action-btn')) {
            var watchBtn = document.createElement('button');
            watchBtn.id = 'dg-watchlist-action-btn';
            watchBtn.type = 'button';
            watchBtn.className = 'dg-nav-pill inline-flex items-center justify-center h-10 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-slate-200 transition cursor-pointer';
            watchBtn.innerHTML = payload.watchlisted ? '&#9733; Saved in Watchlist' : '&#9734; Save to Watchlist';
            watchBtn.onclick = function () { toggleChannelWatchlist(lastAuditData, watchBtn); };

            var csvBtn = document.createElement('button');
            csvBtn.id = 'dg-export-csv-btn';
            csvBtn.type = 'button';
            csvBtn.className = 'dg-nav-pill inline-flex items-center justify-center h-10 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-slate-200 transition cursor-pointer';
            csvBtn.innerHTML = '&#11015; Export CSV';
            csvBtn.onclick = function () { exportChannelAuditCsv(lastAuditData); };

            var kitLink = document.createElement('a');
            kitLink.id = 'dg-media-kit-btn';
            kitLink.href = '/kit.php?handle=' + encodeURIComponent(payload.channel.handle || payload.channel.id || '');
            kitLink.className = 'dg-nav-pill inline-flex items-center justify-center h-10 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-bold text-slate-200 transition cursor-pointer';
            kitLink.innerHTML = 'Media Kit &rarr;';

            bar.insertBefore(kitLink, bar.firstChild);
            bar.insertBefore(csvBtn, bar.firstChild);
            bar.insertBefore(watchBtn, bar.firstChild);
          } else {
            document.getElementById('dg-watchlist-action-btn').innerHTML = payload.watchlisted
              ? '&#9733; Saved in Watchlist'
              : '&#9734; Save to Watchlist';
          }

          styleActionBarButtons(bar);
        }

        if (!isChannelAuditPage()) return;
        var optSec = document.getElementById('dg-title-optimizer-section');
        if (!optSec) {
          optSec = document.createElement('section');
          optSec.id = 'dg-title-optimizer-section';
          var fmtSec = document.getElementById('dg-format-videos-section');
          if (fmtSec && fmtSec.parentElement === mainEl) {
            mainEl.insertBefore(optSec, fmtSec);
          } else {
            mainEl.appendChild(optSec);
          }
        }

        var defaultTopic = '';
        if (Array.isArray(payload.videos) && payload.videos.length > 0) {
          defaultTopic = String(payload.videos[0].title || '').split(/[|\-–:?]/)[0].trim();
        }
        var generated = generateHighCtrTitles(defaultTopic, payload);

        function renderTitleRowsHtml(titlesArr) {
          return titlesArr.map(function (t, i) {
            return (
              '<div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-950/80 border border-slate-800">' +
                '<div class="min-w-0 flex-1 flex flex-wrap items-center gap-2">' +
                  '<span class="text-xs sm:text-sm font-semibold text-white">' + (i + 1) + '. ' + escHtml(t) + '</span>' +
                  '<span class="px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-[10px] font-mono font-bold whitespace-nowrap">' +
                    t.length + '/100 chars' +
                  '</span>' +
                '</div>' +
                '<button type="button" data-copy-text="' + escHtml(t) + '" class="dg-nav-pill shrink-0 px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-700 text-[11px] font-bold text-slate-200 cursor-pointer">' +
                  'Copy' +
                '</button>' +
              '</div>'
            );
          }).join('');
        }

        optSec.innerHTML =
          '<div class="w-full rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
            '<div class="flex flex-wrap items-start justify-between gap-3">' +
              '<div>' +
                '<span class="inline-block px-2.5 py-0.5 rounded-full bg-purple-500/15 border border-purple-500/30 text-purple-300 text-[11px] font-bold uppercase tracking-wider mb-1.5">AI Content Optimizer</span>' +
                '<h2 class="text-lg sm:text-xl font-extrabold text-white">High-CTR Title &amp; Tag Generator for ' + escHtml(payload.channel.title || '') + '</h2>' +
                '<p class="text-xs text-slate-400 mt-0.5">' + escHtml(generated.benchmarkNote) + '</p>' +
              '</div>' +
              '<span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-[11px] font-mono text-slate-300">YouTube Limits: &le;100 Title &bull; &le;500 Tags</span>' +
            '</div>' +
            '<div class="flex flex-col sm:flex-row gap-2.5">' +
              '<input type="text" id="dg-title-opt-input" maxlength="80" value="' + escHtml(generated.defaultInputTopic) + '" placeholder="Enter next video topic or keyword..." class="flex-1 rounded-xl bg-slate-950 border border-slate-700 px-4 py-2.5 text-xs sm:text-sm text-white outline-none focus:border-indigo-500">' +
              '<button type="button" id="dg-title-opt-btn" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs sm:text-sm font-bold cursor-pointer whitespace-nowrap">' +
                'Generate High-CTR Titles' +
              '</button>' +
            '</div>' +
            '<div id="dg-title-opt-results" class="space-y-2">' + renderTitleRowsHtml(generated.titles) + '</div>' +
            '<div class="p-3.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-wrap items-center justify-between gap-3">' +
              '<div class="min-w-0 flex-1">' +
                '<div class="flex items-center gap-2 mb-1">' +
                  '<span class="text-[11px] font-bold uppercase tracking-wider text-indigo-400">Recommended SEO Tags</span>' +
                  '<span id="dg-tags-char-badge" class="px-2 py-0.5 rounded-md bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-[10px] font-mono font-bold">' +
                    generated.tagsCharCount + '/500 chars' +
                  '</span>' +
                '</div>' +
                '<p id="dg-title-opt-tags" class="text-xs text-slate-300 break-words">' + escHtml(generated.tagsCsv) + '</p>' +
              '</div>' +
              '<button type="button" id="dg-copy-tags-btn" data-copy-text="' + escHtml(generated.tagsCsv) + '" class="dg-nav-pill shrink-0 px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-xs font-bold text-slate-200 cursor-pointer">' +
                'Copy Tags' +
              '</button>' +
            '</div>' +
          '</div>';

        function wireCopyButtons(root) {
          root.querySelectorAll('[data-copy-text]').forEach(function (btn) {
            btn.onclick = function () {
              var txt = btn.getAttribute('data-copy-text') || '';
              if (navigator.clipboard) {
                navigator.clipboard.writeText(txt).catch(function () {});
              }
              var orig = btn.textContent;
              btn.textContent = 'Copied!';
              setTimeout(function () { btn.textContent = orig; }, 1200);
            };
          });
        }
        wireCopyButtons(optSec);

        var genBtn = document.getElementById('dg-title-opt-btn');
        var topicInp = document.getElementById('dg-title-opt-input');
        if (genBtn && topicInp) {
          genBtn.onclick = function () {
            var res = generateHighCtrTitles(topicInp.value, lastAuditData);
            var listEl = document.getElementById('dg-title-opt-results');
            var tagsEl = document.getElementById('dg-title-opt-tags');
            var tagsBadge = document.getElementById('dg-tags-char-badge');
            var copyTagsBtn = document.getElementById('dg-copy-tags-btn');
            if (listEl) listEl.innerHTML = renderTitleRowsHtml(res.titles);
            if (tagsEl) tagsEl.textContent = res.tagsCsv;
            if (tagsBadge) tagsBadge.textContent = res.tagsCharCount + '/500 chars';
            if (copyTagsBtn) copyTagsBtn.setAttribute('data-copy-text', res.tagsCsv);
            wireCopyButtons(optSec);
          };
        }
      }

      function findStandaloneStaticCard(mainEl, regex) {
        var headings = mainEl.querySelectorAll('h2, h3');
        for (var i = 0; i < headings.length; i++) {
          var h = headings[i];
          if (regex.test((h.textContent || '').trim())) {
            var cur = h.parentElement;
            var bestBlock = null;
            while (cur && cur !== mainEl) {
              if (
                cur.querySelector('input[type="text"], input[type="search"]') ||
                cur.querySelector('#dg-title-optimizer-section, #dg-format-videos-section, #dg-daily-history-section, #dg-unified-faq-wrapper') ||
                cur.id === 'results' ||
                cur.id === 'audit-results'
              ) {
                break;
              }
              if (
                cur.tagName === 'SECTION' ||
                (cur.className && (cur.className.indexOf('rounded-') !== -1 || cur.className.indexOf('space-y-') !== -1 || cur.className.indexOf('mt-') !== -1)) ||
                (cur.parentElement && cur.parentElement.querySelector('input[type="text"], input[type="search"]'))
              ) {
                bestBlock = cur;
              }
              cur = cur.parentElement;
            }
            return bestBlock || h.parentElement;
          }
        }
        return null;
      }

      function enforceSectionOrderAndBottomCards() {
        if (!isChannelAuditPage()) return;
        var mainEl = document.querySelector('main');
        if (!mainEl) return;

        var optEl     = document.getElementById('dg-title-optimizer-section');
        var fmtEl     = document.getElementById('dg-format-videos-section');
        var chartEl   = document.getElementById('dg-growth-chart-section');
        var historyEl = document.getElementById('dg-daily-history-section');
        var faqEl     = document.getElementById('dg-unified-faq-wrapper');

        [optEl, fmtEl, chartEl, historyEl, faqEl].forEach(function (sec) {
          if (sec) {
            mainEl.appendChild(sec);
          }
        });

        var firstInjected = optEl || fmtEl;
        if (firstInjected && firstInjected.previousElementSibling) {
          var prevWrapper = firstInjected.previousElementSibling;
          prevWrapper.style.setProperty('padding-bottom', '0px', 'important');
          prevWrapper.style.setProperty('margin-bottom', '0px', 'important');
          if (prevWrapper.lastElementChild && (!prevWrapper.lastElementChild.className || prevWrapper.lastElementChild.className.indexOf('rounded-') === -1)) {
            prevWrapper.lastElementChild.style.setProperty('padding-bottom', '0px', 'important');
            prevWrapper.lastElementChild.style.setProperty('margin-bottom', '0px', 'important');
          }
          prevWrapper.querySelectorAll('div, section').forEach(function (node) {
            if (node.children.length === 0 && !(node.textContent || '').trim() && node.id !== 'google_translate_element' && !node.querySelector('canvas, img, svg, input')) {
              node.style.display = 'none';
            }
          });
        }

        var popularCard = findStandaloneStaticCard(mainEl, /Popular\s+YouTube\s+Channels\s+to\s+Inspect/i);
        var howCard     = findStandaloneStaticCard(mainEl, /How\s+dginfotech\.ai\s+Audits\s+YouTube\s+Channels/i);

        [
          { key: 'popular', card: popularCard },
          { key: 'how',     card: howCard }
        ].forEach(function (item) {
          var card = item.card;
          if (!card) return;

          var wrapperId = 'dg-bottom-static-' + item.key;
          var wrapper = document.getElementById(wrapperId);
          if (!wrapper) {
            if (card.parentElement && card.parentElement !== mainEl && card.parentElement.children.length === 1 && !card.parentElement.querySelector('input')) {
              wrapper = card.parentElement;
              wrapper.id = wrapperId;
            } else {
              wrapper = document.createElement('section');
              wrapper.id = wrapperId;
              wrapper.appendChild(card);
            }
          }

          wrapper.classList.add('dg-bottom-static-section');
          if (card !== wrapper && card.className && card.className.indexOf('rounded-') !== -1) {
            card.style.setProperty('padding-top', '1.75rem', 'important');
            card.style.setProperty('padding-bottom', '1.75rem', 'important');
          }

          mainEl.appendChild(wrapper);
        });
      }

      function syncAuditUiSafely(payload) {
        if (isSyncingDom) return;
        isSyncingDom = true;
        try {
          enforceTwoByTwoTrajectoryGrid();
          normalizeStaticFaqCards();
          injectCompareQuickMatchup();
          enhanceOutlierCardsWithFormatFilter(payload);

          var gradeMap = {
            'A+': 'Elite Momentum',
            'A':  'High Growth',
            'B+': 'Strong Momentum',
            'B':  'Developing Channel',
            'C+': 'Early Stage',
            'C':  'Growing Channel'
          };

          var mainRoot = document.querySelector('main') || document.body;
          if (!mainRoot) return;

          mainRoot.querySelectorAll('span, div, p').forEach(function (el) {
            if (el.children.length === 0) {
              var txt = (el.textContent || '').trim();
              var gm = txt.match(/^Grade\s+([A-F][+-]?)\s*\(\s*\)$/i);
              if (gm) {
                var g = gm[1].toUpperCase();
                el.textContent = 'Grade ' + g + ' (' + (gradeMap[g] || 'Verified Score') + ')';
              }
            }
          });

          if (!payload || !payload.ok || !payload.channel || !isChannelAuditPage()) return;
          var ch = payload.channel;
          var m  = payload.metrics || ch;
          var subs = Number(ch.subscribers || 0);
          var isMonetized = Boolean(ch.monetized) && subs >= 1000;
          var blendedRpm = Number(m.rpm != null ? m.rpm : (ch.rpm != null ? ch.rpm : 0));
          var monthlyRev = isMonetized ? Math.round(Number(m.monthlyRevenue != null ? m.monthlyRevenue : (ch.monthlyRevenue || 0))) : 0;
          var annualRev  = isMonetized ? Math.round(Number(m.annualRevenue != null ? m.annualRevenue : (monthlyRev * 12))) : 0;
          var shortsPct  = Number(ch.shortsSharePct || m.shortsSharePct || 0);

          mainRoot.querySelectorAll('div').forEach(function (box) {
            if (box.children.length >= 2 && box.children.length <= 4) {
              var label = (box.children[0].textContent || '').trim();
              if (/^Est\.\s*(Monthly|Blended)\s*(RPM|Ad\s*Income)/i.test(label)) {
                var targetLabel = !isMonetized
                  ? 'Est. Monthly Ad Income'
                  : (shortsPct >= 50
                      ? 'Est. Blended RPM ($' + blendedRpm.toFixed(2) + ')'
                      : 'Est. Monthly RPM ($' + blendedRpm.toFixed(2) + ')');
                var targetVal = !isMonetized ? '$0' : '$' + monthlyRev.toLocaleString('en-US');
                var targetSub = !isMonetized ? 'Not Monetized (<1K subs)' : '$' + annualRev.toLocaleString('en-US') + '/yr';

                if (box.children[0].textContent !== targetLabel) box.children[0].textContent = targetLabel;
                if (box.children[1].textContent !== targetVal)   box.children[1].textContent = targetVal;
                if (box.children[2] && box.children[2].textContent !== targetSub) {
                  box.children[2].textContent = targetSub;
                }
              }
            }
          });

          renderRevenueLeakDiagnostic(payload);
          renderSponsorshipRateCard(payload);
          renderRetentionTools(payload);
          renderFormatAndTopVideosSection(payload);
          renderGrowthChartSection(payload);
          renderDailyHistoryLedger(payload);
          renderUnifiedChannelFaq(payload);
          enforceTwoByTwoTrajectoryGrid();
          enforceSectionOrderAndBottomCards();
        } finally {
          isSyncingDom = false;
        }
      }

      if (window.fetch) {
        var origFetch = window.fetch;
        window.fetch = function () {
          var reqUrl = (typeof arguments[0] === 'string') ? arguments[0] : (arguments[0] && arguments[0].url) || '';
          return origFetch.apply(this, arguments).then(function (response) {
            try {
              if (reqUrl.indexOf('api.php') !== -1 && reqUrl.indexOf('action=track_query') === -1 && reqUrl.indexOf('action=watchlist_') === -1) {
                var parsedUrl = new URL(reqUrl, window.location.origin);
                var q1 = parsedUrl.searchParams.get('q') || parsedUrl.searchParams.get('a') || parsedUrl.searchParams.get('domain') || '';
                var q2 = parsedUrl.searchParams.get('b') || '';
                var currentRoute = (window.location.pathname || '/').replace(/\/+$/, '') || '/';

                if (q1 !== '' && currentRoute !== '/' && currentRoute.indexOf('/channel/') !== 0) {
                  var queryLabel = q2 !== '' ? (q1 + ' vs ' + q2) : q1;
                  var pingUrl = '/api.php?action=track_query&page=' + encodeURIComponent(currentRoute) + '&detail=' + encodeURIComponent('Queried: ' + queryLabel);
                  origFetch(pingUrl, { credentials: 'same-origin', keepalive: true }).catch(function () {});
                }

                if (reqUrl.indexOf('action=domain') === -1) {
                  response.clone().json().then(function (data) {
                    if (isChannelAuditPage()) {
                      lastAuditData = data;
                      ledgerExpanded = false;
                      outlierFormatTab = 'all';
                      syncChannelCleanUrl(data);
                    }
                    setTimeout(function () { syncAuditUiSafely(data); }, 60);
                    setTimeout(function () { syncAuditUiSafely(data); }, 300);
                  }).catch(function () {});
                }
              }
            } catch (e) {}
            return response;
          });
        };
      }

      applyDgTheme(getSavedTheme());
      enforceTwoByTwoTrajectoryGrid();
      normalizeStaticFaqCards();
      injectCompareQuickMatchup();
      enhanceOutlierCardsWithFormatFilter(lastAuditData);

      window.addEventListener('resize', enforceTwoByTwoTrajectoryGrid);

      document.addEventListener('click', function () {
        var isLightNow = document.documentElement.classList.contains('light') ||
                         document.documentElement.classList.contains('light-theme') ||
                         document.documentElement.getAttribute('data-theme') === 'light';
        setTimeout(function () { syncLanguageMenuTheme(isLightNow); }, 0);
      });

      document.addEventListener('DOMContentLoaded', function () {
        applyDgTheme(getSavedTheme());
        enforceTwoByTwoTrajectoryGrid();
        normalizeStaticFaqCards();
        injectCompareQuickMatchup();
        enhanceOutlierCardsWithFormatFilter(lastAuditData);
        syncAuditUiSafely(lastAuditData);
        setTimeout(autoTriggerChannelFromPath, 120);
      });
    })();
  </script>
</body>
</html>
