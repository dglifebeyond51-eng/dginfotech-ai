<?php
// public_html/admin-subscriptions.php — Buyer Subscriptions & Credit Usage (Split Admin Layout)
require_once __DIR__ . '/activity-logger.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$adminUser    = requireAdmin();
$pdo          = getDB();
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';

$subs               = [];
$txs                = [];
$dbError            = '';
$activeSubsCount    = 0;
$openBugCount       = 0;
$totalUsers         = 0;
$uniqueGuestsToday  = 0;
$botHitsToday       = 0;

$bugStoreFile = __DIR__ . '/cache/bug_reports.json';
if (file_exists($bugStoreFile)) {
    $rawBugs = json_decode((string)@file_get_contents($bugStoreFile), true);
    if (is_array($rawBugs)) {
        $openBugCount = count(array_filter($rawBugs, static fn($b): bool => (($b['status'] ?? 'open') === 'open')));
    }
}

try {
    $subs = $pdo->query("SELECT * FROM dodo_subscriptions ORDER BY updated_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
    $txs  = $pdo->query("SELECT * FROM credit_transactions ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
    $activeSubsCount = count(array_filter($subs, static fn($s): bool => (($s['status'] ?? '') === 'active')));

    $totalUsers        = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $uniqueGuestsToday = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_uid) FROM user_activity_logs WHERE visitor_type = 'guest' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $botHitsToday      = (int)$pdo->query("SELECT COUNT(*) FROM user_activity_logs WHERE visitor_type = 'bot' AND DATE(created_at) = CURDATE()")->fetchColumn();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

function dgAdminNavClass(bool $active): string {
    return $active
        ? 'flex items-center justify-between gap-2 w-full px-3.5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs sm:text-sm font-bold shadow-sm transition'
        : 'flex items-center justify-between gap-2 w-full px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 hover:text-white text-xs sm:text-sm font-semibold transition';
}

$pageTitle = 'Admin: Subscriptions & Usage | dginfotech.ai';
$pageDescription = 'Manage Dodo Payments subscriptions, buyer details, billing countries, and credit usage.';
require_once __DIR__ . '/header.php';
?>

<style>
  .dg-admin-shell {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) !important;
    gap: 1.5rem !important;
    align-items: start !important;
    width: 100% !important;
  }
  @media (min-width: 960px) {
    .dg-admin-shell {
      grid-template-columns: 260px minmax(0, 1fr) !important;
    }
    .dg-admin-sidebar {
      position: sticky !important;
      top: 5rem !important;
      width: 260px !important;
      max-width: 260px !important;
    }
  }
  .dg-admin-main {
    min-width: 0 !important;
    width: 100% !important;
  }
</style>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-16">
  <div class="dg-admin-shell">

    <!-- LEFT SIDEBAR -->
    <aside class="dg-admin-sidebar rounded-3xl bg-slate-900/90 border border-slate-800 p-4 shadow-xl space-y-5">
      <div class="px-2 pb-3 border-b border-slate-800/80">
        <span class="inline-block px-2.5 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-[10px] font-bold uppercase tracking-wider mb-1.5">
          Admin AI Panel
        </span>
        <p class="text-sm font-extrabold text-white truncate"><?= htmlspecialchars($adminUser['full_name'], ENT_QUOTES, 'UTF-8') ?></p>
        <p class="text-[11px] text-slate-400 truncate"><?= htmlspecialchars($adminUser['email'], ENT_QUOTES, 'UTF-8') ?></p>
      </div>

      <nav class="space-y-1">
        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Workspace</p>
        <a href="/admin?tab=overview" class="<?= dgAdminNavClass(false) ?>">
          <span>Overview</span>
        </a>
        <a href="/admin-subscriptions.php" class="<?= dgAdminNavClass(true) ?>">
          <span>Subscriptions &amp; Usage</span>
          <span class="px-2 py-0.5 rounded-full bg-white/20 text-white text-[10px] font-bold"><?= number_format($activeSubsCount) ?></span>
        </a>
        <a href="/admin?tab=bugs" class="<?= dgAdminNavClass(false) ?>">
          <span>AI Bug Inbox</span>
          <span class="px-2 py-0.5 rounded-full <?= $openBugCount > 0 ? 'bg-rose-500/20 text-rose-300' : 'bg-slate-800 text-slate-400' ?> text-[10px] font-bold"><?= $openBugCount ?></span>
        </a>

        <p class="px-3 pt-4 text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Intelligence</p>
        <a href="/admin?tab=queries" class="<?= dgAdminNavClass(false) ?>">
          <span>Channel Queries</span>
        </a>
        <a href="/admin?tab=guests" class="<?= dgAdminNavClass(false) ?>">
          <span>Human Guests</span>
          <span class="text-[10px] opacity-75"><?= number_format($uniqueGuestsToday) ?></span>
        </a>
        <a href="/admin?tab=users" class="<?= dgAdminNavClass(false) ?>">
          <span>Registered Users</span>
          <span class="text-[10px] opacity-75"><?= number_format($totalUsers) ?></span>
        </a>
        <a href="/admin?tab=activity" class="<?= dgAdminNavClass(false) ?>">
          <span>Live Activity Log</span>
          <span class="text-[10px] opacity-75"><?= number_format($botHitsToday) ?> bots</span>
        </a>
      </nav>

      <div class="pt-3 border-t border-slate-800/80 space-y-2">
        <a href="/admin-subscriptions.php" class="block w-full text-center px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition">
          Refresh Subscriptions
        </a>
        <p class="px-2 pt-2 text-[10px] text-slate-500 text-center">
          Support: <a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" class="text-indigo-400 hover:underline"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a>
        </p>
      </div>
    </aside>

    <!-- RIGHT WORKSPACE -->
    <div class="dg-admin-main space-y-6">
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Subscriptions &amp; Usage</h1>
          <p class="text-xs sm:text-sm text-slate-400 mt-1">
            All Dodo Payments buyers, plans, renewal dates, and credit transactions.
          </p>
        </div>
        <span class="px-3 py-1.5 rounded-xl bg-indigo-500/20 border border-indigo-500/30 text-indigo-300 text-xs font-bold">
          <?= count($subs) ?> total subscriptions
        </span>
      </div>

      <?php if ($dbError !== ''): ?>
        <div class="rounded-2xl bg-rose-500/15 border border-rose-500/40 px-4 py-3 text-sm text-rose-300 font-mono">
          Database notice: <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <!-- Subscriptions Table -->
      <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
        <div>
          <h2 class="text-lg sm:text-xl font-bold text-white">Dodo Payments Subscriptions</h2>
          <p class="text-xs text-slate-400">Active and cancelled plans synced automatically from <code>webhook.php</code>.</p>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs sm:text-sm text-slate-300">
            <thead>
              <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
                <th class="py-3 pr-3">Buyer</th>
                <th class="py-3 px-3">Plan</th>
                <th class="py-3 px-3">Amount</th>
                <th class="py-3 px-3">Country</th>
                <th class="py-3 px-3">Status</th>
                <th class="py-3 px-3">Next Renewal</th>
                <th class="py-3 pl-3">Subscription ID</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
              <?php if (empty($subs)): ?>
                <tr><td colspan="7" class="py-8 text-center text-slate-400">No subscriptions recorded yet. Replay a test event in Dodo Payments &rarr; Webhooks to populate this table.</td></tr>
              <?php else: ?>
                <?php foreach ($subs as $s): ?>
                  <tr class="hover:bg-slate-800/30 transition">
                    <td class="py-3 pr-3">
                      <div class="font-bold text-white"><?= htmlspecialchars($s['customer_name'] ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                      <div class="text-xs text-slate-400"><?= htmlspecialchars($s['customer_email'], ENT_QUOTES, 'UTF-8') ?></div>
                    </td>
                    <td class="py-3 px-3 uppercase font-semibold text-indigo-300">
                      <?= htmlspecialchars($s['plan_name'], ENT_QUOTES, 'UTF-8') ?> (<?= (int)$s['credits_per_cycle'] ?> cr)
                    </td>
                    <td class="py-3 px-3 font-semibold text-white whitespace-nowrap">
                      <?= htmlspecialchars($s['currency'], ENT_QUOTES, 'UTF-8') ?> <?= number_format($s['amount_cents'] / 100, 2) ?>
                    </td>
                    <td class="py-3 px-3"><?= htmlspecialchars($s['billing_country'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="py-3 px-3">
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $s['status'] === 'active' ? 'bg-emerald-500/20 border border-emerald-500/30 text-emerald-300' : 'bg-rose-500/20 border border-rose-500/30 text-rose-300' ?>">
                        <?= htmlspecialchars($s['status'], ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    </td>
                    <td class="py-3 px-3 whitespace-nowrap">
                      <?= $s['next_billing_date'] ? htmlspecialchars(date('M j, Y', strtotime($s['next_billing_date'])), ENT_QUOTES, 'UTF-8') : '—' ?>
                    </td>
                    <td class="py-3 pl-3 font-mono text-[11px] text-slate-400 whitespace-nowrap">
                      <?= htmlspecialchars($s['subscription_id'] ?: '—', ENT_QUOTES, 'UTF-8') ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Recent Credit Usage Log -->
      <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
        <div>
          <h2 class="text-lg sm:text-xl font-bold text-white">Recent Credit Transactions &amp; Usage</h2>
          <p class="text-xs text-slate-400">Latest 100 credit grants and audit deductions across all members.</p>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs text-slate-300">
            <thead>
              <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
                <th class="py-2.5 pr-3">User ID</th>
                <th class="py-2.5 px-3">Action</th>
                <th class="py-2.5 px-3">Delta</th>
                <th class="py-2.5 px-3">Balance After</th>
                <th class="py-2.5 px-3">Note</th>
                <th class="py-2.5 pl-3">Date</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-800/70">
              <?php if (empty($txs)): ?>
                <tr><td colspan="6" class="py-8 text-center text-slate-400">No credit transactions yet.</td></tr>
              <?php else: ?>
                <?php foreach ($txs as $t): ?>
                  <tr class="hover:bg-slate-800/30 transition">
                    <td class="py-2.5 pr-3"><?= (int)$t['user_id'] ?></td>
                    <td class="py-2.5 px-3 font-mono"><?= htmlspecialchars($t['action_key'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="py-2.5 px-3 font-bold <?= (int)$t['credits_delta'] >= 0 ? 'text-emerald-400' : 'text-rose-400' ?>">
                      <?= (int)$t['credits_delta'] ?>
                    </td>
                    <td class="py-2.5 px-3 font-semibold text-white"><?= (int)$t['balance_after'] ?></td>
                    <td class="py-2.5 px-3 text-slate-400"><?= htmlspecialchars($t['note'] ?: '', ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="py-2.5 pl-3 font-mono text-slate-400 whitespace-nowrap"><?= htmlspecialchars($t['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
