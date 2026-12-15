<?php
// dashboard.php — Member Dashboard for dginfotech.ai
require_once __DIR__ . '/db.php';

$user = currentUser();
if (!$user) {
    header('Location: /login');
    exit;
}

$pageTitle = 'Creator Dashboard | dginfotech.ai';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-16">
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-10 shadow-xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-800">
      <div>
        <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-semibold mb-2">
          Active Member Account
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white">
          Welcome, <?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-1"><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <a href="/" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold transition">
        + New Channel Audit
      </a>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
      <a href="/?q=%40dgbhaktideep" class="rounded-2xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 p-5 transition">
        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">Quick Audit</p>
        <h2 class="text-base font-bold text-white mt-1">Audit @dgbhaktideep</h2>
        <p class="text-xs text-slate-400 mt-1">Inspect live subscribers, outlier score &amp; RPM.</p>
      </a>
      <a href="/revenue-estimator" class="rounded-2xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 p-5 transition">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Monetization</p>
        <h2 class="text-base font-bold text-white mt-1">Revenue &amp; RPM Calculator</h2>
        <p class="text-xs text-slate-400 mt-1">Model India &amp; Tier-1 monthly AdSense projections.</p>
      </a>
      <a href="/outliers-seo" class="rounded-2xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 p-5 transition">
        <p class="text-xs font-semibold uppercase tracking-wider text-purple-400">Content Strategy</p>
        <h2 class="text-base font-bold text-white mt-1">Viral Outlier Scanner</h2>
        <p class="text-xs text-slate-400 mt-1">Find 2x–10x breakout videos on any channel.</p>
      </a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
