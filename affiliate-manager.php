<?php
// affiliate-manager.php — DG Affiliate Manager (Paid Creator Tool)
require_once __DIR__ . '/db.php';

$user = currentUser();
if (!$user) {
    header('Location: /login?next=' . urlencode('/affiliate-manager.php'));
    exit;
}

$pageTitle = 'DG Affiliate Manager — Auto-Match YouTube Links | dginfotech.ai';
$pageDescription = 'Automatically match relevant affiliate links to your YouTube videos with backups, Hindi/Marathi/English copy, and safe previews.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-6">
  <!-- Header Card -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl flex flex-wrap items-center justify-between gap-4">
    <div>
      <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-bold uppercase tracking-wider mb-2">
        New &bull; Creator Monetization Suite
      </span>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-white">DG Affiliate Manager</h1>
      <p class="text-xs sm:text-sm text-slate-400 mt-1 max-w-2xl">
        Manage your affiliate product catalog, auto-match products to YouTube videos by topic, preview Hindi/Marathi/English blocks, and keep automatic backups before updating.
      </p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="/dashboard" class="dg-nav-pill px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200">&larr; Dashboard</a>
      <a href="/pricing" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Upgrade for Auto-Sync &rarr;</a>
    </div>
  </div>

  <!-- Clean Tabs -->
  <div class="flex flex-wrap gap-2" role="tablist">
    <button type="button" data-aff-tab="products" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold cursor-pointer">1. Manage Products</button>
    <button type="button" data-aff-tab="preview" class="dg-nav-pill px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold cursor-pointer">2. Fetch &amp; Preview Matches</button>
    <button type="button" data-aff-tab="backups" class="dg-nav-pill px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold cursor-pointer">3. Jobs &amp; Backups</button>
  </div>

  <!-- Tab 1: Products -->
  <div id="aff-panel-products" class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 space-y-5">
    <h2 class="text-lg font-bold text-white">Add Affiliate Product</h2>
    <form id="aff-product-form" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
      <input type="text" name="category" placeholder="Category (e.g. Meditation, Sleep)" class="rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-sm text-white" required>
      <input type="text" name="keywords" placeholder="Keywords (comma-separated, e.g. osho,mantra)" class="rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-sm text-white" required>
      <input type="text" name="product_name" placeholder="Product Name (e.g. Memory Foam Pillow)" class="rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-sm text-white" required>
      <input type="url" name="affiliate_url" placeholder="https://amzn.to/... or affiliate link" class="rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-sm text-white sm:col-span-2" required>
      <button type="submit" class="rounded-xl bg-indigo-600 text-white text-sm font-bold px-4 py-2.5 cursor-pointer">+ Save Product</button>
      <input type="text" name="promo_text_en" placeholder="Optional English promo line" class="rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-xs text-white">
      <input type="text" name="promo_text_hi" placeholder="Optional Hindi promo line (हिन्दी)" class="rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-xs text-white">
      <input type="text" name="promo_text_mr" placeholder="Optional Marathi promo line (मराठी)" class="rounded-xl bg-slate-950 border border-slate-700 px-3.5 py-2.5 text-xs text-white">
    </form>
    <div id="aff-prod-msg" class="text-xs text-slate-400"></div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs sm:text-sm border-collapse">
        <thead>
          <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
            <th class="py-2.5 pr-3">Category</th>
            <th class="py-2.5 px-3">Product</th>
            <th class="py-2.5 px-3">Keywords</th>
            <th class="py-2.5 pl-3 text-right">Action</th>
          </tr>
        </thead>
        <tbody id="aff-products-tbody" class="divide-y divide-slate-800/70">
          <tr><td colspan="4" class="py-6 text-center text-slate-400">Loading products...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Tab 2: Preview Matches -->
  <div id="aff-panel-preview" class="hidden rounded-3xl bg-slate-900/80 border border-slate-800 p-6 space-y-5">
    <div>
      <h2 class="text-lg font-bold text-white">Scan Channel &amp; Preview Matches</h2>
      <p class="text-xs text-slate-400 mt-1">Dry-run preview mode: checks your recent videos against your product keywords and generates safe description blocks without overwriting anything.</p>
    </div>
    <form id="aff-scan-form" class="flex flex-wrap gap-2.5">
      <input type="text" id="aff-handle-input" placeholder="e.g. @dgbhaktideep" class="flex-1 min-w-[220px] rounded-xl bg-slate-950 border border-slate-700 px-4 py-2.5 text-sm text-white" required>
      <button type="submit" class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-sm font-bold cursor-pointer">Scan &amp; Match Videos &rarr;</button>
    </form>
    <div id="aff-scan-results" class="space-y-3"></div>
  </div>

  <!-- Tab 3: Backups & Jobs -->
  <div id="aff-panel-backups" class="hidden rounded-3xl bg-slate-900/80 border border-slate-800 p-6 space-y-4">
    <h2 class="text-lg font-bold text-white">Saved Jobs &amp; Backups</h2>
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
</section>

<script>
(function () {
  var tabs = document.querySelectorAll('[data-aff-tab]');
  var panels = {
    products: document.getElementById('aff-panel-products'),
    preview: document.getElementById('aff-panel-preview'),
    backups: document.getElementById('aff-panel-backups')
  };

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-aff-tab');
      tabs.forEach(function (b) {
        var active = b === btn;
        b.className = active
          ? 'px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold cursor-pointer'
          : 'dg-nav-pill px-4 py-2 rounded-xl bg-slate-800 border border-slate-700 text-slate-200 text-xs font-bold cursor-pointer';
      });
      Object.keys(panels).forEach(function (k) {
        panels[k].classList.toggle('hidden', k !== target);
      });
      if (target === 'backups') loadBackups();
    });
  });

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }

  function loadProducts() {
    fetch('/affiliate-api.php?action=list_products', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var tbody = document.getElementById('aff-products-tbody');
        if (!d.ok || !d.products.length) {
          tbody.innerHTML = '<tr><td colspan="4" class="py-6 text-center text-slate-400">No products added yet. Add your first product above.</td></tr>';
          return;
        }
        tbody.innerHTML = d.products.map(function (p) {
          return '<tr>' +
            '<td class="py-3 pr-3 font-semibold text-indigo-400">' + esc(p.category) + '</td>' +
            '<td class="py-3 px-3"><div class="font-bold text-white">' + esc(p.product_name) + '</div><div class="text-[11px] text-slate-400 truncate max-w-[260px]">' + esc(p.affiliate_url) + '</div></td>' +
            '<td class="py-3 px-3 text-slate-300">' + esc(p.keywords) + '</td>' +
            '<td class="py-3 pl-3 text-right"><button type="button" onclick="delAffProd(' + p.id + ')" class="text-xs text-rose-400 font-semibold cursor-pointer">Delete</button></td>' +
          '</tr>';
        }).join('');
      });
  }

  window.delAffProd = function (id) {
    fetch('/affiliate-api.php?action=delete_product', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: id })
    }).then(loadProducts);
  };

  document.getElementById('aff-product-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData(e.target);
    var body = {};
    fd.forEach(function (v, k) { body[k] = v; });
    fetch('/affiliate-api.php?action=add_product', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    })
    .then(function (r) { return r.json(); })
    .then(function (d) {
      var msg = document.getElementById('aff-prod-msg');
      if (d.ok) {
        msg.textContent = 'Product saved!';
        e.target.reset();
        loadProducts();
      } else {
        msg.textContent = d.error || 'Error saving product.';
      }
    });
  });

  document.getElementById('aff-scan-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var handle = document.getElementById('aff-handle-input').value.trim();
    var out = document.getElementById('aff-scan-results');
    out.innerHTML = '<div class="text-xs text-slate-400">Scanning videos for ' + esc(handle) + '...</div>';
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
        out.innerHTML = '<div class="p-4 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-400">Scanned ' + d.totalScanned + ' videos — no keyword matches found. Try adding broader keywords in tab 1.</div>';
        return;
      }
      out.innerHTML = '<div class="text-xs font-bold text-emerald-400">Matched ' + d.matches.length + ' of ' + d.totalScanned + ' videos on ' + esc(d.channel) + ':</div>' +
        d.matches.map(function (m) {
          return '<div class="p-4 rounded-2xl bg-slate-950 border border-slate-800 space-y-2">' +
            '<div class="flex flex-wrap justify-between gap-2"><span class="font-bold text-sm text-white">' + esc(m.video_title) + '</span><span class="px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-300 text-[11px] font-bold">' + esc(m.product_name) + '</span></div>' +
            '<pre style="white-space:pre-wrap;font-size:11px;margin:0;" class="text-slate-400">' + esc(m.append_block) + '</pre>' +
          '</div>';
        }).join('');
    });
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
