<?php
// public_html/admin-subscriptions.php — Buyer Subscriptions & Credit Usage Dashboard
require_once __DIR__ . '/activity-logger.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$adminUser = requireAdmin();
$pdo = getDB();
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';

$subs = [];
$txs  = [];
$dbError = '';

try {
    $subs = $pdo->query("SELECT * FROM dodo_subscriptions ORDER BY updated_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
    $txs  = $pdo->query("SELECT * FROM credit_transactions ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = 'Admin: Subscriptions & Usage | dginfotech.ai';
$pageDescription = 'Manage Dodo Payments subscriptions, buyer details, billing countries, and credit usage.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-8">
  <div class="rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950/60 to-slate-900 border border-indigo-500/30 p-6 sm:p-8 shadow-2xl flex flex-wrap items-center justify-between gap-4">
    <div>
      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-bold uppercase tracking-wider mb-2">
        Restricted Admin Control Panel
      </span>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Subscriptions &amp; Usage</h1>
      <p class="text-xs sm:text-sm text-slate-300 mt-1">
        Signed in as <strong><?= htmlspecialchars($adminUser['full_name'], ENT_QUOTES, 'UTF-8') ?></strong>
        &bull; Support email: <a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" class="text-indigo-400 hover:underline"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a>
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
      <span class="px-3 py-1.5 rounded-xl bg-indigo-500/20 border border-indigo-500/30 text-indigo-300 text-xs font-bold">
        <?= count($subs) ?> subscriptions
      </span>
      <a href="/admin" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs sm:text-sm font-semibold transition">
        &larr; Back to Admin
      </a>
      <a href="/admin-subscriptions.php" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-semibold transition">
        Refresh
      </a>
    </div>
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
      <p class="text-xs text-slate-400">All buyers, active/cancelled plans, billing countries, renewal dates, and subscription IDs.</p>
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
            <tr><td colspan="7" class="py-6 text-center text-slate-400">No subscriptions recorded yet.</td></tr>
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
            <tr><td colspan="6" class="py-6 text-center text-slate-400">No credit transactions yet.</td></tr>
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
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
