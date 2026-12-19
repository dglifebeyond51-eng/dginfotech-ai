<?php
// public_html/admin-subscriptions.php — Buyer Subscriptions & Credit Usage Dashboard
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}
require_once __DIR__ . '/config.php';

// Basic admin guard (matches your existing admin session check)
if (empty($_SESSION['user_id']) && empty($_SESSION['is_admin'])) {
    http_response_code(403);
    exit('Access denied. Please sign in as admin.');
}

if (!isset($pdo) && isset($conn) && $conn instanceof PDO) {
    $pdo = $conn;
}

$subs = $pdo->query("SELECT * FROM dodo_subscriptions ORDER BY updated_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
$txs  = $pdo->query("SELECT * FROM credit_transactions ORDER BY created_at DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Admin: Subscriptions & Usage | dginfotech.ai';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Subscriptions &amp; Usage</h1>
      <p class="text-sm text-slate-400">Support email: <a href="mailto:support@dginfotech.ai" class="text-indigo-400 underline">support@dginfotech.ai</a></p>
    </div>
    <span class="px-3 py-1 rounded-full bg-indigo-500/20 text-indigo-300 text-xs font-bold"><?= count($subs) ?> subscriptions</span>
  </div>

  <!-- Subscriptions Table -->
  <div class="rounded-2xl bg-slate-900 border border-slate-800 overflow-x-auto">
    <table class="w-full text-left text-xs sm:text-sm text-slate-300">
      <thead class="bg-slate-950 text-slate-400 uppercase text-[11px]">
        <tr>
          <th class="px-4 py-3">Buyer</th>
          <th class="px-4 py-3">Plan</th>
          <th class="px-4 py-3">Amount</th>
          <th class="px-4 py-3">Country</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3">Next Renewal</th>
          <th class="px-4 py-3">Subscription ID</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-800">
        <?php foreach ($subs as $s): ?>
          <tr>
            <td class="px-4 py-3">
              <div class="font-bold text-white"><?= htmlspecialchars($s['customer_name'] ?: '—') ?></div>
              <div class="text-xs text-slate-400"><?= htmlspecialchars($s['customer_email']) ?></div>
            </td>
            <td class="px-4 py-3 uppercase font-semibold text-indigo-300"><?= htmlspecialchars($s['plan_name']) ?> (<?= (int)$s['credits_per_cycle'] ?> cr)</td>
            <td class="px-4 py-3"><?= htmlspecialchars($s['currency']) ?> <?= number_format($s['amount_cents'] / 100, 2) ?></td>
            <td class="px-4 py-3"><?= htmlspecialchars($s['billing_country'] ?: '—') ?></td>
            <td class="px-4 py-3">
              <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $s['status'] === 'active' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' ?>">
                <?= htmlspecialchars($s['status']) ?>
              </span>
            </td>
            <td class="px-4 py-3"><?= $s['next_billing_date'] ? htmlspecialchars(date('M j, Y', strtotime($s['next_billing_date']))) : '—' ?></td>
            <td class="px-4 py-3 font-mono text-[11px] text-slate-400"><?= htmlspecialchars($s['subscription_id'] ?: '—') ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($subs)): ?>
          <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">No subscriptions recorded yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Recent Credit Usage Log -->
  <div class="space-y-3">
    <h2 class="text-lg font-extrabold text-white">Recent Credit Transactions &amp; Usage</h2>
    <div class="rounded-2xl bg-slate-900 border border-slate-800 overflow-x-auto">
      <table class="w-full text-left text-xs text-slate-300">
        <thead class="bg-slate-950 text-slate-400 uppercase text-[11px]">
          <tr>
            <th class="px-4 py-3">User ID</th>
            <th class="px-4 py-3">Action</th>
            <th class="px-4 py-3">Delta</th>
            <th class="px-4 py-3">Balance After</th>
            <th class="px-4 py-3">Note</th>
            <th class="px-4 py-3">Date</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800">
          <?php foreach ($txs as $t): ?>
            <tr>
              <td class="px-4 py-2.5"><?= (int)$t['user_id'] ?></td>
              <td class="px-4 py-2.5 font-mono"><?= htmlspecialchars($t['action_key']) ?></td>
              <td class="px-4 py-2.5 font-bold <?= (int)$t['credits_delta'] >= 0 ? 'text-emerald-400' : 'text-rose-400' ?>"><?= (int)$t['credits_delta'] ?></td>
              <td class="px-4 py-2.5"><?= (int)$t['balance_after'] ?></td>
              <td class="px-4 py-2.5 text-slate-400"><?= htmlspecialchars($t['note'] ?: '') ?></td>
              <td class="px-4 py-2.5 text-slate-400"><?= htmlspecialchars($t['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($txs)): ?>
            <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">No credit transactions yet.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
