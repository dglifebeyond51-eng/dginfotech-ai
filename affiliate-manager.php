<?php
// affiliate-manager.php — Fully Dynamic AI Affiliate Manager (Clean, Error-Free JS)
require_once __DIR__ . '/db.php';

$user = currentUser();
if (!$user) {
    header('Location: /login?next=' . urlencode('/affiliate-manager.php'));
    exit;
}

$pageTitle = 'DG Affiliate Manager — AI Auto-Discover & Match | dginfotech.ai';
$pageDescription = 'Enter your YouTube @handle and let AI auto-discover high-rated affiliate products, generate multilingual copy, and match videos safely.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-6">
  <!-- Header Card -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl flex flex-wrap items-center justify-between gap-4">
    <div>
      <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-bold uppercase tracking-wider mb-2">
        Creator Monetization Suite
      </span>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-white">DG Affiliate Manager</h1>
      <p class="text-xs sm:text-sm text-slate-400 mt-1 max-w-2xl">
        Enter your YouTube channel handle — our AI scans your real videos, recommends high-rated products in your audience's language, and lets you paste your affiliate link in one click.
      </p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="/dashboard" class="dg-nav-pill px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200">&larr; Dashboard</a>
      <a href="/pricing" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Upgrade Plan &rarr;</a>
    </div>
  </div>

  <!-- 3-Step Visual Stepper -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <button type="button" data-aff-tab="discover" class="text-left p-4 rounded-2xl dg-crisp-card bg-indigo-500/10 border-2 border-indigo-500 text-indigo-600 dark:text-indigo-300 cursor-pointer transition">
      <div class="text-[10px] font-bold uppercase tracking-wider opacity-80">Step 1</div>
      <div class="text-sm font-extrabold mt-0.5">AI Auto-Discover Products</div>
      <div class="text-[11px] opacity-85 mt-0.5">Scan channel &amp; pick high-rated items.</div>
    </button>
    <button type="button" data-aff-tab="preview" class="dg-crisp-card text-left p-4 rounded-2xl bg-slate-900/60 border border-slate-700/60 text-slate-300 cursor-pointer transition">
      <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Step 2</div>
      <div class="text-sm font-extrabold mt-0.5">Match With Videos</div>
      <div class="text-[11px] text-slate-400 mt-0.5">Safe dry-run preview.</div>
    </button>
    <button type="button" data-aff-tab="backups" class="dg-crisp-card text-left p-4 rounded-2xl bg-slate-900/60 border border-slate-700/60 text-slate-300 cursor-pointer transition">
      <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Step 3</div>
      <div class="text-sm font-extrabold mt-0.5">Saved Products &amp; Backups</div>
      <div class="text-[11px] text-slate-400 mt-0.5">Manage catalog &amp; job history.</div>
    </button>
  </div>

  <!-- Step 1: Dynamic AI Discovery -->
  <div id="aff-panel-discover" class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-5">
    <div>
      <h2 class="text-lg font-bold text-white">Auto-Discover High-Rated Affiliate Products</h2>
    </div>

    <div style="padding:0.75rem 1rem;border-radius:0.85rem;background:var(--dg-surface-2);border:1px solid var(--dg-border);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.75rem;margin-bottom:0.5rem;">
      <div style="font-size:0.78rem;color:var(--dg-text-muted);line-height:1.4;">
        <strong style="color:var(--dg-text);">Auto-build links:</strong> Enter your Amazon Associates Tag (e.g. <code>yourtag-21</code>) once to auto-fill commission links on every product.
        <a href="https://affiliate-program.amazon.in/" target="_blank" rel="noopener" style="color:#6366f1;font-weight:600;text-decoration:underline;margin-left:0.25rem;">Get free tag &rarr;</a>
      </div>
      <input type="text" id="aff-amazon-tag" placeholder="e.g. yourtag-21 (optional)" style="padding:0.45rem 0.75rem;border-radius:0.65rem;border:1px solid var(--dg-border);background:var(--dg-surface);color:var(--dg-text);font-size:0.78rem;min-width:11rem;">
    </div>

    <form id="aff-discover-form" onsubmit="return false;" class="flex flex-wrap gap-2.5">
      <input type="text" id="aff-discover-handle" placeholder="Enter your YouTube @handle (e.g. @dgbhaktideep)" class="flex-1 min-w-[220px] rounded-xl bg-slate-950 border border-slate-700 px-4 py-3 text-sm text-white" required>
      <button type="button" id="aff-discover-btn" class="px-6 py-3 rounded-xl bg-indigo-600 text-white text-sm font-bold cursor-pointer whitespace-nowrap">
        &#10024; Auto-Detect Best Products
      </button>
    </form>

    <div id="aff-discover-status" class="text-xs text-slate-400"></div>
    <div id="aff-suggestions-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
  </div>

  <!-- Step 2: Match With Videos -->
  <div id="aff-panel-preview" class="hidden rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-5">
    <div>
      <h2 class="text-lg font-bold text-white">Match Saved Products to Your Videos</h2>
      <p class="text-xs text-slate-400 mt-1">Preview which videos match each saved product before updating anything.</p>
    </div>
    <form id="aff-scan-form" class="flex flex-wrap gap-2.5">
      <input type="text" id="aff-handle-input" placeholder="Enter YouTube @handle (e.g. @dgbhaktideep)" class="flex-1 min-w-[220px] rounded-xl bg-slate-950 border border-slate-700 px-4 py-2.5 text-sm text-white" required>
      <button type="submit" id="aff-scan-btn" class="dg-glow-btn px-5 py-2.5 rounded-xl text-sm font-bold cursor-pointer whitespace-nowrap">Find Matching Videos &rarr;</button>
    </form>
    <div id="aff-scan-results" class="space-y-3"></div>
  </div>

  <!-- Step 3: Saved Catalog & Backups -->
  <div id="aff-panel-backups" class="hidden rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-6">
    <div>
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h2 class="text-lg font-bold text-white">Your Saved Affiliate Products</h2>
        <select id="aff-cat-filter" class="rounded-lg bg-slate-950 border border-slate-700 px-3 py-1.5 text-xs text-white">
          <option value="">All Categories</option>
        </select>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm border-collapse">
          <thead>
            <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
              <th class="py-2.5 pr-3">Category</th>
              <th class="py-2.5 px-3">Product &amp; Link</th>
              <th class="py-2.5 px-3">Keywords</th>
              <th class="py-2.5 pl-3 text-right">Remove</th>
            </tr>
          </thead>
          <tbody id="aff-products-tbody" class="divide-y divide-slate-800/70">
            <tr><td colspan="4" class="py-6 text-center text-slate-400">No products saved yet.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="pt-4 border-t border-slate-800">
      <h2 class="text-lg font-bold text-white mb-3">Video Match &amp; Backup History</h2>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs sm:text-sm border-collapse">
          <thead>
            <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
              <th class="py-2.5 pr-3">Video</th>
              <th class="py-2.5 px-3">Matched Product</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 pl-3">Updated</th>
            </tr>
          </thead>
          <tbody id="aff-backups-tbody" class="divide-y divide-slate-800/70">
            <tr><td colspan="4" class="py-6 text-center text-slate-400">No jobs yet.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var allProducts = [];
  var tabs = document.querySelectorAll('[data-aff-tab]');
  var panels = {
    discover: document.getElementById('aff-panel-discover'),
    preview: document.getElementById('aff-panel-preview'),
    backups: document.getElementById('aff-panel-backups')
  };

  // Restore saved Amazon Associates tag on load
  var tagEl = document.getElementById('aff-amazon-tag');
  if (tagEl) {
    try {
      var storedTag = localStorage.getItem('dg_amz_tag') || '';
      if (storedTag) tagEl.value = storedTag;
    } catch (e) {}
  }

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-aff-tab');
      tabs.forEach(function (b) {
        var active = b.getAttribute('data-aff-tab') === target;
        b.className = active
          ? 'text-left p-4 rounded-2xl dg-crisp-card bg-indigo-500/10 border-2 border-indigo-500 text-indigo-600 dark:text-indigo-300 cursor-pointer transition'
          : 'dg-crisp-card text-left p-4 rounded-2xl bg-slate-900/60 border border-slate-700/60 text-slate-300 cursor-pointer transition';
      });
      Object.keys(panels).forEach(function (k) {
        panels[k].classList.toggle('hidden', k !== target);
      });
      if (target === 'backups') { loadProducts(); loadBackups(); }
    });
  });

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  // Step 1: AI Auto-Discover
  function runAutoDiscover() {
    var handleInput = document.getElementById('aff-discover-handle');
    var handle = (handleInput ? handleInput.value : '').trim();
    var btn = document.getElementById('aff-discover-btn');
    var status = document.getElementById('aff-discover-status');
    var grid = document.getElementById('aff-suggestions-grid');

    if (!handle) {
      status.textContent = 'Please enter a YouTube @handle first.';
      if (handleInput) handleInput.focus();
      return;
    }

    var scanHandleInput = document.getElementById('aff-handle-input');
    if (scanHandleInput) scanHandleInput.value = handle;

    btn.disabled = true;
    var progStep = 0;
    var progMsgs = [
      'Step 1/3: Reading ' + esc(handle) + ' videos & channel niche...',
      'Step 2/3: Analyzing audience & top-converting product categories...',
      'Step 3/3: Generating high-rated products & ready-to-use links...'
    ];
    var progPcts = [30, 65, 90];

    function renderProgress() {
      status.innerHTML =
        '<div style="display:flex;flex-direction:column;gap:0.45rem;max-width:34rem;">' +
          '<div style="font-size:0.8rem;font-weight:600;color:var(--dg-text);">' + progMsgs[progStep] + '</div>' +
          '<div style="width:100%;height:0.45rem;border-radius:999rem;background:var(--dg-border-soft);overflow:hidden;">' +
            '<div style="height:100%;width:' + progPcts[progStep] + '%;border-radius:999rem;background:linear-gradient(90deg,#4f46e5,#10b981);transition:width 0.6s ease;"></div>' +
          '</div>' +
        '</div>';
    }
    renderProgress();

    var progTimer = setInterval(function () {
      if (progStep < progMsgs.length - 1) { progStep++; renderProgress(); }
    }, 2400);
    grid.innerHTML = '';

    var affCtrl = (typeof AbortController !== 'undefined') ? new AbortController() : null;
    var affTimer = affCtrl ? setTimeout(function () { affCtrl.abort(); }, 25000) : null;

    fetch('/affiliate-api.php?action=auto_discover', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      signal: affCtrl ? affCtrl.signal : undefined,
      body: JSON.stringify({ handle: handle })
    })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      if (affTimer) clearTimeout(affTimer);
      clearInterval(progTimer);
      btn.disabled = false;
      if (!d.ok) {
        status.textContent = d.error || 'Could not auto-discover products.';
        return;
      }
      status.innerHTML = '&#10003; Found <strong>' + d.suggestions.length + ' high-rated product ideas</strong> for <strong>' + esc(d.channel) + '</strong> (' + esc(d.niche) + ', ' + d.videosScanned + ' videos analyzed). Review or edit the affiliate link and click Save:';

      var savedTag = (tagEl ? tagEl.value : '').trim();
      if (!savedTag) {
        try { savedTag = (localStorage.getItem('dg_amz_tag') || '').trim(); } catch (e) {}
      }
      if (savedTag) {
        try { localStorage.setItem('dg_amz_tag', savedTag); } catch (e) {}
      }

      grid.innerHTML = d.suggestions.map(function (s, i) {
        var qTerm = encodeURIComponent(s.search_hint || s.product_name || '').replace(/%20/g, '+');
        var autoLink = 'https://www.amazon.in/s?k=' + qTerm + (savedTag ? ('&tag=' + encodeURIComponent(savedTag)) : '');
        return (
          '<div class="dg-crisp-card" style="display:flex;flex-direction:column;height:100%;padding:18px;border-radius:16px;background:var(--dg-surface);border:1px solid var(--dg-border);gap:10px;box-shadow:0 4px 14px -6px rgba(15,23,42,0.08);">' +
            '<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">' +
              '<span style="padding:3px 9px;border-radius:999px;background:rgba(79,70,229,0.10);color:#4f46e5;font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:0.04em;">' + esc(s.category) + '</span>' +
              '<span style="font-size:11px;font-weight:700;color:#d97706;white-space:nowrap;">&#9733; ' + esc(s.avg_rating || '4.5/5') + '</span>' +
            '</div>' +
            '<div style="font-size:15px;font-weight:800;color:var(--dg-text);line-height:1.3;">' + esc(s.product_name) + '</div>' +
            '<div style="font-size:12px;color:var(--dg-text-muted);line-height:1.45;">' + esc(s.promo_text_en) + '</div>' +
            '<div style="margin-top:auto;padding-top:10px;display:flex;flex-direction:column;gap:8px;">' +
              '<input type="url" id="aff-url-' + i + '" value="' + esc(autoLink) + '" placeholder="Paste affiliate link (https://...)" style="width:100%;box-sizing:border-box;padding:9px 12px;border-radius:10px;border:1px solid var(--dg-border);background:var(--dg-surface-2);color:var(--dg-text);font-size:12px;outline:none;">' +
              '<button type="button" data-save-idx="' + i + '" style="width:100%;padding:9px 12px;border-radius:10px;background:#4f46e5;color:#ffffff;font-size:12px;font-weight:700;border:none;cursor:pointer;">+ Save to My Catalog</button>' +
            '</div>' +
          '</div>'
        );
      }).join('');

      grid.querySelectorAll('[data-save-idx]').forEach(function (saveBtn) {
        saveBtn.addEventListener('click', function () {
          var idx = Number(saveBtn.getAttribute('data-save-idx'));
          var item = d.suggestions[idx];
          var urlVal = (document.getElementById('aff-url-' + idx).value || '').trim();
          if (!urlVal) {
            alert('Please paste your affiliate link first.');
            return;
          }
          fetch('/affiliate-api.php?action=add_product', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              category: item.category,
              keywords: item.keywords,
              product_name: item.product_name,
              affiliate_url: urlVal,
              promo_text_en: item.promo_text_en || '',
              promo_text_hi: item.promo_text_hi || '',
              promo_text_mr: item.promo_text_mr || ''
            })
          })
          .then(function (r) { return r.json(); })
          .then(function (res) {
            if (res.ok) {
              saveBtn.textContent = '✓ Saved!';
              saveBtn.disabled = true;
              loadProducts();
            } else {
              alert(res.error || 'Could not save product.');
            }
          });
        });
      });
    })
    .catch(function () {
      if (affTimer) clearTimeout(affTimer);
      clearInterval(progTimer);
      btn.disabled = false;
      status.textContent = 'Request timed out. Please try again.';
    });
  }

  var discoverBtn = document.getElementById('aff-discover-btn');
  var discoverForm = document.getElementById('aff-discover-form');
  if (discoverBtn) discoverBtn.addEventListener('click', runAutoDiscover);
  if (discoverForm) discoverForm.addEventListener('submit', function (e) { e.preventDefault(); runAutoDiscover(); });

  // Step 2: Preview Matches
  var scanForm = document.getElementById('aff-scan-form');
  if (scanForm) {
    scanForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var handle = document.getElementById('aff-handle-input').value.trim();
      var out = document.getElementById('aff-scan-results');
      out.innerHTML = '<div class="text-xs text-slate-400">Matching videos for ' + esc(handle) + '...</div>';
      fetch('/affiliate-api.php?action=preview_matches', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ handle: handle })
      })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) {
          out.innerHTML = '<div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-400">' + esc(d.error || 'Could not match videos.') + '</div>';
          return;
        }
        if (!d.matches.length) {
          out.innerHTML = '<div class="p-4 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-400">Scanned ' + d.totalScanned + ' videos — no matching product found yet. Save more products in Step 1.</div>';
          return;
        }
        out.innerHTML =
          '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.5rem;padding:0.75rem 1rem;border-radius:0.85rem;background:rgba(16,185,129,0.10);border:1px solid rgba(16,185,129,0.28);margin-bottom:0.75rem;">' +
            '<div style="font-size:0.8rem;color:var(--dg-text);">' +
              '<strong style="color:#059669;">&#10003; Matched ' + d.matches.length + ' of ' + d.totalScanned + ' videos on ' + esc(d.channel) + '.</strong> ' +
              '<span style="color:var(--dg-text-muted);">Next step: click <strong>Copy Block</strong>, then open <strong>YouTube Studio</strong> and paste it at the bottom of your video description.</span>' +
            '</div>' +
          '</div>' +
          d.matches.map(function (m, idx) {
            var studioUrl = m.video_id ? ('https://studio.youtube.com/video/' + encodeURIComponent(m.video_id) + '/edit') : '#';
            return '<div class="dg-crisp-card" style="padding:1rem;border-radius:1rem;background:var(--dg-surface);border:1px solid var(--dg-border);display:flex;flex-direction:column;gap:0.65rem;">' +
              '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:0.5rem;">' +
                '<span style="font-weight:700;font-size:0.88rem;color:var(--dg-text);">' + esc(m.video_title) + '</span>' +
                '<span style="padding:0.2em 0.65em;border-radius:999rem;background:rgba(79,70,229,0.12);color:#4f46e5;font-size:0.72rem;font-weight:700;">' + esc(m.product_name) + '</span>' +
              '</div>' +
              '<pre id="aff-block-' + idx + '" style="white-space:pre-wrap;font-size:0.75rem;line-height:1.5;margin:0;padding:0.75rem;border-radius:0.75rem;background:var(--dg-surface-2);border:1px solid var(--dg-border-soft);color:var(--dg-text-muted);">' + esc(m.append_block.trim()) + '</pre>' +
              '<div style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;">' +
                '<button type="button" data-copy-block="' + idx + '" style="padding:0.5em 0.95em;border-radius:0.65rem;background:#4f46e5;color:#fff;font-size:0.75rem;font-weight:700;border:none;cursor:pointer;">Copy Block</button>' +
                (m.video_id ? '<a href="' + studioUrl + '" target="_blank" rel="noopener" style="padding:0.5em 0.95em;border-radius:0.65rem;background:var(--dg-surface-2);border:1px solid var(--dg-border);color:var(--dg-text);font-size:0.75rem;font-weight:700;text-decoration:none;">Edit in YouTube Studio &rarr;</a>' : '') +
              '</div>' +
            '</div>';
          }).join('');

        out.querySelectorAll('[data-copy-block]').forEach(function (copyBtn) {
          copyBtn.addEventListener('click', function () {
            var pre = document.getElementById('aff-block-' + copyBtn.getAttribute('data-copy-block'));
            if (!pre) return;
            if (navigator.clipboard) {
              navigator.clipboard.writeText(pre.textContent || '').catch(function () {});
            }
            copyBtn.textContent = '✓ Copied!';
            setTimeout(function () { copyBtn.textContent = 'Copy Block'; }, 1500);
          });
        });
      })
      .catch(function () {
        out.innerHTML = '<div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-400">Request timed out or failed. Please try again.</div>';
      });
    });
  }

  // Step 3: Saved Products & Inline Delete Confirmation
  function renderProducts(filterCat) {
    var tbody = document.getElementById('aff-products-tbody');
    var list = filterCat ? allProducts.filter(function (p) { return p.category === filterCat; }) : allProducts;
    if (!list.length) {
      tbody.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-slate-400">No saved products yet. Use Step 1 to auto-discover &amp; save.</td></tr>';
      return;
    }
    tbody.innerHTML = list.map(function (p) {
      return '<tr>' +
        '<td class="py-3 pr-3 font-semibold text-indigo-400">' + esc(p.category) + '</td>' +
        '<td class="py-3 px-3"><div class="font-bold text-white">' + esc(p.product_name) + '</div><div class="text-[11px] text-slate-400 truncate max-w-[260px]">' + esc(p.affiliate_url) + '</div></td>' +
        '<td class="py-3 px-3 text-slate-300 text-xs">' + esc(p.keywords) + '</td>' +
        '<td class="py-3 pl-3 text-right">' +
          '<button type="button" data-del-id="' + esc(p.id) + '" class="aff-del-btn" title="Delete product" style="display:inline-flex;align-items:center;gap:0.35rem;padding:0.4em 0.7em;border-radius:0.55rem;border:1px solid rgba(244,63,94,0.3);background:rgba(244,63,94,0.08);color:#e11d48;font-size:0.75rem;font-weight:700;cursor:pointer;white-space:nowrap;">' +
            '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
              '<polyline points="3 6 5 6 21 6"></polyline>' +
              '<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>' +
              '<path d="M10 11v6"></path><path d="M14 11v6"></path>' +
              '<path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"></path>' +
            '</svg>' +
            '<span>Delete</span>' +
          '</button>' +
        '</td>' +
      '</tr>';
    }).join('');
  }

  // Event delegation for inline Delete -> Yes / No
  var prodTbody = document.getElementById('aff-products-tbody');
  if (prodTbody) {
    prodTbody.addEventListener('click', function (e) {
      var delBtn = e.target.closest('.aff-del-btn');
      if (delBtn) {
        var id = delBtn.getAttribute('data-del-id');
        var cell = delBtn.parentElement;
        cell.dataset.origHtml = cell.innerHTML;
        cell.innerHTML =
          '<div style="display:inline-flex;align-items:center;gap:0.35rem;white-space:nowrap;">' +
            '<button type="button" data-confirm-del="' + esc(id) + '" style="padding:0.35em 0.65em;border-radius:0.5rem;background:#e11d48;color:#fff;font-size:0.72rem;font-weight:700;border:none;cursor:pointer;">Yes</button>' +
            '<button type="button" data-cancel-del="1" style="padding:0.35em 0.65em;border-radius:0.5rem;background:var(--dg-surface-2);color:var(--dg-text);border:1px solid var(--dg-border);font-size:0.72rem;font-weight:700;cursor:pointer;">No</button>' +
          '</div>';
        return;
      }

      var cancelBtn = e.target.closest('[data-cancel-del]');
      if (cancelBtn) {
        var cell = cancelBtn.parentElement.parentElement;
        if (cell && cell.dataset.origHtml) cell.innerHTML = cell.dataset.origHtml;
        return;
      }

      var confirmBtn = e.target.closest('[data-confirm-del]');
      if (confirmBtn) {
        var delId = confirmBtn.getAttribute('data-confirm-del');
        confirmBtn.disabled = true;
        confirmBtn.textContent = '...';
        fetch('/affiliate-api.php?action=delete_product', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ id: delId })
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d && d.ok) {
            loadProducts();
          } else {
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Yes';
            alert((d && d.error) ? d.error : 'Could not delete product.');
          }
        })
        .catch(function () {
          confirmBtn.disabled = false;
          confirmBtn.textContent = 'Yes';
        });
      }
    });
  }

  function loadProducts() {
    fetch('/affiliate-api.php?action=list_products', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        allProducts = (d.ok && d.products) ? d.products : [];
        var sel = document.getElementById('aff-cat-filter');
        var cats = (d.ok && d.categories) ? d.categories : [];
        sel.innerHTML = '<option value="">All Categories (' + allProducts.length + ')</option>' +
          cats.map(function (c) { return '<option value="' + esc(c) + '">' + esc(c) + '</option>'; }).join('');
        renderProducts(sel.value);
      });
  }

  document.getElementById('aff-cat-filter').addEventListener('change', function (e) {
    renderProducts(e.target.value);
  });

  function loadBackups() {
    fetch('/affiliate-api.php?action=list_backups', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var tbody = document.getElementById('aff-backups-tbody');
        if (!d.ok || !d.jobs.length) {
          tbody.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-slate-400">No backup/preview jobs yet.</td></tr>';
          return;
        }
        tbody.innerHTML = d.jobs.map(function (j) {
          return '<tr>' +
            '<td class="py-3 pr-3 font-semibold text-white">' + esc(j.video_title) + '</td>' +
            '<td class="py-3 px-3 text-indigo-300">' + esc(j.matched_product_name) + '</td>' +
            '<td class="py-3 px-3"><span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-400 text-[11px] font-bold">' + esc(j.status) + '</span></td>' +
            '<td class="py-3 pl-3 text-xs text-slate-400">' + esc(j.updated_at) + '</td>' +
          '</tr>';
        }).join('');
      });
  }

  loadProducts();
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
