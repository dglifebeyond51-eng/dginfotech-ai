<?php
// affiliate-manager.php — Fully Dynamic AI Affiliate Manager (No Hardcoded Presets)
require_once __DIR__ . '/db.php';

$user = currentUser();
if (!$user) {
    header('Location: /login?next=' . urlencode('/affiliate-manager.php'));
    exit;
}

$pageTitle = 'DG Affiliate Manager — AI Auto-Discover & Match | dginfotech.ai';
$pageDescription = 'Enter your YouTube @handle and let AI auto-discover high-rated affiliate products, generate Hindi/Marathi/English copy, and match videos safely.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-6">
  <!-- Header Card -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl flex flex-wrap items-center justify-between gap-4">
    <div>
      <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-bold uppercase tracking-wider mb-2">
        100% Dynamic AI &bull; Zero Manual Typing
      </span>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-white">DG Affiliate Manager</h1>
      <p class="text-xs sm:text-sm text-slate-400 mt-1 max-w-2xl">
        Enter your YouTube channel handle — our AI scans your real videos, recommends high-rated products in English, Hindi &amp; Marathi, and lets you paste your affiliate link in one click.
      </p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="/dashboard" class="dg-nav-pill px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200">&larr; Dashboard</a>
      <a href="/pricing" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Upgrade Plan &rarr;</a>
    </div>
  </div>

  <!-- 3-Step Visual Stepper -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <button type="button" data-aff-tab="discover" class="text-left p-4 rounded-2xl bg-indigo-600 text-white shadow cursor-pointer transition">
      <div class="text-[10px] font-bold uppercase tracking-wider opacity-80">Step 1</div>
      <div class="text-sm font-extrabold mt-0.5">AI Auto-Discover Products</div>
      <div class="text-[11px] opacity-85 mt-0.5">Scan channel &amp; pick high-rated items.</div>
    </button>
    <button type="button" data-aff-tab="preview" class="dg-nav-pill text-left p-4 rounded-2xl bg-slate-800 border border-slate-700 text-slate-200 cursor-pointer transition">
      <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Step 2</div>
      <div class="text-sm font-extrabold mt-0.5">Match With Videos</div>
      <div class="text-[11px] text-slate-400 mt-0.5">Safe dry-run preview.</div>
    </button>
    <button type="button" data-aff-tab="backups" class="dg-nav-pill text-left p-4 rounded-2xl bg-slate-800 border border-slate-700 text-slate-200 cursor-pointer transition">
      <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Step 3</div>
      <div class="text-sm font-extrabold mt-0.5">Saved Products &amp; Backups</div>
      <div class="text-[11px] text-slate-400 mt-0.5">Manage catalog &amp; job history.</div>
    </button>
  </div>

  <!-- Step 1: Dynamic AI Discovery -->
  <div id="aff-panel-discover" class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-5">
    <div>
      <h2 class="text-lg font-bold text-white">Auto-Discover High-Rated Affiliate Products</h2>
      <p class="text-xs text-slate-400 mt-0.5">Nothing is hardcoded. We read your actual channel niche and recent video titles, then suggest top-converting products automatically.</p>
    </div>

    <form id="aff-discover-form" class="flex flex-wrap gap-2.5">
      <input type="text" id="aff-discover-handle" placeholder="Enter your YouTube @handle (e.g. @dgbhaktideep)" class="flex-1 min-w-[220px] rounded-xl bg-slate-950 border border-slate-700 px-4 py-3 text-sm text-white" required>
      <button type="submit" id="aff-discover-btn" class="px-6 py-3 rounded-xl bg-indigo-600 text-white text-sm font-bold cursor-pointer whitespace-nowrap">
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
      <p class="text-xs text-slate-400 mt-1">Preview which videos match each saved product and inspect the exact multilingual block before changing anything.</p>
    </div>
    <form id="aff-scan-form" class="flex flex-wrap gap-2.5">
      <input type="text" id="aff-handle-input" placeholder="Enter YouTube @handle (e.g. @dgbhaktideep)" class="flex-1 min-w-[220px] rounded-xl bg-slate-950 border border-slate-700 px-4 py-2.5 text-sm text-white" required>
      <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold cursor-pointer">Find Matching Videos &rarr;</button>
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

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-aff-tab');
      tabs.forEach(function (b) {
        var active = b.getAttribute('data-aff-tab') === target;
        b.className = active
          ? 'text-left p-4 rounded-2xl bg-indigo-600 text-white shadow cursor-pointer transition'
          : 'dg-nav-pill text-left p-4 rounded-2xl bg-slate-800 border border-slate-700 text-slate-200 cursor-pointer transition';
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
  document.getElementById('aff-discover-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var handle = document.getElementById('aff-discover-handle').value.trim();
    var btn = document.getElementById('aff-discover-btn');
    var status = document.getElementById('aff-discover-status');
    var grid = document.getElementById('aff-suggestions-grid');

    document.getElementById('aff-handle-input').value = handle;
    btn.disabled = true;
    status.textContent = 'Scanning ' + handle + ' videos & asking AI for high-rated affiliate products...';
    grid.innerHTML = '';

    fetch('/affiliate-api.php?action=auto_discover', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ handle: handle })
    })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      btn.disabled = false;
      if (!d.ok) {
        status.textContent = d.error || 'Could not auto-discover products.';
        return;
      }
      status.innerHTML = '&#10003; Found <strong>' + d.suggestions.length + ' high-rated product ideas</strong> for <strong>' + esc(d.channel) + '</strong> (' + esc(d.niche) + ', ' + d.videosScanned + ' videos analyzed). Just paste your affiliate link and click Save:';
      grid.innerHTML = d.suggestions.map(function (s, i) {
        var amzSearch = 'https://www.amazon.in/s?k=' + encodeURIComponent(s.search_hint || s.product_name);
        return (
          '<div class="p-4 rounded-2xl bg-slate-950/80 border border-slate-800 flex flex-col gap-2.5">' +
            '<div class="flex items-center justify-between gap-2">' +
              '<span class="px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-300 text-[10px] font-bold uppercase">' + esc(s.category) + '</span>' +
              '<span class="text-[11px] font-bold text-amber-400">&#9733; ' + esc(s.avg_rating || '4.5/5') + '</span>' +
            '</div>' +
            '<div class="text-sm font-bold text-white">' + esc(s.product_name) + '</div>' +
            '<div class="text-[11px] text-slate-400 leading-relaxed">' + esc(s.promo_text_en) + '</div>' +
            '<a href="' + amzSearch + '" target="_blank" rel="noopener" class="text-[11px] font-semibold text-indigo-400 hover:underline">Find on Amazon.in &rarr;</a>' +
            '<input type="url" id="aff-url-' + i + '" placeholder="Paste your affiliate link (https://...)" class="w-full rounded-xl bg-slate-900 border border-slate-700 px-3 py-2 text-xs text-white">' +
            '<button type="button" data-save-idx="' + i + '" class="w-full py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold cursor-pointer">+ Save to My Catalog</button>' +
          '</div>'
        );
      }).join('');

      grid.querySelectorAll('[data-save-idx]').forEach(function (saveBtn) {
        saveBtn.addEventListener('click', function () {
          var idx = Number(saveBtn.getAttribute('data-save-idx'));
          var item = d.suggestions[idx];
          var urlVal = (document.getElementById('aff-url-' + idx).value || '').trim();
          if (!urlVal) {
            alert('Please paste your affiliate link first (click "Find on Amazon.in" if you need one).');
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
      btn.disabled = false;
      status.textContent = 'Network error. Please try again.';
    });
  });

  // Step 2: Preview Matches
  document.getElementById('aff-scan-form').addEventListener('submit', function (e) {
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
        out.innerHTML = '<div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/30 text-xs text-rose-300">' + esc(d.error) + '</div>';
        return;
      }
      if (!d.matches.length) {
        out.innerHTML = '<div class="p-4 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-400">Scanned ' + d.totalScanned + ' videos — no matching product found yet. Save more products in Step 1.</div>';
        return;
      }
      out.innerHTML = '<div class="text-xs font-bold text-emerald-400">&#10003; Matched ' + d.matches.length + ' of ' + d.totalScanned + ' videos on ' + esc(d.channel) + ':</div>' +
        d.matches.map(function (m) {
          return '<div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-2">' +
            '<div class="flex flex-wrap justify-between gap-2"><span class="font-bold text-sm text-white">' + esc(m.video_title) + '</span><span class="px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-300 text-[11px] font-bold">' + esc(m.product_name) + '</span></div>' +
            '<pre style="white-space:pre-wrap;font-size:11px;margin:0;" class="text-slate-400">' + esc(m.append_block) + '</pre>' +
          '</div>';
        }).join('');
    });
  });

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
        '<td class="py-3 pl-3 text-right"><button type="button" onclick="delAffProd(' + p.id + ')" class="text-xs text-rose-400 font-semibold cursor-pointer">Delete</button></td>' +
      '</tr>';
    }).join('');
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

  window.delAffProd = function (id) {
    fetch('/affiliate-api.php?action=delete_product', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: id })
    }).then(loadProducts);
  };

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
