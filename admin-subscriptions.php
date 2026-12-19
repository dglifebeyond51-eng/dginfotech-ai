<?php
// public_html/admin-subscriptions.php — Buyer Subscriptions & Credit Usage (Flat Dodo/Stripe Admin UI)
require_once __DIR__ . '/activity-logger.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$adminUser    = requireAdmin();
$pdo          = getDB();
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';
$isLiveMode   = defined('DODO_MODE') && strtolower((string)DODO_MODE) === 'live';

$subs              = [];
$txs               = [];
$dbError           = '';
$activeSubsCount   = 0;
$openBugCount      = 0;
$totalUsers        = 0;
$uniqueGuestsToday = 0;
$botHitsToday      = 0;
$pageQueryCount    = 0;
$mrrCents          = 0;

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

    foreach ($subs as $s) {
        if (($s['status'] ?? '') === 'active') {
            $activeSubsCount++;
            $mrrCents += (int)($s['amount_cents'] ?? 0);
        }
    }

    $totalUsers        = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $uniqueGuestsToday = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_uid) FROM user_activity_logs WHERE visitor_type = 'guest' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $botHitsToday      = (int)$pdo->query("SELECT COUNT(*) FROM user_activity_logs WHERE visitor_type = 'bot' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $pageQueryCount    = (int)$pdo->query("SELECT COUNT(DISTINCT action_detail) FROM user_activity_logs WHERE visitor_type <> 'bot' AND (action_type IN ('channel_audit', 'tool_query', 'compare_query', 'domain_check') OR action_detail LIKE 'Queried:%')")->fetchColumn();
} catch (Throwable $e) {
    $dbError = $e->getMessage();
}

$pageTitle = 'Admin: Subscriptions & Usage | dginfotech.ai';
$pageDescription = 'Manage Dodo Payments subscriptions, buyer details, billing countries, and credit usage.';
require_once __DIR__ . '/header.php';
?>

<style id="dg-dodo-admin-ui">
  :root {
    --adm-bg: #0b0f19;
    --adm-surface: #0f1623;
    --adm-border: rgba(148, 163, 184, 0.14);
    --adm-text: #f1f5f9;
    --adm-muted: #94a3b8;
    --adm-hover: rgba(148, 163, 184, 0.08);
    --adm-active-bg: rgba(99, 102, 241, 0.14);
    --adm-active-text: #818cf8;
  }
  html.light, html.light-theme, html[data-theme="light"] {
    --adm-bg: #f8fafc;
    --adm-surface: #ffffff;
    --adm-border: #e5e7eb;
    --adm-text: #111827;
    --adm-muted: #6b7280;
    --adm-hover: #f3f4f6;
    --adm-active-bg: #f3f4f6;
    --adm-active-text: #111827;
  }

  main > section.dg-admin-root {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  .dg-adm-shell {
    display: block !important;
    min-height: calc(100vh - 112px) !important;
    background: var(--adm-bg) !important;
    color: var(--adm-text) !important;
  }

  .dg-adm-aside {
    background: var(--adm-surface) !important;
    border-right: 1px solid var(--adm-border) !important;
    padding: 16px 12px !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    gap: 20px !important;
  }

  .dg-adm-content {
    min-width: 0 !important;
    display: flex !important;
    flex-direction: column !important;
  }

  @media (min-width: 960px) {
    .dg-adm-aside {
      position: fixed !important;
      top: 112px !important;
      left: 0 !important;
      width: 248px !important;
      height: calc(100vh - 112px) !important;
      overflow-y: auto !important;
      z-index: 30 !important;
    }
    .dg-adm-content {
      margin-left: 248px !important;
      width: calc(100% - 248px) !important;
    }
    #dg-global-footer {
      margin-left: 248px !important;
      width: calc(100% - 248px) !important;
    }
  }

  .dg-adm-brand {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 6px 10px 14px !important;
    border-bottom: 1px solid var(--adm-border) !important;
  }
  .dg-adm-avatar {
    width: 28px !important; height: 28px !important;
    border-radius: 7px !important;
    background: #111827 !important; color: #ffffff !important;
    font-size: 11px !important; font-weight: 800 !important;
    display: flex !important; align-items: center !important; justify-content: center !important;
    flex-shrink: 0 !important;
  }
  .dg-adm-group-label {
    font-size: 10px !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.06em !important;
    color: var(--adm-muted) !important;
    padding: 12px 10px 4px !important;
  }
  .dg-adm-link {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 8px !important;
    padding: 7px 10px !important;
    border-radius: 8px !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    color: var(--adm-muted) !important;
    text-decoration: none !important;
    transition: background 0.12s ease, color 0.12s ease !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
  }
  .dg-adm-link:hover {
    background: var(--adm-hover) !important;
    color: var(--adm-text) !important;
  }
  .dg-adm-link.is-active {
    background: var(--adm-active-bg) !important;
    color: var(--adm-active-text) !important;
    font-weight: 600 !important;
  }
  .dg-adm-link-left {
    display: flex !important; align-items: center !important; gap: 9px !important; min-width: 0 !important;
  }
  .dg-adm-link svg { width: 15px !important; height: 15px !important; flex-shrink: 0 !important; opacity: 0.8 !important; }
  .dg-adm-badge {
    font-size: 11px !important;
    font-weight: 600 !important;
    padding: 1px 7px !important;
    border-radius: 999px !important;
    background: var(--adm-hover) !important;
    color: var(--adm-muted) !important;
  }
  .dg-adm-badge-alert { background: rgba(244, 63, 94, 0.14) !important; color: #e11d48 !important; }
  .dg-adm-badge-ok { background: rgba(16, 185, 129, 0.14) !important; color: #059669 !important; }

  .dg-adm-mode {
    display: grid !important;
    grid-template-columns: 1fr 1fr !important;
    gap: 4px !important;
    padding: 3px !important;
    border-radius: 8px !important;
    border: 1px solid var(--adm-border) !important;
    background: var(--adm-bg) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    text-align: center !important;
  }
  .dg-adm-mode span { padding: 4px 6px !important; border-radius: 6px !important; color: var(--adm-muted) !important; }
  .dg-adm-mode span.on { background: #fef3c7 !important; color: #92400e !important; }
  .dg-adm-mode span.on-live { background: #d1fae5 !important; color: #065f46 !important; }

  .dg-adm-topbar {
    display: flex !important;
    flex-wrap: wrap !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 12px !important;
    padding: 12px 24px !important;
    background: var(--adm-surface) !important;
    border-bottom: 1px solid var(--adm-border) !important;
  }
  .dg-adm-search {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    border: 1px solid var(--adm-border) !important;
    border-radius: 8px !important;
    padding: 5px 10px !important;
    background: var(--adm-bg) !important;
    width: 100% !important;
    max-width: 300px !important;
  }
  .dg-adm-search input {
    border: none !important;
    background: transparent !important;
    outline: none !important;
    font-size: 13px !important;
    color: var(--adm-text) !important;
    width: 100% !important;
    padding: 0 !important;
  }
  .dg-adm-kbd {
    font-size: 10px !important; font-family: monospace !important;
    padding: 1px 5px !important; border-radius: 4px !important;
    border: 1px solid var(--adm-border) !important; color: var(--adm-muted) !important;
  }
  .dg-adm-body {
    padding: 24px !important;
    max-width: 1200px !important;
    width: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 20px !important;
  }
  .dg-adm-card {
    background: var(--adm-surface) !important;
    border: 1px solid var(--adm-border) !important;
    border-radius: 12px !important;
    padding: 20px !important;
    box-shadow: none !important;
  }
  .dg-adm-kpi-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)) !important;
    gap: 12px !important;
  }
  .dg-adm-kpi {
    background: var(--adm-surface) !important;
    border: 1px solid var(--adm-border) !important;
    border-radius: 12px !important;
    padding: 16px 18px !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 6px !important;
  }
  .dg-adm-kpi-label { font-size: 12px !important; font-weight: 500 !important; color: var(--adm-muted) !important; }
  .dg-adm-kpi-val { font-size: 26px !important; font-weight: 700 !important; letter-spacing: -0.02em !important; color: var(--adm-text) !important; line-height: 1.1 !important; }
  .dg-adm-kpi-sub { font-size: 11px !important; color: var(--adm-muted) !important; }
  .dg-adm-btn {
    display: inline-flex !important; align-items: center !important; gap: 6px !important;
    padding: 6px 12px !important; border-radius: 7px !important;
    border: 1px solid var(--adm-border) !important;
    background: var(--adm-surface) !important; color: var(--adm-text) !important;
    font-size: 12px !important; font-weight: 600 !important;
    cursor: pointer !important; text-decoration: none !important;
  }
  .dg-adm-btn:hover { background: var(--adm-hover) !important; }
  .dg-adm-table { width: 100% !important; border-collapse: collapse !important; font-size: 13px !important; }
  .dg-adm-table th {
    text-align: left !important; font-size: 11px !important; font-weight: 600 !important;
    text-transform: uppercase !important; letter-spacing: 0.04em !important;
    color: var(--adm-muted) !important; padding: 10px 12px !important;
    border-bottom: 1px solid var(--adm-border) !important; background: transparent !important;
  }
  .dg-adm-table td {
    padding: 11px 12px !important; border-bottom: 1px solid var(--adm-border) !important;
    color: var(--adm-text) !important; vertical-align: middle !important;
  }
  .dg-adm-table tr:last-child td { border-bottom: none !important; }
</style>

<section class="dg-admin-root">
  <div class="dg-adm-shell">

    <!-- FIXED LEFT SIDEBAR -->
    <aside class="dg-adm-aside">
      <div>
        <div class="dg-adm-brand">
          <div class="dg-adm-avatar">DG</div>
          <div style="min-width:0;">
            <div style="font-size:13px;font-weight:700;color:var(--adm-text);line-height:1.2;">dginfotech.ai</div>
            <div style="font-size:11px;color:var(--adm-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($adminUser['email'], ENT_QUOTES, 'UTF-8') ?></div>
          </div>
        </div>

        <nav>
          <div class="dg-adm-group-label">Workspace</div>
          <a href="/admin?tab=overview" class="dg-adm-link">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/></svg>
              Overview
            </span>
          </a>
          <a href="/admin-subscriptions.php" class="dg-adm-link is-active">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
              Subscriptions
            </span>
            <span class="dg-adm-badge <?= $activeSubsCount > 0 ? 'dg-adm-badge-ok' : '' ?>"><?= number_format($activeSubsCount) ?></span>
          </a>
          <a href="/admin?tab=bugs" class="dg-adm-link">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
              AI Bug Inbox
            </span>
            <span class="dg-adm-badge <?= $openBugCount > 0 ? 'dg-adm-badge-alert' : '' ?>"><?= $openBugCount ?></span>
          </a>

          <div class="dg-adm-group-label">Intelligence</div>
          <a href="/admin?tab=queries" class="dg-adm-link">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
              Channel Queries
            </span>
            <span class="dg-adm-badge"><?= number_format($pageQueryCount) ?></span>
          </a>
          <a href="/admin?tab=guests" class="dg-adm-link">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
              Human Guests
            </span>
            <span class="dg-adm-badge"><?= number_format($uniqueGuestsToday) ?></span>
          </a>
          <a href="/admin?tab=users" class="dg-adm-link">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
              Members
            </span>
            <span class="dg-adm-badge"><?= number_format($totalUsers) ?></span>
          </a>
          <a href="/admin?tab=activity" class="dg-adm-link">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
              Activity Log
            </span>
            <span class="dg-adm-badge"><?= number_format($botHitsToday) ?></span>
          </a>
        </nav>
      </div>

      <div style="display:flex;flex-direction:column;gap:10px;padding-top:12px;border-top:1px solid var(--adm-border);">
        <div class="dg-adm-mode">
          <span class="<?= !$isLiveMode ? 'on' : '' ?>">Test mode</span>
          <span class="<?= $isLiveMode ? 'on-live' : '' ?>">Live mode</span>
        </div>
        <div style="font-size:11px;color:var(--adm-muted);text-align:center;">
          <a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" style="color:var(--adm-muted);text-decoration:none;"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a>
        </div>
      </div>
    </aside>

    <!-- RIGHT WORKSPACE -->
    <div class="dg-adm-content">
      <div class="dg-adm-topbar">
        <form method="GET" action="/admin" class="dg-adm-search">
          <input type="hidden" name="tab" value="activity">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--adm-muted);flex-shrink:0;"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
          <input id="dg-adm-search-input" type="text" name="visitor" placeholder="Search guests, emails, @handles...">
          <span class="dg-adm-kbd">/</span>
        </form>

        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <a href="/admin-subscriptions.php" class="dg-adm-btn">Refresh</a>
          <a href="/admin?tab=overview" class="dg-adm-btn">&larr; Overview</a>
        </div>
      </div>

      <div class="dg-adm-body">
        <div>
          <h1 style="font-size:22px;font-weight:700;margin:0;color:var(--adm-text);letter-spacing:-0.02em;">Subscriptions &amp; Usage</h1>
          <p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Dodo Payments buyers, plans, renewal dates, and credit transactions.</p>
        </div>

        <?php if ($dbError !== ''): ?>
          <div style="padding:10px 14px;border-radius:10px;border:1px solid rgba(244,63,94,0.35);background:rgba(244,63,94,0.08);color:#e11d48;font-size:12px;font-family:monospace;">
            <?= htmlspecialchars($dbError, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <div class="dg-adm-kpi-grid">
          <div class="dg-adm-kpi">
            <span class="dg-adm-kpi-label">Active Subscriptions</span>
            <span class="dg-adm-kpi-val" style="color:#059669;"><?= number_format($activeSubsCount) ?></span>
            <span class="dg-adm-kpi-sub"><?= count($subs) ?> total records</span>
          </div>
          <div class="dg-adm-kpi">
            <span class="dg-adm-kpi-label">Monthly Recurring (MRR)</span>
            <span class="dg-adm-kpi-val">$<?= number_format($mrrCents / 100, 2) ?></span>
            <span class="dg-adm-kpi-sub">Active plans pre-tax</span>
          </div>
          <div class="dg-adm-kpi">
            <span class="dg-adm-kpi-label">Credit Transactions</span>
            <span class="dg-adm-kpi-val"><?= count($txs) ?></span>
            <span class="dg-adm-kpi-sub">Latest 100 logged</span>
          </div>
        </div>

        <!-- Subscriptions Table -->
        <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
          <div style="padding:16px 20px;border-bottom:1px solid var(--adm-border);">
            <div style="font-size:14px;font-weight:600;color:var(--adm-text);">Dodo Payments Subscriptions</div>
            <div style="font-size:12px;color:var(--adm-muted);margin-top:2px;">Synced automatically from <code>webhook.php</code>.</div>
          </div>
          <table class="dg-adm-table">
            <thead>
              <tr>
                <th>Buyer</th>
                <th>Plan</th>
                <th>Amount</th>
                <th>Country</th>
                <th>Status</th>
                <th>Next Renewal</th>
                <th>Subscription ID</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($subs)): ?>
                <tr><td colspan="7" style="text-align:center;color:var(--adm-muted);padding:32px;">No subscriptions recorded yet. Replay a test event in Dodo Payments &rarr; Webhooks to populate this table.</td></tr>
              <?php else: foreach ($subs as $s): ?>
                <tr>
                  <td>
                    <div style="font-weight:600;"><?= htmlspecialchars($s['customer_name'] ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                    <div style="font-size:12px;color:var(--adm-muted);"><?= htmlspecialchars($s['customer_email'], ENT_QUOTES, 'UTF-8') ?></div>
                  </td>
                  <td style="text-transform:uppercase;font-weight:600;font-size:12px;color:var(--adm-active-text);">
                    <?= htmlspecialchars($s['plan_name'], ENT_QUOTES, 'UTF-8') ?> (<?= (int)$s['credits_per_cycle'] ?> cr)
                  </td>
                  <td style="font-weight:600;white-space:nowrap;">
                    <?= htmlspecialchars($s['currency'], ENT_QUOTES, 'UTF-8') ?> <?= number_format($s['amount_cents'] / 100, 2) ?>
                  </td>
                  <td><?= htmlspecialchars($s['billing_country'] ?: '—', ENT_QUOTES, 'UTF-8') ?></td>
                  <td>
                    <span class="dg-adm-badge <?= ($s['status'] ?? '') === 'active' ? 'dg-adm-badge-ok' : 'dg-adm-badge-alert' ?>">
                      <?= htmlspecialchars($s['status'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                  </td>
                  <td style="white-space:nowrap;font-size:12px;color:var(--adm-muted);">
                    <?= $s['next_billing_date'] ? htmlspecialchars(date('M j, Y', strtotime($s['next_billing_date'])), ENT_QUOTES, 'UTF-8') : '—' ?>
                  </td>
                  <td style="font-family:monospace;font-size:11px;color:var(--adm-muted);white-space:nowrap;">
                    <?= htmlspecialchars($s['subscription_id'] ?: '—', ENT_QUOTES, 'UTF-8') ?>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>

        <!-- Credit Usage Log -->
        <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
          <div style="padding:16px 20px;border-bottom:1px solid var(--adm-border);">
            <div style="font-size:14px;font-weight:600;color:var(--adm-text);">Recent Credit Transactions &amp; Usage</div>
            <div style="font-size:12px;color:var(--adm-muted);margin-top:2px;">Latest 100 credit grants and audit deductions.</div>
          </div>
          <table class="dg-adm-table">
            <thead>
              <tr>
                <th>User ID</th>
                <th>Action</th>
                <th>Delta</th>
                <th>Balance After</th>
                <th>Note</th>
                <th>Date</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($txs)): ?>
                <tr><td colspan="6" style="text-align:center;color:var(--adm-muted);padding:32px;">No credit transactions yet.</td></tr>
              <?php else: foreach ($txs as $t): ?>
                <tr>
                  <td><?= (int)$t['user_id'] ?></td>
                  <td style="font-family:monospace;font-size:12px;"><?= htmlspecialchars($t['action_key'], ENT_QUOTES, 'UTF-8') ?></td>
                  <td style="font-weight:600;color:<?= (int)$t['credits_delta'] >= 0 ? '#059669' : '#e11d48' ?>;"><?= (int)$t['credits_delta'] ?></td>
                  <td style="font-weight:600;"><?= (int)$t['balance_after'] ?></td>
                  <td style="font-size:12px;color:var(--adm-muted);"><?= htmlspecialchars($t['note'] ?: '', ENT_QUOTES, 'UTF-8') ?></td>
                  <td style="font-family:monospace;font-size:12px;color:var(--adm-muted);white-space:nowrap;"><?= htmlspecialchars($t['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>

<script>
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
      var s = document.getElementById('dg-adm-search-input');
      if (s) { e.preventDefault(); s.focus(); }
    }
  });
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
