<?php
// compare.php — Side-by-Side YouTube Channel Comparison (/compare & /compare/@channelA-vs-@channelB)
require_once __DIR__ . '/seo-channel-meta.php';

$rawSlug = trim((string)($_GET['pair'] ?? ''));
if ($rawSlug === '') {
    $reqPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
    if (preg_match('~^/compare/([^/]+)/?$~i', $reqPath, $m)) {
        $rawSlug = rawurldecode($m[1]);
    }
}

$chanAInput = trim((string)($_GET['a'] ?? ''));
$chanBInput = trim((string)($_GET['b'] ?? ''));

if ($rawSlug !== '' && preg_match('/^(.+?)-vs-(.+)$/i', $rawSlug, $pm)) {
    $chanAInput = trim($pm[1]);
    $chanBInput = trim($pm[2]);
}

function dgNormalizeCompareHandle(string $val): string
{
    $val = trim($val);
    if ($val === '') {
        return '';
    }
    if (preg_match('~youtube\.com/channel/(UC[a-zA-Z0-9_-]{20,})~i', $val, $m)) {
        return $m[1];
    }
    if (preg_match('~youtube\.com/(@[a-zA-Z0-9._-]+)~i', $val, $m)) {
        return $m[1];
    }
    if (strpos($val, 'UC') === 0 && strlen($val) >= 22) {
        return $val;
    }
    $clean = preg_replace('/[^a-zA-Z0-9@._-]/', '', $val);
    return $clean !== '' ? ('@' . ltrim($clean, '@')) : '';
}

$normA = dgNormalizeCompareHandle($chanAInput);
$normB = dgNormalizeCompareHandle($chanBInput);

$cachedA = $normA !== '' ? dgFindCachedChannelByQuery($normA) : null;
$cachedB = $normB !== '' ? dgFindCachedChannelByQuery($normB) : null;

$nameA = $cachedA['channel']['title'] ?? ($normA !== '' ? $normA : 'Channel A');
$nameB = $cachedB['channel']['title'] ?? ($normB !== '' ? $normB : 'Channel B');

if ($normA !== '' && $normB !== '') {
    $pageTitle = "{$nameA} vs {$nameB} — YouTube Channel Stats, Earnings & Growth Comparison | dginfotech.ai";
    $pageDescription = "Compare {$nameA} ({$normA}) vs {$nameB} ({$normB}) side-by-side: subscribers, total views, monthly views, Shorts vs. Long-form split, SEO score, and estimated YouTube RPM.";
} else {
    $pageTitle = "Compare YouTube <span class=\"dg-grad-text\">Channels</span> Side-by-Side — Subscribers, RPM & Viral Outliers | dginfotech.ai";
    $pageDescription = "Compare any two YouTube channels head-to-head in real time. Analyze subscribers, monthly views, engagement rate, video SEO scores, and estimated ad revenue.";
}

require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
  <div class="text-center max-w-3xl mx-auto mb-8">
    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 mb-3">
      Head-to-Head Intelligence
    </span>
    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white">
      Compare YouTube Channels
    </h1>
    <p class="mt-3 text-sm sm:text-base text-slate-400">
      Benchmark any two creators side-by-side across subscribers, 30-day velocity, engagement rate, SEO optimization, and estimated monthly RPM.
    </p>
  </div>

  <!-- Comparison Form -->
  <form id="compare-form" class="max-w-4xl mx-auto bg-slate-900/90 border border-slate-800 rounded-2xl p-4 sm:p-6 shadow-xl mb-10">
    <div class="grid grid-cols-1 md:grid-cols-11 gap-3 items-center">
      <div class="md:col-span-5">
        <label for="compare-a" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Channel A (@handle or URL)</label>
        <input id="compare-a" type="text" required
               value="<?= htmlspecialchars($normA, ENT_QUOTES, 'UTF-8') ?>"
               placeholder="e.g. @makeandmonetise"
               class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 text-sm">
      </div>

      <div class="md:col-span-1 flex justify-center pt-4 md:pt-5">
        <span class="w-9 h-9 rounded-full bg-indigo-600/20 border border-indigo-500/40 text-indigo-300 font-black text-xs flex items-center justify-center">
          VS
        </span>
      </div>

      <div class="md:col-span-5">
        <label for="compare-b" class="block text-xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">Channel B (@handle or URL)</label>
        <input id="compare-b" type="text" required
               value="<?= htmlspecialchars($normB, ENT_QUOTES, 'UTF-8') ?>"
               placeholder="e.g. @dgbhaktideep"
               class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-700 text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500 text-sm">
      </div>
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
        <span>Quick matchups:</span>
        <button type="button" data-pair-a="@MrBeast" data-pair-b="@TSeries" class="quick-pair px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 transition cursor-pointer">@MrBeast vs @TSeries</button>
        <button type="button" data-pair-a="@mkbhd" data-pair-b="@LinusTechTips" class="quick-pair px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 transition cursor-pointer">@mkbhd vs @LinusTechTips</button>
      </div>
      <button type="submit" id="compare-submit"
              class="w-full sm:w-auto px-6 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm shadow-lg shadow-indigo-600/20 transition cursor-pointer">
        Compare Live Now →
      </button>
    </div>
  </form>

  <!-- Status / Error -->
  <div id="compare-status" class="hidden max-w-4xl mx-auto mb-8 p-4 rounded-xl bg-slate-900 border border-slate-800 text-center text-sm text-slate-300"></div>

  <!-- Results Container -->
  <div id="compare-results" class="hidden max-w-6xl mx-auto space-y-8">
    <!-- Channel Profile Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6" id="compare-cards"></div>

    <!-- Metric-by-Metric Breakdown Table -->
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl overflow-hidden shadow-xl">
      <div class="px-6 py-4 border-b border-slate-800 flex items-center justify-between">
        <h2 class="text-base sm:text-lg font-bold text-white">Head-to-Head Performance Matrix</h2>
        <button type="button" id="copy-compare-link"
                class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-indigo-300 transition cursor-pointer">
          Copy Share Link
        </button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
          <thead>
            <tr class="border-b border-slate-800 text-xs uppercase tracking-wider text-slate-400 bg-slate-950/60">
              <th class="py-3.5 px-5">Metric</th>
              <th class="py-3.5 px-5" id="th-chan-a">Channel A</th>
              <th class="py-3.5 px-5" id="th-chan-b">Channel B</th>
              <th class="py-3.5 px-5 text-right">Leader</th>
            </tr>
          </thead>
          <tbody id="compare-tbody" class="divide-y divide-slate-800/70"></tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  const form = document.getElementById('compare-form');
  const inputA = document.getElementById('compare-a');
  const inputB = document.getElementById('compare-b');
  const statusEl = document.getElementById('compare-status');
  const resultsEl = document.getElementById('compare-results');
  const cardsEl = document.getElementById('compare-cards');
  const tbodyEl = document.getElementById('compare-tbody');
  const thA = document.getElementById('th-chan-a');
  const thB = document.getElementById('th-chan-b');
  const copyBtn = document.getElementById('copy-compare-link');

  function fmtNum(n) {
    n = Number(n || 0);
    if (n >= 1e9) return (n / 1e9).toFixed(2).replace(/\.00$/, '') + 'B';
    if (n >= 1e6) return (n / 1e6).toFixed(2).replace(/\.00$/, '') + 'M';
    if (n >= 1e3) return (n / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
    return n.toLocaleString();
  }

  function cleanSlug(raw) {
    const v = (raw || '').trim();
    const mHandle = v.match(/youtube\.com\/(@[a-zA-Z0-9._-]+)/i);
    if (mHandle) return mHandle[1];
    const mId = v.match(/youtube\.com\/channel\/(UC[a-zA-Z0-9_-]{20,})/i);
    if (mId) return mId[1];
    if (/^UC[a-zA-Z0-9_-]{20,}$/.test(v)) return v;
    return '@' + v.replace(/^@+/, '').replace(/[^a-zA-Z0-9._-]/g, '');
  }

  function esc(str) {
    const d = document.createElement('div');
    d.textContent = String(str ?? '');
    return d.innerHTML;
  }

  function renderProfileCard(ch, badgeColor) {
    const handle = ch.handle || '';
    const auditUrl = '/channel/' + encodeURIComponent(handle).replace(/%40/g, '@');
    return `
      <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-6 flex items-center justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
          <img src="${esc(ch.avatar)}" alt="${esc(ch.title)}" class="w-16 h-16 rounded-2xl object-cover border border-slate-700 shrink-0">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <h3 class="text-lg font-extrabold text-white truncate">${esc(ch.title)}</h3>
              <span class="px-2 py-0.5 rounded-md text-xs font-black ${badgeColor}">${esc(ch.grade || 'B')}</span>
            </div>
            <p class="text-xs text-slate-400 truncate mt-0.5">${esc(handle)} · ${esc(ch.niche || 'Creator')} (${esc(ch.country || 'GLOBAL')})</p>
            <a href="${auditUrl}" class="inline-block mt-2 text-xs font-semibold text-indigo-400 hover:text-indigo-300">Open Full Channel Audit →</a>
          </div>
        </div>
      </div>
    `;
  }

  function renderRow(label, valA, valB, displayA, displayB, higherIsBetter = true) {
    let leader = 'Tie';
    let clsA = 'text-slate-200';
    let clsB = 'text-slate-200';
    if (valA !== valB) {
      const aWins = higherIsBetter ? (valA > valB) : (valA < valB);
      if (aWins) {
        leader = 'Channel A';
        clsA = 'text-emerald-400 font-bold';
      } else {
        leader = 'Channel B';
        clsB = 'text-emerald-400 font-bold';
      }
    }
    return `
      <tr class="hover:bg-slate-800/30 transition">
        <td class="py-3.5 px-5 font-semibold text-slate-300">${esc(label)}</td>
        <td class="py-3.5 px-5 ${clsA}">${esc(displayA)}</td>
        <td class="py-3.5 px-5 ${clsB}">${esc(displayB)}</td>
        <td class="py-3.5 px-5 text-right text-xs font-bold text-indigo-300">${esc(leader)}</td>
      </tr>
    `;
  }

  async function runCompare(rawA, rawB, pushState = true) {
    const qA = cleanSlug(rawA);
    const qB = cleanSlug(rawB);
    if (!qA || qA === '@' || !qB || qB === '@') return;

    inputA.value = qA;
    inputB.value = qB;

    if (pushState && window.history && window.history.pushState) {
      const cleanUrl = '/compare/' + encodeURIComponent(qA).replace(/%40/g, '@') + '-vs-' + encodeURIComponent(qB).replace(/%40/g, '@');
      window.history.pushState({}, '', cleanUrl);
    }

    resultsEl.classList.add('hidden');
    statusEl.classList.remove('hidden');
    statusEl.textContent = `Auditing ${qA} vs ${qB} in real time...`;

    try {
      const [resA, resB] = await Promise.all([
        fetch('/api.php?q=' + encodeURIComponent(qA)).then(r => r.json()),
        fetch('/api.php?q=' + encodeURIComponent(qB)).then(r => r.json())
      ]);

      if (!resA.ok || !resB.ok) {
        statusEl.textContent = (!resA.ok ? resA.error : resB.error) || 'Could not load one of the channels.';
        return;
      }

      const a = resA.channel;
      const b = resB.channel;

      thA.textContent = a.title;
      thB.textContent = b.title;

      cardsEl.innerHTML =
        renderProfileCard(a, 'bg-indigo-500/20 text-indigo-300 border border-indigo-500/40') +
        renderProfileCard(b, 'bg-purple-500/20 text-purple-300 border border-purple-500/40');

      const rows = [
        renderRow('Subscribers', a.subscribers, b.subscribers, fmtNum(a.subscribers), fmtNum(b.subscribers)),
        renderRow('Total Channel Views', a.totalViews, b.totalViews, fmtNum(a.totalViews), fmtNum(b.totalViews)),
        renderRow('Estimated Monthly Views', a.monthlyViews, b.monthlyViews, fmtNum(a.monthlyViews), fmtNum(b.monthlyViews)),
        renderRow('Average Views / Video', a.avgViews, b.avgViews, fmtNum(a.avgViews), fmtNum(b.avgViews)),
        renderRow('Total Videos Uploaded', a.videoCount, b.videoCount, Number(a.videoCount || 0).toLocaleString(), Number(b.videoCount || 0).toLocaleString()),
        renderRow('Engagement Rate', Number(a.engagementRate || 0), Number(b.engagementRate || 0), (a.engagementRate || 0) + '%', (b.engagementRate || 0) + '%'),
        renderRow('Video SEO Score', Number(a.seoScore || 0), Number(b.seoScore || 0), (a.seoScore || 0) + '/100', (b.seoScore || 0) + '/100'),
        renderRow('Shorts View Share', Number(a.shortsSharePct || 0), Number(b.shortsSharePct || 0), (a.shortsSharePct || 0) + '% Shorts', (b.shortsSharePct || 0) + '% Shorts'),
        renderRow('Estimated Blended RPM', Number(a.rpm || 0), Number(b.rpm || 0), '$' + Number(a.rpm || 0).toFixed(2), '$' + Number(b.rpm || 0).toFixed(2)),
        renderRow('Est. Monthly Ad Revenue', Number(a.monthlyRevenue || 0), Number(b.monthlyRevenue || 0), '$' + Number(a.monthlyRevenue || 0).toLocaleString(), '$' + Number(b.monthlyRevenue || 0).toLocaleString())
      ];

      tbodyEl.innerHTML = rows.join('');
      statusEl.classList.add('hidden');
      resultsEl.classList.remove('hidden');
    } catch (err) {
      statusEl.textContent = 'Network error while comparing channels. Please try again.';
    }
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    runCompare(inputA.value, inputB.value, true);
  });

  document.querySelectorAll('.quick-pair').forEach(btn => {
    btn.addEventListener('click', function () {
      runCompare(this.dataset.pairA, this.dataset.pairB, true);
    });
  });

  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      navigator.clipboard.writeText(window.location.href).then(() => {
        copyBtn.textContent = 'Copied!';
        setTimeout(() => { copyBtn.textContent = 'Copy Share Link'; }, 2000);
      });
    });
  }

  if (inputA.value.trim() && inputB.value.trim()) {
    runCompare(inputA.value, inputB.value, false);
  }
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
