<?php
// public_html/kit.php — Shareable Creator Media Kit & Brand Deal Pricing Engine
require_once __DIR__ . '/db.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$rawHandle = trim((string)($_GET['handle'] ?? $_GET['q'] ?? '@dgbhaktideep'));
if ($rawHandle === '') {
    $rawHandle = '@dgbhaktideep';
}
$handleSlug = ltrim($rawHandle, '@/');
$displayHandle = '@' . $handleSlug;

$pageTitle = $displayHandle . ' — Creator Media Kit & Sponsorship Rates | dginfotech.ai';
$pageDescription = 'Live YouTube media kit, audience engagement, viral outlier score, sponsorship pricing tiers, and brand pitch templates for ' . $displayHandle;
require_once __DIR__ . '/header.php';
?>

<style>
  @media print {
    header, footer, #dg-global-footer, .no-print { display: none !important; }
    body, main { background: #ffffff !important; color: #0f172a !important; }
    .kit-card { border-color: #cbd5e1 !important; background: #ffffff !important; color: #0f172a !important; box-shadow: none !important; }
    .kit-card h1, .kit-card h2, .kit-card h3, .kit-card p, .kit-card span, .kit-card strong { color: #0f172a !important; }
  }
</style>

<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-6">
  <!-- Top Controls (Hidden on Print) -->
  <div class="no-print flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-slate-900/80 border border-slate-800 p-4">
    <form method="GET" action="/kit.php" class="flex flex-1 min-w-[240px] items-center gap-2">
      <input
        type="text"
        name="handle"
        value="<?= htmlspecialchars($displayHandle, ENT_QUOTES, 'UTF-8') ?>"
        placeholder="@channelhandle"
        class="flex-1 rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2 text-xs sm:text-sm text-white outline-none focus:border-indigo-500"
      >
      <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold cursor-pointer whitespace-nowrap">
        Load Media Kit
      </button>
    </form>

    <div class="flex items-center gap-2">
      <button type="button" onclick="copyKitLink()" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-semibold cursor-pointer">
        Copy Share Link
      </button>
      <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
        Export PDF
      </button>
    </div>
  </div>

  <!-- Loading State -->
  <div id="kit-loading" class="rounded-3xl bg-slate-900/80 border border-slate-800 p-10 text-center space-y-2">
    <p class="text-sm font-semibold text-white">Fetching live YouTube telemetry for <?= htmlspecialchars($displayHandle, ENT_QUOTES, 'UTF-8') ?>…</p>
    <p class="text-xs text-slate-400">Calculating engagement rate, median views &amp; sponsorship rate card.</p>
  </div>

  <!-- Error State -->
  <div id="kit-error" class="hidden rounded-3xl bg-rose-500/15 border border-rose-500/40 p-6 text-center space-y-2">
    <p id="kit-error-msg" class="text-sm font-semibold text-rose-300">Could not load channel data.</p>
  </div>

  <!-- Media Kit Output -->
  <div id="kit-content" class="hidden space-y-6">
    <!-- Hero Profile Card -->
    <div class="kit-card rounded-3xl bg-slate-900/85 border border-slate-800 p-6 sm:p-8 shadow-xl">
      <div class="flex flex-wrap items-center justify-between gap-6">
        <div class="flex items-center gap-4 min-w-0">
          <img id="kit-avatar" src="" alt="" class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl object-cover border border-slate-700 shrink-0 hidden">
          <div class="min-w-0">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-[10px] font-bold uppercase tracking-wider mb-1">
              Official Media Kit &bull; Live Verified
            </span>
            <h1 id="kit-title" class="text-2xl sm:text-3xl font-extrabold text-white truncate">Channel</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-0.5">
              <span id="kit-handle" class="font-mono text-indigo-400"></span> &bull;
              <span id="kit-niche"></span> &bull;
              <span id="kit-country"></span>
            </p>
          </div>
        </div>
        <div class="text-left sm:text-right">
          <span id="kit-grade" class="inline-block px-3.5 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs sm:text-sm font-extrabold">
            Grade B
          </span>
          <p class="text-[11px] text-slate-400 mt-1.5">Updated <?= date('M j, Y') ?></p>
        </div>
      </div>

      <!-- Core KPI Strip -->
      <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-6 pt-6 border-t border-slate-800/80">
        <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Subscribers</p>
          <p id="kit-subs" class="text-xl sm:text-2xl font-extrabold text-white mt-1">—</p>
        </div>
        <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Est. Monthly Views</p>
          <p id="kit-monthly-views" class="text-xl sm:text-2xl font-extrabold text-cyan-400 mt-1">—</p>
        </div>
        <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Engagement Rate</p>
          <p id="kit-engagement" class="text-xl sm:text-2xl font-extrabold text-emerald-400 mt-1">—</p>
        </div>
        <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Avg Views / Video</p>
          <p id="kit-avg-views" class="text-xl sm:text-2xl font-extrabold text-purple-400 mt-1">—</p>
        </div>
      </div>
    </div>

    <!-- Sponsorship Rate Card -->
    <div class="kit-card rounded-3xl bg-slate-900/85 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">
      <div>
        <h2 class="text-lg sm:text-xl font-extrabold text-white">Estimated Brand Deal Rate Card</h2>
        <p class="text-xs text-slate-400 mt-0.5">Calculated from average views per video, audience engagement, and niche CPM benchmarks (USD).</p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-5 space-y-1">
          <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Conservative</span>
          <p id="rate-low" class="text-2xl sm:text-3xl font-extrabold text-white">$0</p>
          <p class="text-xs text-slate-400">30s–45s shoutout / pinned comment</p>
        </div>
        <div class="rounded-2xl bg-indigo-500/10 border border-indigo-500/40 p-5 space-y-1">
          <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-300">Market Rate (Recommended)</span>
          <p id="rate-mid" class="text-2xl sm:text-3xl font-extrabold text-indigo-300">$0</p>
          <p class="text-xs text-slate-300">60s–90s integrated sponsor segment</p>
        </div>
        <div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-5 space-y-1">
          <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-400">Dedicated / Premium</span>
          <p id="rate-high" class="text-2xl sm:text-3xl font-extrabold text-emerald-400">$0</p>
          <p class="text-xs text-slate-400">Dedicated video + 30-day usage rights</p>
        </div>
      </div>
    </div>

    <!-- Cold Brand Pitch Templates -->
    <div class="kit-card rounded-3xl bg-slate-900/85 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">
      <div>
        <h2 class="text-lg sm:text-xl font-extrabold text-white">Ready-to-Send Brand Pitch Emails</h2>
        <p class="text-xs text-slate-400 mt-0.5">Personalized with this channel’s live numbers. Click Copy to paste directly into Gmail.</p>
      </div>
      <div id="kit-pitches" class="space-y-3"></div>
    </div>
  </div>
</section>

<script>
(function () {
  var targetHandle = <?= json_encode($displayHandle) ?>;

  function fmtCompact(n) {
    var num = Number(n || 0);
    if (num >= 1e9) return (num / 1e9).toFixed(2).replace(/\.00$/, '') + 'B';
    if (num >= 1e6) return (num / 1e6).toFixed(2).replace(/\.00$/, '') + 'M';
    if (num >= 1e3) return (num / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
    return Math.round(num).toLocaleString('en-US');
  }

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  window.copyKitLink = function () {
    var url = window.location.origin + '/kit.php?handle=' + encodeURIComponent(targetHandle);
    if (navigator.clipboard) navigator.clipboard.writeText(url).catch(function () {});
    alert('Media Kit link copied: ' + url);
  };

  fetch('/api.php?action=audit&q=' + encodeURIComponent(targetHandle))
    .then(function (r) { return r.json(); })
    .then(function (data) {
      document.getElementById('kit-loading').classList.add('hidden');
      if (!data || !data.ok || !data.channel) {
        document.getElementById('kit-error').classList.remove('hidden');
        document.getElementById('kit-error-msg').textContent = (data && data.error) || 'Channel not found.';
        return;
      }

      var ch = data.channel;
      var m = data.metrics || ch;
      var subs = Number(ch.subscribers || 0);
      var monthlyViews = Number(ch.monthlyViews || m.monthlyViews || 0);
      var avgViews = Number(ch.avgViewsPerVideo || m.avgViews || 0);
      var engRate = Number(ch.engagementRate || m.engagementRate || 0);
      var rpm = Number(m.rpm || ch.rpm || 2.5);

      document.getElementById('kit-content').classList.remove('hidden');
      document.getElementById('kit-title').textContent = ch.title || targetHandle;
      document.getElementById('kit-handle').textContent = ch.handle || targetHandle;
      document.getElementById('kit-niche').textContent = ch.niche || 'Creator';
      document.getElementById('kit-country').textContent = ch.country || 'GLOBAL';
      document.getElementById('kit-grade').textContent = 'Grade ' + (ch.grade || 'B') + (ch.gradeLabel ? (' · ' + ch.gradeLabel) : '');

      var av = document.getElementById('kit-avatar');
      if (ch.avatar) { av.src = ch.avatar; av.classList.remove('hidden'); }

      document.getElementById('kit-subs').textContent = fmtCompact(subs);
      document.getElementById('kit-monthly-views').textContent = fmtCompact(monthlyViews);
      document.getElementById('kit-engagement').textContent = engRate.toFixed(2) + '%';
      document.getElementById('kit-avg-views').textContent = fmtCompact(avgViews);

      // Sponsorship pricing math based on CPM + engagement multiplier
      var baseCpm = Math.max(12, Math.min(45, rpm * 6.5));
      var engMult = engRate >= 4 ? 1.25 : (engRate >= 2 ? 1.0 : 0.85);
      var estMid = Math.max(75, Math.round(((Math.max(avgViews, 500) / 1000) * baseCpm * engMult) / 25) * 25);
      var estLow = Math.max(50, Math.round((estMid * 0.6) / 25) * 25);
      var estHigh = Math.max(150, Math.round((estMid * 2.1) / 25) * 25);

      document.getElementById('rate-low').textContent = '$' + estLow.toLocaleString('en-US');
      document.getElementById('rate-mid').textContent = '$' + estMid.toLocaleString('en-US');
      document.getElementById('rate-high').textContent = '$' + estHigh.toLocaleString('en-US');

      var kitUrl = window.location.origin + '/kit.php?handle=' + encodeURIComponent(ch.handle || targetHandle);
      var pitches = [
        {
          label: '1. Direct Integration Pitch (Short & High-Reply)',
          body: 'Subject: Partnership idea for [Brand Name] x ' + (ch.title || targetHandle) + '\n\nHi [First Name],\n\nI run ' + (ch.title || targetHandle) + ' (' + fmtCompact(subs) + ' subs, ' + fmtCompact(monthlyViews) + ' monthly views, ' + engRate.toFixed(2) + '% engagement) in the ' + (ch.niche || 'creator') + ' space.\n\nOur audience actively looks for tools/products like [Brand Name]. I have an upcoming video where a 60-second integration would fit naturally.\n\nLive media kit & metrics: ' + kitUrl + '\nStandard 60s integration rate: $' + estMid.toLocaleString('en-US') + '\n\nOpen to exploring a test integration next month?\n\nBest,\n[Your Name]'
        },
        {
          label: '2. Dedicated Video + Usage Rights Pitch',
          body: 'Subject: Dedicated YouTube review for [Brand Name]\n\nHi [First Name],\n\nLove what you are building with [Brand Name]. Our YouTube channel averages ' + fmtCompact(avgViews) + ' views per upload with ' + engRate.toFixed(2) + '% engagement.\n\nI would love to produce a dedicated walkthrough/review for [Brand Name], including 30-day paid-ad usage rights, for $' + estHigh.toLocaleString('en-US') + '.\n\nVerified live stats: ' + kitUrl + '\n\nLet me know if I can send over a 3-bullet concept.\n\nBest,\n[Your Name]'
        },
        {
          label: '3. Quick Follow-Up (Send 4 Days Later)',
          body: 'Subject: Re: Partnership idea for [Brand Name]\n\nHi [First Name],\n\nFloating this back up briefly in case it got buried. We are locking in next month’s sponsor slots on ' + (ch.title || targetHandle) + ' (' + fmtCompact(monthlyViews) + ' views/mo).\n\nHappy to share a flexible starter package at $' + estLow.toLocaleString('en-US') + ' if you want to test performance first.\n\nBest,\n[Your Name]'
        }
      ];

      document.getElementById('kit-pitches').innerHTML = pitches.map(function (p, i) {
        return '<div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4 space-y-2">' +
          '<div class="flex items-center justify-between gap-2">' +
            '<span class="text-xs font-bold text-indigo-300">' + esc(p.label) + '</span>' +
            '<button type="button" data-pitch="' + esc(p.body) + '" class="no-print px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-[11px] font-semibold cursor-pointer">Copy Email</button>' +
          '</div>' +
          '<pre class="text-xs text-slate-300 whitespace-pre-wrap font-sans leading-relaxed">' + esc(p.body) + '</pre>' +
        '</div>';
      }).join('');

      document.querySelectorAll('[data-pitch]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          if (navigator.clipboard) navigator.clipboard.writeText(btn.getAttribute('data-pitch') || '').catch(function () {});
          var orig = btn.textContent;
          btn.textContent = 'Copied!';
          setTimeout(function () { btn.textContent = orig; }, 1200);
        });
      });
    })
    .catch(function () {
      document.getElementById('kit-loading').classList.add('hidden');
      document.getElementById('kit-error').classList.remove('hidden');
      document.getElementById('kit-error-msg').textContent = 'Network error while loading channel stats.';
    });
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
