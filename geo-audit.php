<?php
// geo-audit.php — AI Search Visibility (GEO / LLM Citation) Audit & Ready-to-Paste Fix Engine
$pageTitle = 'AI Search Visibility (GEO) Audit & Fix Engine | dginfotech.ai';
$pageDescription = 'Audit any website for ChatGPT, Gemini, Perplexity & Google AI Overview readiness. Get an instant GEO score, copy-paste JSON-LD schema, AI rewrites, and a client pitch email.';
require_once __DIR__ . '/header.php';
$initialUrl = trim((string)($_GET['url'] ?? ''));
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-8">
  <?php if (isset($_GET['payment']) && $_GET['payment'] === 'success'): ?>
    <div id="geo-payment-banner" class="flex items-center justify-between gap-4 rounded-2xl border border-emerald-500/40 bg-emerald-500/10 px-5 py-4 text-emerald-700 dark:text-emerald-300 shadow-sm">
      <div class="flex items-center gap-3">
        <span class="text-xl">&#10003;</span>
        <div>
          <p class="font-bold text-sm sm:text-base">Payment successful! Your credits are on the way.</p>
          <p class="text-xs opacity-85">It usually takes a few seconds for Dodo Payments to sync your plan. Refresh if your balance hasn't updated yet.</p>
        </div>
      </div>
      <button type="button" onclick="document.getElementById('geo-payment-banner').remove()" class="text-xs font-bold opacity-70 hover:opacity-100 cursor-pointer">
        Dismiss
      </button>
    </div>
  <?php endif; ?>

  <!-- Hero -->
  <div class="dg-hero-card dg-fade-up">
    <div class="space-y-3 max-w-3xl">
      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs font-semibold">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        1 Credit per Full AI Audit &amp; Fix Pack
      </span>
      <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white">
        AI Search (GEO) Audit &amp; <span class="dg-grad-text">Fix Engine</span>
      </h1>
      <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
        Check whether <strong class="text-white">ChatGPT, Gemini, Perplexity &amp; Google AI Overviews</strong> can understand and cite any website — and instantly generate copy-paste <strong class="text-white">JSON-LD schema</strong>, page rewrites, and a ready-to-send client pitch.
      </p>
    </div>

    <form id="geo-audit-form" class="flex flex-col sm:flex-row gap-3">
      <input
        type="text"
        id="geo-url-input"
        value="<?= htmlspecialchars($initialUrl, ENT_QUOTES, 'UTF-8') ?>"
        placeholder="https://example.com"
        required
        class="flex-1 rounded-2xl bg-slate-950 border border-slate-700/80 px-5 py-4 text-sm sm:text-base text-white placeholder-slate-500 outline-none focus:border-indigo-500 transition"
      >
      <button
        type="submit"
        id="geo-submit-btn"
        class="dg-glow-btn px-7 py-4 rounded-2xl text-white font-bold text-sm sm:text-base whitespace-nowrap cursor-pointer"
      >
        Run AI GEO Audit (1 Credit) &rarr;
      </button>
    </form>

    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400">
      <span>Try:</span>
      <button type="button" data-geo-try="https://dginfotech.ai" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium cursor-pointer transition">dginfotech.ai</button>
      <button type="button" data-geo-try="https://stripe.com" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium cursor-pointer transition">stripe.com</button>
      <button type="button" data-geo-try="https://linear.app" class="px-3 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 font-medium cursor-pointer transition">linear.app</button>
    </div>

    <div id="geo-error-box" class="hidden rounded-2xl bg-rose-500/15 border border-rose-500/40 px-4 py-3 text-xs sm:text-sm text-rose-300"></div>
  </div>

  <!-- Results -->
  <div id="geo-results" class="hidden space-y-6"></div>
</section>

<script>
(function () {
  var form = document.getElementById('geo-audit-form');
  var input = document.getElementById('geo-url-input');
  var btn = document.getElementById('geo-submit-btn');
  var errBox = document.getElementById('geo-error-box');
  var resultsEl = document.getElementById('geo-results');

  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function copyText(text, triggerBtn) {
    if (navigator.clipboard) navigator.clipboard.writeText(text).catch(function () {});
    if (triggerBtn) {
      var old = triggerBtn.textContent;
      triggerBtn.textContent = 'Copied!';
      setTimeout(function () { triggerBtn.textContent = old; }, 1200);
    }
  }

  function renderAudit(res) {
    var a = res.audit || {};
    var score = Number(a.geo_score || 0);
    var scoreColor = score >= 80 ? '#10b981' : (score >= 55 ? '#f59e0b' : '#f43f5e');

    var gapsHtml = (Array.isArray(a.top_gaps) ? a.top_gaps : []).map(function (g) {
      var sev = String(g.severity || 'medium').toLowerCase();
      var badgeStyle = sev === 'high'
        ? 'background:rgba(244,63,94,0.14);color:#e11d48;border:1px solid rgba(244,63,94,0.32);'
        : (sev === 'medium'
          ? 'background:rgba(245,158,11,0.14);color:#b45309;border:1px solid rgba(245,158,11,0.32);'
          : 'background:rgba(99,102,241,0.12);color:#4f46e5;border:1px solid rgba(99,102,241,0.28);');
      return (
        '<div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:14px;border:1px solid rgba(148,163,184,0.22);">' +
          '<div style="min-width:0;flex:1;">' +
            '<div class="text-sm font-bold text-white">' + esc(g.issue) + '</div>' +
            '<div class="text-xs text-slate-400 mt-0.5">' + esc(g.impact) + '</div>' +
          '</div>' +
          '<span style="padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;text-transform:uppercase;white-space:nowrap;' + badgeStyle + '">' + esc(sev) + '</span>' +
        '</div>'
      );
    }).join('');

    var rewritesHtml = (Array.isArray(a.page_rewrites) ? a.page_rewrites : []).map(function (rw) {
      return (
        '<div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4 space-y-2">' +
          '<div class="flex items-center justify-between gap-2">' +
            '<span class="text-xs font-bold uppercase tracking-wider text-indigo-400">' + esc(rw.section) + '</span>' +
            '<button type="button" data-copy-val="' + esc(rw.after) + '" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-700 text-[11px] font-bold text-slate-200 cursor-pointer">Copy Rewrite</button>' +
          '</div>' +
          '<p class="text-xs text-slate-500"><strong>Before:</strong> ' + esc(rw.before) + '</p>' +
          '<p class="text-xs sm:text-sm text-white font-medium"><strong>After:</strong> ' + esc(rw.after) + '</p>' +
        '</div>'
      );
    }).join('');

    resultsEl.innerHTML =
      '<div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
        '<div class="flex flex-wrap items-center justify-between gap-4">' +
          '<div class="space-y-1">' +
            '<p class="text-xs font-mono text-indigo-400">' + esc(res.url) + '</p>' +
            '<h2 class="text-2xl font-extrabold text-white">GEO Readiness Score</h2>' +
            '<p class="text-sm text-slate-300 max-w-2xl">' + esc(a.summary) + '</p>' +
          '</div>' +
          '<div style="text-align:center;min-width:110px;padding:14px 20px;border-radius:18px;border:2px solid ' + scoreColor + ';background:rgba(15,23,42,0.5);">' +
            '<div style="font-size:32px;font-weight:900;color:' + scoreColor + ';line-height:1;">' + score + '</div>' +
            '<div class="text-xs font-bold text-slate-300 mt-1">Grade ' + esc(a.grade || 'B') + '</div>' +
          '</div>' +
        '</div>' +
        (res.credits_remaining != null ? '<p class="text-xs text-slate-400">1 credit used &bull; <strong>' + res.credits_remaining + '</strong> credits remaining &bull; Model: ' + esc(res.model) + '</p>' : '') +
      '</div>' +

      '<div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
        '<h3 class="text-lg font-extrabold text-white">Top AI Citation Gaps</h3>' +
        '<div style="display:flex;flex-direction:column;gap:10px;">' + (gapsHtml || '<p class="text-sm text-slate-400">No major gaps detected.</p>') + '</div>' +
      '</div>' +

      '<div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
        '<h3 class="text-lg font-extrabold text-white">3 Ready-to-Paste AI Page Rewrites</h3>' +
        '<div class="grid grid-cols-1 gap-3">' + rewritesHtml + '</div>' +
      '</div>' +

      '<div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-3">' +
        '<div class="flex flex-wrap items-center justify-between gap-2">' +
          '<h3 class="text-lg font-extrabold text-white">Copy-Paste JSON-LD Schema</h3>' +
          '<button type="button" id="geo-copy-schema" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">Copy Schema</button>' +
        '</div>' +
        '<pre id="geo-schema-code" class="rounded-2xl bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-300 overflow-x-auto whitespace-pre-wrap">' + esc(a.json_ld_schema || '') + '</pre>' +
      '</div>' +

      '<div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-3">' +
        '<div class="flex flex-wrap items-center justify-between gap-2">' +
          '<h3 class="text-lg font-extrabold text-white">Agency Client Pitch Email</h3>' +
          '<button type="button" id="geo-copy-pitch" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-bold cursor-pointer">Copy Pitch</button>' +
        '</div>' +
        '<p class="text-sm text-slate-300 leading-relaxed whitespace-pre-line">' + esc(a.client_pitch || '') + '</p>' +
      '</div>';

    resultsEl.classList.remove('hidden');
    resultsEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

    var copySchemaBtn = document.getElementById('geo-copy-schema');
    if (copySchemaBtn) copySchemaBtn.onclick = function () { copyText(a.json_ld_schema || '', copySchemaBtn); };

    var copyPitchBtn = document.getElementById('geo-copy-pitch');
    if (copyPitchBtn) copyPitchBtn.onclick = function () { copyText(a.client_pitch || '', copyPitchBtn); };

    resultsEl.querySelectorAll('[data-copy-val]').forEach(function (b) {
      b.onclick = function () { copyText(b.getAttribute('data-copy-val') || '', b); };
    });
  }

  async function runAudit(urlVal) {
    var clean = String(urlVal || '').trim();
    if (!clean) return;
    if (!/^https?:\/\//i.test(clean)) clean = 'https://' + clean;
    input.value = clean;
    errBox.classList.add('hidden');
    errBox.textContent = '';
    btn.disabled = true;
    var origText = btn.textContent;
    btn.textContent = 'Analyzing with AI...';

    try {
      var resp = await fetch('/geo-api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ url: clean })
      });
      var data = await resp.json();
      if (!data || !data.ok) {
        throw new Error((data && data.error) ? data.error : 'Audit failed.');
      }
      renderAudit(data);
    } catch (err) {
      errBox.textContent = err && err.message ? err.message : 'Network error during AI audit.';
      errBox.classList.remove('hidden');
    } finally {
      btn.disabled = false;
      btn.textContent = origText;
    }
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    runAudit(input.value);
  });

  document.querySelectorAll('[data-geo-try]').forEach(function (b) {
    b.addEventListener('click', function () { runAudit(b.getAttribute('data-geo-try')); });
  });

  // Auto-run if ?url= is passed in the link (e.g. from automated outreach emails)
  var params = new URLSearchParams(window.location.search);
  var autoUrl = (params.get('url') || '').trim();

  // Fire human-only click beacon after 1.5s in a real browser (ignores email security link scanners)
  var lidParam = params.get('lid');
  if (lidParam && /^\d+$/.test(lidParam)) {
    setTimeout(function () {
      var k = 'dg_hc_' + lidParam;
      if (sessionStorage.getItem(k)) return;
      sessionStorage.setItem(k, '1');
      fetch('/track.php?t=human_click&lid=' + encodeURIComponent(lidParam), {
        method: 'GET',
        keepalive: true
      }).catch(function () {});
    }, 1500);
  }

  if (autoUrl) {
    setTimeout(function () { runAudit(autoUrl); }, 250);
  }
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
