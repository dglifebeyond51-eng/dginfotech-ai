<?php
// top-websites.php — Live Domain Status, SSL, Latency & Global Website Authority Checker
if (file_exists(__DIR__ . '/activity-logger.php')) {
    require_once __DIR__ . '/activity-logger.php';
} elseif (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
}

$pageTitle = 'Live Domain Status & Website Authority Checker | dginfotech.ai';
$pageDescription = 'Inspect live HTTP status codes, response latency, SSL certificate validity, and server headers for any domain alongside global digital benchmarks.';
require_once __DIR__ . '/header.php';

$globalBenchmarks = [
    ['rank' => 1,  'domain' => 'google.com',     'category' => 'Search & Cloud',       'authority' => 100, 'avgLatency' => '~35 ms'],
    ['rank' => 2,  'domain' => 'youtube.com',    'category' => 'Video & Creator Media', 'authority' => 100, 'avgLatency' => '~45 ms'],
    ['rank' => 3,  'domain' => 'github.com',     'category' => 'Developer Platform',    'authority' => 98,  'avgLatency' => '~65 ms'],
    ['rank' => 4,  'domain' => 'wikipedia.org',  'category' => 'Reference & Knowledge', 'authority' => 97,  'avgLatency' => '~55 ms'],
    ['rank' => 5,  'domain' => 'openai.com',     'category' => 'Artificial Intelligence','authority' => 95,  'avgLatency' => '~75 ms'],
    ['rank' => 6,  'domain' => 'cloudflare.com', 'category' => 'Edge & Web Security',   'authority' => 95,  'avgLatency' => '~30 ms'],
    ['rank' => 7,  'domain' => 'amazon.com',     'category' => 'Global E-Commerce',     'authority' => 97,  'avgLatency' => '~85 ms'],
    ['rank' => 8,  'domain' => 'dginfotech.ai',  'category' => 'Creator Intelligence',  'authority' => 88,  'avgLatency' => '~95 ms'],
];
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-10">
  <!-- Hero Domain Probe Card -->
  <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-indigo-950/60 to-slate-900 border border-slate-800 p-6 sm:p-10 shadow-2xl space-y-6">
    <div class="space-y-3 max-w-3xl">
      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-semibold">
        Live Infrastructure &amp; Domain Probe
      </span>
      <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white">
        Live Domain Status &amp; Website Authority Checker
      </h1>
      <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
        Inspect live HTTP status codes, response latency, SSL certificate validity, and server headers for any domain alongside global digital benchmarks.
      </p>
    </div>

    <form id="domain-probe-form" class="flex flex-col sm:flex-row gap-3">
      <input
        type="text"
        id="domain-input"
        value="dginfotech.ai"
        placeholder="e.g. dginfotech.ai, youtube.com, github.com"
        required
        class="flex-1 rounded-2xl bg-slate-950 border border-slate-700/80 px-5 py-4 text-sm sm:text-base text-white placeholder-slate-500 outline-none focus:border-indigo-500 transition"
      >
      <button
        type="submit"
        id="domain-probe-btn"
        class="px-7 py-4 rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-bold text-sm sm:text-base shadow-lg shadow-indigo-600/25 whitespace-nowrap transition"
      >
        Probe Domain
      </button>
    </form>

    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
      <span>Try:</span>
      <button type="button" data-try-domain="dginfotech.ai" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium transition">
        dginfotech.ai
      </button>
      <button type="button" data-try-domain="youtube.com" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium transition">
        youtube.com
      </button>
      <button type="button" data-try-domain="github.com" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium transition">
        github.com
      </button>
    </div>

    <div id="domain-probe-error" class="hidden rounded-2xl bg-rose-500/15 border border-rose-500/40 px-4 py-3 text-xs sm:text-sm text-rose-300"></div>

    <!-- Live Probe Result Panel -->
    <div id="domain-probe-result" class="hidden pt-2 space-y-5">
      <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="rounded-2xl bg-slate-950/90 border border-slate-800 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Live Status</p>
          <p id="res-status" class="text-xl font-extrabold text-emerald-400 mt-1">—</p>
          <p id="res-http-code" class="text-xs text-slate-400 mt-0.5">HTTP —</p>
        </div>

        <div class="rounded-2xl bg-slate-950/90 border border-slate-800 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Response Latency</p>
          <p id="res-latency" class="text-xl font-extrabold text-indigo-400 mt-1">— ms</p>
          <p id="res-ip" class="text-xs font-mono text-slate-400 mt-0.5">IP: —</p>
        </div>

        <div class="rounded-2xl bg-slate-950/90 border border-slate-800 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">SSL Certificate</p>
          <p id="res-ssl" class="text-xl font-extrabold text-emerald-400 mt-1">—</p>
          <p id="res-ssl-exp" class="text-xs text-slate-400 mt-0.5 truncate">Expires: —</p>
        </div>

        <div class="rounded-2xl bg-slate-950/90 border border-slate-800 p-4">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Server / Edge</p>
          <p id="res-server" class="text-base font-extrabold text-white mt-1 truncate">—</p>
          <p id="res-cache" class="text-xs text-slate-400 mt-0.5 truncate">Cache: —</p>
        </div>

        <div class="rounded-2xl bg-slate-950/90 border border-slate-800 p-4 col-span-2 lg:col-span-1">
          <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-400">Readiness Score</p>
          <p id="res-score" class="text-xl font-extrabold text-cyan-400 mt-1">— / 100</p>
          <p id="res-ssl-issuer" class="text-xs text-slate-400 mt-0.5 truncate">CA: —</p>
        </div>
      </div>

      <div class="rounded-2xl bg-slate-950/90 border border-slate-800 p-5">
        <div class="flex items-center justify-between gap-2 mb-3">
          <h2 class="text-sm font-bold text-white">Captured HTTP Response Headers</h2>
          <a id="res-visit-link" href="#" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-indigo-400 hover:underline">
            Open Live URL &rarr;
          </a>
        </div>
        <div id="res-headers-grid" class="grid grid-cols-1 md:grid-cols-2 gap-2 text-xs font-mono"></div>
      </div>
    </div>
  </div>

  <!-- Global Digital Benchmarks Table -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div>
        <h2 class="text-xl sm:text-2xl font-extrabold text-white">Global Digital Authority &amp; Latency Benchmarks</h2>
        <p class="text-xs sm:text-sm text-slate-400 mt-0.5">Click any benchmark domain below to run a live HTTP, SSL, and header inspection.</p>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs sm:text-sm">
        <thead>
          <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
            <th class="py-3 pr-3">Rank</th>
            <th class="py-3 px-3">Domain</th>
            <th class="py-3 px-3">Category</th>
            <th class="py-3 px-3">Authority Index</th>
            <th class="py-3 px-3">Typical Edge Latency</th>
            <th class="py-3 pl-3 text-right">Action</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/70">
          <?php foreach ($globalBenchmarks as $row): ?>
            <tr class="hover:bg-slate-800/30 transition">
              <td class="py-3 pr-3 font-mono font-bold text-slate-400">#<?= (int)$row['rank'] ?></td>
              <td class="py-3 px-3 font-bold text-white"><?= htmlspecialchars($row['domain'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-3 px-3 text-slate-300"><?= htmlspecialchars($row['category'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-3 px-3">
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 font-bold text-xs">
                  <?= (int)$row['authority'] ?> / 100
                </span>
              </td>
              <td class="py-3 px-3 font-mono text-slate-300"><?= htmlspecialchars($row['avgLatency'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-3 pl-3 text-right">
                <button
                  type="button"
                  data-try-domain="<?= htmlspecialchars($row['domain'], ENT_QUOTES, 'UTF-8') ?>"
                  class="px-3 py-1.5 rounded-lg bg-indigo-600/20 hover:bg-indigo-600/35 border border-indigo-500/35 text-indigo-300 text-xs font-semibold transition"
                >
                  Probe Live
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<script>
(function () {
  var form = document.getElementById('domain-probe-form');
  var input = document.getElementById('domain-input');
  var btn = document.getElementById('domain-probe-btn');
  var errBox = document.getElementById('domain-probe-error');
  var resultBox = document.getElementById('domain-probe-result');

  function escHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  async function runDomainProbe(domainName) {
    var clean = String(domainName || '').trim();
    if (!clean) return;
    input.value = clean;

    errBox.classList.add('hidden');
    errBox.textContent = '';
    btn.disabled = true;
    var origText = btn.textContent;
    btn.textContent = 'Probing...';

    try {
      var res = await fetch('/api.php?action=domain&domain=' + encodeURIComponent(clean), {
        headers: { 'Accept': 'application/json' }
      });
      var rawText = await res.text();
      var data;
      try {
        data = JSON.parse(rawText);
      } catch (parseErr) {
        throw new Error('Server returned HTTP ' + res.status + ' instead of JSON.');
      }

      if (!data || !data.ok) {
        throw new Error((data && data.error) ? data.error : 'Unable to probe domain.');
      }

      var statusEl = document.getElementById('res-status');
      statusEl.textContent = data.online ? 'Online' : (data.status || 'Offline');
      statusEl.className = 'text-xl font-extrabold mt-1 ' + (data.online ? 'text-emerald-400' : 'text-rose-400');

      document.getElementById('res-http-code').textContent = 'HTTP ' + (data.httpCode || 0);
      document.getElementById('res-latency').textContent = (data.latencyMs || 0) + ' ms';
      document.getElementById('res-ip').textContent = 'IP: ' + (data.ip || 'Unresolved');

      var sslEl = document.getElementById('res-ssl');
      sslEl.textContent = data.sslValid ? 'Valid HTTPS' : 'Unverified / HTTP';
      sslEl.className = 'text-xl font-extrabold mt-1 ' + (data.sslValid ? 'text-emerald-400' : 'text-amber-400');
      document.getElementById('res-ssl-exp').textContent = 'Expires: ' + (data.sslExpires || 'N/A');

      document.getElementById('res-server').textContent = data.server || 'Standard';
      document.getElementById('res-cache').textContent = 'Cache: ' + (data.cache || 'Standard');
      document.getElementById('res-score').textContent = (data.authorityScore || 0) + ' / 100';
      document.getElementById('res-ssl-issuer').textContent = 'CA: ' + (data.sslIssuer || 'N/A');

      var visitLink = document.getElementById('res-visit-link');
      visitLink.href = data.url || ('https://' + data.domain);

      var headersGrid = document.getElementById('res-headers-grid');
      var hdrs = data.headers || {};
      var keys = Object.keys(hdrs);
      if (keys.length === 0) {
        headersGrid.innerHTML = '<div class="text-slate-400 col-span-2">No response headers captured.</div>';
      } else {
        headersGrid.innerHTML = keys.map(function (k) {
          return '<div class="rounded-xl bg-slate-900/80 border border-slate-800 px-3 py-2 truncate">' +
                 '<span class="text-indigo-400 font-bold">' + escHtml(k) + ':</span> ' +
                 '<span class="text-slate-300">' + escHtml(hdrs[k]) + '</span>' +
                 '</div>';
        }).join('');
      }

      resultBox.classList.remove('hidden');
      resultBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } catch (err) {
      errBox.textContent = err && err.message ? err.message : 'Domain probe failed.';
      errBox.classList.remove('hidden');
    } finally {
      btn.disabled = false;
      btn.textContent = origText;
    }
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    runDomainProbe(input.value);
  });

  document.querySelectorAll('[data-try-domain]').forEach(function (el) {
    el.addEventListener('click', function () {
      runDomainProbe(el.getAttribute('data-try-domain'));
    });
  });
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
