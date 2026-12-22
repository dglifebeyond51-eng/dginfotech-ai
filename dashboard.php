<?php
if (session_status() === PHP_SESSION_NONE) session_start();
$dgIsClientPreview = !empty($_SESSION['dg_preview_client']) || (($_GET['preview'] ?? '') === 'client');
?>
<?php
// dashboard.php — Creator Dashboard with Saved Channel Watchlist & Growth Delta Tracking
require_once __DIR__ . '/db.php';

$user = currentUser();
if (!$user) {
    header('Location: /login');
    exit;
}

$pdo = getDB();
$watchlistItems = [];

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS user_watchlist (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            channel_id VARCHAR(64) NOT NULL,
            channel_handle VARCHAR(128) NOT NULL DEFAULT '',
            channel_title VARCHAR(190) NOT NULL DEFAULT '',
            channel_avatar VARCHAR(255) NOT NULL DEFAULT '',
            niche VARCHAR(120) NOT NULL DEFAULT '',
            grade VARCHAR(16) NOT NULL DEFAULT 'B',
            saved_subscribers BIGINT UNSIGNED NOT NULL DEFAULT 0,
            saved_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
            latest_subscribers BIGINT UNSIGNED NOT NULL DEFAULT 0,
            latest_views BIGINT UNSIGNED NOT NULL DEFAULT 0,
            estimated_rpm DECIMAL(8,2) NOT NULL DEFAULT 0.00,
            monthly_revenue DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_user_channel (user_id, channel_id),
            INDEX idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $stmt = $pdo->prepare("
        SELECT id, channel_id, channel_handle, channel_title, channel_avatar, niche, grade,
               saved_subscribers, saved_views, latest_subscribers, latest_views,
               estimated_rpm, monthly_revenue, created_at, updated_at
        FROM user_watchlist
        WHERE user_id = ?
        ORDER BY updated_at DESC
    ");
    $stmt->execute([(int)$user['id']]);
    $watchlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $watchlistItems = [];
}

function fmtDashCompact(int $n): string
{
    if ($n >= 1000000000) return rtrim(rtrim(number_format($n / 1000000000, 2, '.', ''), '0'), '.') . 'B';
    if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 2, '.', ''), '0'), '.') . 'M';
    if ($n >= 1000) return rtrim(rtrim(number_format($n / 1000, 2, '.', ''), '0'), '.') . 'K';
    return number_format($n);
}

$pageTitle = 'Creator Dashboard & Saved Channel Watchlist | dginfotech.ai';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-6">
  <!-- Welcome Header Card -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-slate-800">
      <div>
        <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-semibold mb-2">
          Active Member Account
        </span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-white">
          Welcome, <?= htmlspecialchars($dgIsClientPreview ? 'Demo Client' : $user['full_name'], ENT_QUOTES, 'UTF-8') ?>
        </h1>
        <p class="text-xs sm:text-sm text-slate-400 mt-1"><?= htmlspecialchars($dgIsClientPreview ? 'client@example.com' : $user['email'], ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <div class="flex flex-wrap items-center gap-2.5">
        <?php if (($user['role'] ?? 'user') === 'admin' && !$dgIsClientPreview): ?>
          <a href="/admin" class="px-4 py-2.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 border border-amber-500/40 text-amber-300 text-xs sm:text-sm font-semibold transition">
            Admin Panel
          </a>
          <a href="/admin-subscriptions.php" class="px-4 py-2.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-500/40 text-emerald-300 text-xs sm:text-sm font-semibold transition">
            Subscriptions &amp; Usage
          </a>
        <?php endif; ?>
        <a href="/compare" class="dg-nav-pill px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs sm:text-sm font-semibold transition">
          Compare Channels
        </a>
        <a href="/" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-bold transition">
          + New Channel Audit
        </a>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <a href="/affiliate-manager.php" class="rounded-2xl bg-slate-950/80 border border-emerald-500/40 hover:border-emerald-400 p-5 transition block">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-400">New &bull; Paid Tool</p>
        <h2 class="text-base font-bold text-white mt-1">DG Affiliate Manager</h2>
        <p class="text-xs text-slate-400 mt-1">Auto-match affiliate links to videos with Hindi/Marathi/English copy &amp; backups.</p>
      </a>

      <a href="/channel/@dgbhaktideep" class="rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-indigo-500/50 p-5 transition block">
        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-400">Quick Audit</p>
        <h2 class="text-base font-bold text-white mt-1">Audit @dgbhaktideep</h2>
        <p class="text-xs text-slate-400 mt-1">Inspect live subscribers, outlier score &amp; RPM.</p>
      </a>
      <a href="/revenue-estimator" class="rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-indigo-500/50 p-5 transition block">
        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Monetization</p>
        <h2 class="text-base font-bold text-white mt-1">Revenue &amp; RPM Calculator</h2>
        <p class="text-xs text-slate-400 mt-1">Model India &amp; Tier-1 monthly AdSense projections.</p>
      </a>
      <a href="/outliers-seo" class="rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-indigo-500/50 p-5 transition block">
        <p class="text-xs font-semibold uppercase tracking-wider text-purple-400">Content Strategy</p>
        <h2 class="text-base font-bold text-white mt-1">Viral Outlier &amp; Title Optimizer</h2>
        <p class="text-xs text-slate-400 mt-1">Find 2x–10x breakout videos &amp; generate high-CTR titles.</p>
      </a>
    </div>
  </div>

  <!-- Saved Channel Watchlist -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-lg sm:text-xl font-extrabold text-white">
          Saved Channel Watchlist (<?= count($watchlistItems) ?>)
        </h2>
        <p class="text-xs text-slate-400 mt-1">
          Bookmark any YouTube channel from an audit page to monitor subscriber &amp; view growth deltas over time.
        </p>
      </div>
      <a href="/directory" class="dg-nav-pill px-3.5 py-2 rounded-xl bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-200 transition">
        Browse Audited Directory &rarr;
      </a>
    </div>

    <?php if (empty($watchlistItems)): ?>
      <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-8 text-center space-y-3">
        <p class="text-sm font-semibold text-slate-200">No channels in your watchlist yet.</p>
        <p class="text-xs text-slate-400 max-w-md mx-auto">
          Run an audit on any YouTube channel and click <strong>Save to Watchlist</strong> to track its subscriber velocity, RPM, and outlier performance here.
        </p>
        <div class="pt-1">
          <a href="/channel/@dgbhaktideep" class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">
            Audit a Channel Now &rarr;
          </a>
        </div>
      </div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs sm:text-sm" id="dg-watchlist-table">
          <thead>
            <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
              <th class="py-3 pr-3">Channel</th>
              <th class="py-3 px-3">Grade &amp; Niche</th>
              <th class="py-3 px-3">Subscribers</th>
              <th class="py-3 px-3">Total Views</th>
              <th class="py-3 px-3">Est. Monthly Income</th>
              <th class="py-3 pl-3 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800/70">
            <?php foreach ($watchlistItems as $w):
              $latestSubs = (int)$w['latest_subscribers'];
              $savedSubs  = (int)$w['saved_subscribers'];
              $subDelta   = $latestSubs - $savedSubs;

              $latestViews = (int)$w['latest_views'];
              $savedViews  = (int)$w['saved_views'];
              $viewDelta   = $latestViews - $savedViews;

              $slug = $w['channel_handle'] !== '' ? $w['channel_handle'] : $w['channel_id'];
              $auditHref = '/channel/' . str_replace('%40', '@', rawurlencode($slug));
              $estRev = (float)$w['monthly_revenue'];
            ?>
              <tr data-watchlist-row="<?= htmlspecialchars($w['channel_id'], ENT_QUOTES, 'UTF-8') ?>" class="hover:bg-slate-800/30 transition">
                <td class="py-3.5 pr-3">
                  <div class="flex items-center gap-3 min-w-[200px]">
                    <?php if (!empty($w['channel_avatar'])): ?>
                      <img src="<?= htmlspecialchars($w['channel_avatar'], ENT_QUOTES, 'UTF-8') ?>" alt="" class="w-10 h-10 rounded-full object-cover border border-slate-700 shrink-0" loading="lazy">
                    <?php endif; ?>
                    <div class="min-w-0">
                      <a href="<?= htmlspecialchars($auditHref, ENT_QUOTES, 'UTF-8') ?>" class="font-bold text-white hover:text-indigo-400 transition block truncate">
                        <?= htmlspecialchars($w['channel_title'], ENT_QUOTES, 'UTF-8') ?>
                      </a>
                      <span class="text-xs text-slate-400 font-mono block"><?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </div>
                </td>
                <td class="py-3.5 px-3">
                  <span class="px-2 py-0.5 rounded-md bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs font-bold">
                    Grade <?= htmlspecialchars($w['grade'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <span class="text-xs text-slate-400 block mt-1"><?= htmlspecialchars($w['niche'], ENT_QUOTES, 'UTF-8') ?></span>
                </td>
                <td class="py-3.5 px-3 font-extrabold text-white whitespace-nowrap">
                  <?= fmtDashCompact($latestSubs) ?>
                  <?php if ($subDelta > 0): ?>
                    <span class="ml-1.5 text-xs font-bold text-emerald-400">+<?= fmtDashCompact($subDelta) ?></span>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-3 font-bold text-white whitespace-nowrap">
                  <?= fmtDashCompact($latestViews) ?>
                  <?php if ($viewDelta > 0): ?>
                    <span class="ml-1.5 text-xs font-bold text-emerald-400">+<?= fmtDashCompact($viewDelta) ?></span>
                  <?php endif; ?>
                </td>
                <td class="py-3.5 px-3 font-bold text-emerald-400 whitespace-nowrap">
                  $<?= number_format((int)round($estRev)) ?>/mo
                </td>
                <td class="py-3.5 pl-3 text-right whitespace-nowrap space-x-2">
                  <a href="<?= htmlspecialchars($auditHref, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center px-3 py-1.5 rounded-xl bg-indigo-600 text-white text-xs font-bold">
                    Live Audit &rarr;
                  </a>
                  <button
                    type="button"
                    onclick="removeFromWatchlist('<?= htmlspecialchars($w['channel_id'], ENT_QUOTES, 'UTF-8') ?>')"
                    class="dg-nav-pill px-2.5 py-1.5 rounded-xl bg-slate-800 border border-slate-700 text-xs font-semibold text-slate-300 hover:text-rose-400 transition cursor-pointer"
                  >
                    Remove
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>

<script>
  function removeFromWatchlist(channelId) {
    fetch('/api.php?action=watchlist_remove', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ channel_id: channelId })
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (data && data.ok) {
        var row = document.querySelector('[data-watchlist-row="' + channelId + '"]');
        if (row) row.remove();
      }
    })
    .catch(function () {});
  }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
