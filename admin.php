<?php
// admin.php — Dodo-Style Split Admin AI Command Center (Left Sidebar + Tabbed Right Workspace)
require_once __DIR__ . '/activity-logger.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$adminUser    = requireAdmin();
$pdo          = getDB();
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';

$flashMsg     = '';
$adminDbError = '';
$bugStoreFile = __DIR__ . '/cache/bug_reports.json';
$capturedBugs = [];

try {
    ensureAdminSchema($pdo);
    backfillMissingGeoLocations($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $adminAction = (string)($_POST['admin_action'] ?? '');
        if ($adminAction === 'toggle_role' && !empty($_POST['target_user_id'])) {
            $targetId = (int)$_POST['target_user_id'];
            if ($targetId !== (int)$adminUser['id']) {
                $newRole = (($_POST['new_role'] ?? 'user') === 'admin') ? 'admin' : 'user';
                $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$newRole, $targetId]);
                $flashMsg = "Updated user #{$targetId} role to {$newRole}.";
            }
        } elseif ($adminAction === 'purge_old_logs') {
            $pdo->exec('DELETE FROM user_activity_logs WHERE created_at < (NOW() - INTERVAL 30 DAY)');
            $flashMsg = 'Cleared activity logs older than 30 days.';
        } elseif ($adminAction === 'purge_bot_logs') {
            $pdo->exec("DELETE FROM user_activity_logs WHERE visitor_type = 'bot'");
            $flashMsg = 'Purged all crawler & server bot logs.';
        } elseif ($adminAction === 'resolve_bug' && !empty($_POST['bug_id'])) {
            $bId = (string)$_POST['bug_id'];
            if (file_exists($bugStoreFile)) {
                $list = json_decode((string)@file_get_contents($bugStoreFile), true);
                if (is_array($list)) {
                    foreach ($list as &$item) {
                        if (($item['id'] ?? '') === $bId) {
                            $item['status'] = 'resolved';
                        }
                    }
                    unset($item);
                    @file_put_contents($bugStoreFile, json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
                    $flashMsg = "Marked {$bId} as resolved.";
                }
            }
        } elseif ($adminAction === 'clear_resolved_bugs') {
            if (file_exists($bugStoreFile)) {
                $list = json_decode((string)@file_get_contents($bugStoreFile), true);
                if (is_array($list)) {
                    $openOnly = array_values(array_filter($list, static fn($r): bool => (($r['status'] ?? 'open') !== 'resolved')));
                    @file_put_contents($bugStoreFile, json_encode($openOnly, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
                    $flashMsg = 'Cleared resolved bugs.';
                }
            }
        }
    }
} catch (Throwable $e) {
    $adminDbError = $e->getMessage();
}

if (file_exists($bugStoreFile)) {
    $rawBugs = json_decode((string)@file_get_contents($bugStoreFile), true);
    if (is_array($rawBugs)) {
        $capturedBugs = $rawBugs;
    }
}
$openBugCount = count(array_filter($capturedBugs, static fn($b): bool => (($b['status'] ?? 'open') === 'open')));

// Active sidebar tab
$allowedTabs = ['overview', 'bugs', 'queries', 'guests', 'users', 'activity'];
$activeTab   = strtolower(trim((string)($_GET['tab'] ?? 'overview')));
if (!in_array($activeTab, $allowedTabs, true)) {
    $activeTab = 'overview';
}

// Auto-switch to activity tab if a filter is present
$filterVisitor = trim((string)($_GET['visitor'] ?? $_GET['user'] ?? ''));
$filterScope   = trim((string)($_GET['scope'] ?? ''));
$filterType    = trim((string)($_GET['type'] ?? ''));
$filterPage    = trim((string)($_GET['page'] ?? ''));
if (!isset($_GET['tab']) && ($filterVisitor !== '' || $filterScope !== '' || $filterType !== '' || $filterPage !== '')) {
    $activeTab = 'activity';
}

// KPI & Data defaults
$totalUsers         = 0;
$uniqueGuestsToday  = 0;
$uniqueGuestsTotal  = 0;
$botHitsToday       = 0;
$errorsToday        = 0;
$activeSubsCount    = 0;
$guestProfiles      = [];
$usersReport        = [];
$topLocations       = [];
$pageQueryBreakdown = [];
$activityLogs       = [];

try {
    $totalUsers        = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $uniqueGuestsToday = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_uid) FROM user_activity_logs WHERE visitor_type = 'guest' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $uniqueGuestsTotal = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_uid) FROM user_activity_logs WHERE visitor_type = 'guest'")->fetchColumn();
    $botHitsToday      = (int)$pdo->query("SELECT COUNT(*) FROM user_activity_logs WHERE visitor_type = 'bot' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $errorsToday       = (int)$pdo->query("SELECT COUNT(*) FROM user_activity_logs WHERE (action_type LIKE '%error%' OR action_type LIKE 'http_%' OR action_type IN ('horizontal_overflow', 'tight_line_height', 'broken_image', 'promise_rejection')) AND DATE(created_at) = CURDATE()")->fetchColumn();

    try {
        $activeSubsCount = (int)$pdo->query("SELECT COUNT(*) FROM dodo_subscriptions WHERE status = 'active'")->fetchColumn();
    } catch (Throwable $e) {
        $activeSubsCount = 0;
    }

    $guestProfiles = $pdo->query("
        SELECT
            visitor_uid,
            MAX(city_name) AS city_name,
            MAX(region_name) AS region_name,
            MAX(country_name) AS country_name,
            MAX(country_code) AS country_code,
            MAX(isp_name) AS isp_name,
            MAX(device_info) AS device_info,
            MAX(ip_address) AS ip_address,
            COUNT(*) AS event_count,
            SUM(CASE WHEN action_type IN ('channel_audit', 'tool_query', 'compare_query', 'domain_check') OR action_detail LIKE 'Queried:%' THEN 1 ELSE 0 END) AS audit_count,
            MAX(created_at) AS last_seen_at
        FROM user_activity_logs
        WHERE visitor_type = 'guest' AND visitor_uid != ''
        GROUP BY visitor_uid
        ORDER BY last_seen_at DESC
        LIMIT 60
    ")->fetchAll(PDO::FETCH_ASSOC);

    $pageQueryBreakdown = $pdo->query("
        SELECT
            page_path,
            action_detail,
            COUNT(*) AS query_count,
            COUNT(DISTINCT COALESCE(NULLIF(user_email, ''), visitor_uid)) AS unique_users,
            MAX(created_at) AS last_queried_at
        FROM user_activity_logs
        WHERE visitor_type <> 'bot'
          AND (
              action_type IN ('channel_audit', 'tool_query', 'compare_query', 'domain_check')
              OR action_detail LIKE 'Queried:%'
          )
          AND action_detail <> ''
        GROUP BY page_path, action_detail
        ORDER BY last_queried_at DESC
        LIMIT 50
    ")->fetchAll(PDO::FETCH_ASSOC);

    $usersReport = $pdo->query("
        SELECT
            u.id,
            u.full_name,
            u.email,
            u.role,
            u.last_login_at,
            u.created_at,
            COUNT(l.id) AS total_actions,
            SUM(CASE WHEN l.action_type LIKE 'login_%' OR l.action_type LIKE 'signup_%' THEN 1 ELSE 0 END) AS login_count,
            MAX(CONCAT_WS(', ', NULLIF(l.city_name, ''), NULLIF(l.country_name, ''))) AS last_location
        FROM users u
        LEFT JOIN user_activity_logs l ON l.user_id = u.id
        GROUP BY u.id
        ORDER BY COALESCE(u.last_login_at, u.created_at) DESC
        LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);

    $topLocations = $pdo->query("
        SELECT
            COALESCE(NULLIF(city_name, ''), 'Unknown City') AS city_name,
            COALESCE(NULLIF(region_name, ''), '') AS region_name,
            COALESCE(NULLIF(country_name, ''), 'Unknown') AS country_name,
            COALESCE(NULLIF(country_code, ''), 'UN') AS country_code,
            COUNT(DISTINCT visitor_uid) AS unique_visitors,
            COUNT(*) AS total_hits
        FROM user_activity_logs
        WHERE visitor_type <> 'bot'
        GROUP BY city_name, region_name, country_name, country_code
        ORDER BY unique_visitors DESC, total_hits DESC
        LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);

    $whereClauses = [];
    $params = [];
    if ($filterVisitor !== '') {
        $whereClauses[] = '(visitor_uid LIKE ? OR user_email LIKE ? OR user_name LIKE ? OR city_name LIKE ? OR country_name LIKE ? OR action_detail LIKE ? OR page_path LIKE ?)';
        $likeVal = '%' . $filterVisitor . '%';
        for ($i = 0; $i < 7; $i++) $params[] = $likeVal;
    }
    if ($filterPage !== '') {
        $whereClauses[] = 'page_path = ?';
        $params[] = $filterPage;
    }
    if ($filterScope === 'guest') {
        $whereClauses[] = "visitor_type = 'guest'";
    } elseif ($filterScope === 'member') {
        $whereClauses[] = "visitor_type IN ('member', 'admin')";
    } elseif ($filterScope === 'bot') {
        $whereClauses[] = "visitor_type = 'bot'";
    } elseif ($filterScope === 'errors') {
        $whereClauses[] = "(action_type LIKE '%error%' OR action_type LIKE 'http_%' OR action_type IN ('horizontal_overflow', 'tight_line_height', 'broken_image', 'promise_rejection'))";
    }
    if ($filterType !== '') {
        $whereClauses[] = 'action_type = ?';
        $params[] = $filterType;
    }
    $whereSql = $whereClauses ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

    $logStmt = $pdo->prepare("
        SELECT id, visitor_uid, visitor_type, user_id, user_email, user_name,
               action_type, page_path, action_detail,
               country_code, country_name, region_name, city_name, isp_name,
               device_info, referrer_url, ip_address, context_json, created_at
        FROM user_activity_logs
        {$whereSql}
        ORDER BY id DESC
        LIMIT 250
    ");
    $logStmt->execute($params);
    $activityLogs = $logStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $adminDbError = $adminDbError !== '' ? ($adminDbError . ' | ' . $e->getMessage()) : $e->getMessage();
}

function dgAdminNavClass(bool $active): string {
    return $active
        ? 'flex items-center justify-between gap-2 w-full px-3.5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs sm:text-sm font-bold shadow-sm transition'
        : 'flex items-center justify-between gap-2 w-full px-3.5 py-2.5 rounded-xl text-slate-300 hover:bg-slate-800/80 hover:text-white text-xs sm:text-sm font-semibold transition';
}

$pageTitle = 'Admin AI Command Center | dginfotech.ai';
$pageDescription = 'Split-layout admin panel for subscriptions, AI bug telemetry, visitor intelligence, and user management.';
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

    <!-- LEFT SIDEBAR (Dodo-Style Navigation) -->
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
        <a href="/admin?tab=overview" class="<?= dgAdminNavClass($activeTab === 'overview') ?>">
          <span>Overview</span>
        </a>
        <a href="/admin-subscriptions.php" class="<?= dgAdminNavClass(false) ?>">
          <span>Subscriptions &amp; Usage</span>
          <span class="px-2 py-0.5 rounded-full bg-emerald-500/20 text-emerald-300 text-[10px] font-bold"><?= number_format($activeSubsCount) ?></span>
        </a>
        <a href="/admin?tab=bugs" class="<?= dgAdminNavClass($activeTab === 'bugs') ?>">
          <span>AI Bug Inbox</span>
          <span class="px-2 py-0.5 rounded-full <?= $openBugCount > 0 ? 'bg-rose-500/20 text-rose-300' : 'bg-slate-800 text-slate-400' ?> text-[10px] font-bold"><?= $openBugCount ?></span>
        </a>

        <p class="px-3 pt-4 text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Intelligence</p>
        <a href="/admin?tab=queries" class="<?= dgAdminNavClass($activeTab === 'queries') ?>">
          <span>Channel Queries</span>
          <span class="text-[10px] opacity-75"><?= count($pageQueryBreakdown) ?></span>
        </a>
        <a href="/admin?tab=guests" class="<?= dgAdminNavClass($activeTab === 'guests') ?>">
          <span>Human Guests</span>
          <span class="text-[10px] opacity-75"><?= number_format($uniqueGuestsToday) ?></span>
        </a>
        <a href="/admin?tab=users" class="<?= dgAdminNavClass($activeTab === 'users') ?>">
          <span>Registered Users</span>
          <span class="text-[10px] opacity-75"><?= number_format($totalUsers) ?></span>
        </a>
        <a href="/admin?tab=activity" class="<?= dgAdminNavClass($activeTab === 'activity') ?>">
          <span>Live Activity Log</span>
          <span class="text-[10px] opacity-75"><?= number_format($botHitsToday) ?> bots</span>
        </a>
      </nav>

      <div class="pt-3 border-t border-slate-800/80 space-y-2">
        <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-500">Maintenance</p>
        <a href="/admin?tab=<?= urlencode($activeTab) ?>" class="block w-full text-center px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold transition">
          Refresh Feed
        </a>
        <form method="POST" action="/admin?tab=<?= urlencode($activeTab) ?>" onsubmit="return confirm('Purge all crawler & bot logs?');">
          <input type="hidden" name="admin_action" value="purge_bot_logs">
          <button type="submit" class="w-full px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium transition cursor-pointer">
            Purge Bots
          </button>
        </form>
        <form method="POST" action="/admin?tab=<?= urlencode($activeTab) ?>" onsubmit="return confirm('Delete activity logs older than 30 days?');">
          <input type="hidden" name="admin_action" value="purge_old_logs">
          <button type="submit" class="w-full px-3 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium transition cursor-pointer">
            Purge &gt;30d Logs
          </button>
        </form>
        <p class="px-2 pt-2 text-[10px] text-slate-500 text-center">
          Support: <a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" class="text-indigo-400 hover:underline"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a>
        </p>
      </div>
    </aside>

    <!-- RIGHT MAIN WORKSPACE -->
    <div class="dg-admin-main space-y-6">
      <?php if ($flashMsg !== ''): ?>
        <div class="rounded-2xl bg-emerald-500/15 border border-emerald-500/40 px-4 py-3 text-sm text-emerald-300 font-medium">
          <?= htmlspecialchars($flashMsg, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <?php if ($adminDbError !== ''): ?>
        <div class="rounded-2xl bg-rose-500/15 border border-rose-500/40 px-4 py-3 text-sm text-rose-300 font-mono">
          Admin Notice: <?= htmlspecialchars($adminDbError, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <?php if ($activeTab === 'overview'): ?>
        <!-- OVERVIEW TAB -->
        <div class="space-y-6">
          <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white">Overview</h1>
            <p class="text-xs sm:text-sm text-slate-400 mt-1">Real-time health of dginfotech.ai across traffic, subscriptions, and AI telemetry.</p>
          </div>

          <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Active Subscriptions</p>
              <p class="text-2xl sm:text-3xl font-extrabold text-emerald-400 mt-1"><?= number_format($activeSubsCount) ?></p>
              <a href="/admin-subscriptions.php" class="text-xs text-indigo-400 hover:underline mt-1 inline-block">Manage CRM &rarr;</a>
            </div>
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Human Guests Today</p>
              <p class="text-2xl sm:text-3xl font-extrabold text-cyan-400 mt-1"><?= number_format($uniqueGuestsToday) ?></p>
              <p class="text-xs text-slate-400 mt-1"><?= number_format($uniqueGuestsTotal) ?> all-time</p>
            </div>
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Registered Members</p>
              <p class="text-2xl sm:text-3xl font-extrabold text-indigo-400 mt-1"><?= number_format($totalUsers) ?></p>
              <a href="/admin?tab=users" class="text-xs text-indigo-400 hover:underline mt-1 inline-block">View members &rarr;</a>
            </div>
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Open AI Bugs</p>
              <p class="text-2xl sm:text-3xl font-extrabold <?= $openBugCount > 0 ? 'text-rose-400' : 'text-emerald-400' ?> mt-1"><?= $openBugCount ?></p>
              <a href="/admin?tab=bugs" class="text-xs text-indigo-400 hover:underline mt-1 inline-block">Open inbox &rarr;</a>
            </div>
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Crawlers &amp; Bots Today</p>
              <p class="text-2xl sm:text-3xl font-extrabold text-purple-400 mt-1"><?= number_format($botHitsToday) ?></p>
              <a href="/admin?tab=activity&scope=bot" class="text-xs text-indigo-400 hover:underline mt-1 inline-block">Inspect bots &rarr;</a>
            </div>
            <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Errors Today</p>
              <p class="text-2xl sm:text-3xl font-extrabold <?= $errorsToday > 0 ? 'text-rose-400' : 'text-emerald-400' ?> mt-1"><?= number_format($errorsToday) ?></p>
              <a href="/admin?tab=activity&scope=errors" class="text-xs text-indigo-400 hover:underline mt-1 inline-block">Inspect errors &rarr;</a>
            </div>
          </div>

          <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl">
            <h2 class="text-lg font-bold text-white mb-3">Human Visitor Locations (City &amp; Country)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
              <?php foreach ($topLocations as $loc):
                $placeLabel = trim($loc['city_name'] . ($loc['region_name'] !== '' ? ', ' . $loc['region_name'] : ''));
              ?>
                <a href="/admin?tab=activity&visitor=<?= urlencode((string)$loc['city_name']) ?>" class="rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-indigo-500/40 p-4 transition block">
                  <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-400"><?= htmlspecialchars($loc['country_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="px-2 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-slate-300"><?= htmlspecialchars($loc['country_code'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <p class="text-base font-extrabold text-white mt-1 truncate"><?= htmlspecialchars($placeLabel, ENT_QUOTES, 'UTF-8') ?></p>
                  <p class="text-xs text-slate-400 mt-1">
                    <strong class="text-slate-200"><?= number_format((int)$loc['unique_visitors']) ?></strong> unique &bull; <?= number_format((int)$loc['total_hits']) ?> hits
                  </p>
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

      <?php elseif ($activeTab === 'bugs'): ?>
        <!-- AI BUG INBOX TAB -->
        <div class="rounded-3xl bg-slate-900/80 border border-rose-500/30 p-6 shadow-xl space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1 class="text-xl sm:text-2xl font-extrabold text-white">AI Bug Inbox &amp; Fix Generator</h1>
              <p class="text-xs text-slate-400">Automatically captures layout overflows, tight heading line-heights, broken images, and JS errors.</p>
            </div>
            <form method="POST" action="/admin?tab=bugs">
              <input type="hidden" name="admin_action" value="clear_resolved_bugs">
              <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-semibold transition cursor-pointer">
                Clear Resolved
              </button>
            </form>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
              <thead>
                <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
                  <th class="py-2.5 pr-3">Bug &amp; Type</th>
                  <th class="py-2.5 px-3">Page / Lang / Theme</th>
                  <th class="py-2.5 px-3">Issue Detail</th>
                  <th class="py-2.5 px-3">Hits</th>
                  <th class="py-2.5 pl-3 text-right">AI Fix &amp; Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <?php if (empty($capturedBugs)): ?>
                  <tr><td colspan="5" class="py-8 text-center text-slate-400">No display or runtime bugs captured yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($capturedBugs as $bug):
                    $bId = (string)($bug['id'] ?? '');
                    $bStatus = (string)($bug['status'] ?? 'open');
                    $bFixJson = htmlspecialchars(json_encode($bug['ai_fix'] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'null', ENT_QUOTES, 'UTF-8');
                  ?>
                    <tr class="hover:bg-slate-800/30 transition">
                      <td class="py-3 pr-3 whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded bg-rose-500/15 border border-rose-500/30 text-rose-300 font-mono text-xs font-bold">
                          <?= htmlspecialchars((string)($bug['type'] ?? 'display_bug'), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <div class="text-[11px] font-mono text-slate-400 mt-1"><?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td class="py-3 px-3 text-xs">
                        <div class="font-mono font-bold text-indigo-300"><?= htmlspecialchars((string)($bug['page'] ?? '/'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-slate-400 mt-0.5">Lang: <strong><?= htmlspecialchars((string)($bug['lang'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?></strong> &bull; <?= htmlspecialchars((string)($bug['theme'] ?? 'dark'), ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td class="py-3 px-3 text-xs text-slate-200 max-w-md"><?= htmlspecialchars((string)($bug['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="py-3 px-3 font-bold text-amber-300 whitespace-nowrap"><?= (int)($bug['hits'] ?? 1) ?>x</td>
                      <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                        <button type="button" data-bug-id="<?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?>" data-existing-fix="<?= $bFixJson ?>" onclick="generateOrViewAiFix(this)" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold cursor-pointer">
                          <?= !empty($bug['ai_fix']) ? 'View AI Fix' : 'Generate AI Fix' ?>
                        </button>
                        <?php if ($bStatus !== 'resolved'): ?>
                          <form method="POST" action="/admin?tab=bugs" class="inline">
                            <input type="hidden" name="admin_action" value="resolve_bug">
                            <input type="hidden" name="bug_id" value="<?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-300 text-xs font-medium cursor-pointer">Resolve</button>
                          </form>
                        <?php else: ?>
                          <span class="px-2 py-1 rounded bg-emerald-500/15 text-emerald-300 text-[11px] font-semibold">Resolved</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'queries'): ?>
        <!-- CHANNEL QUERIES TAB -->
        <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
          <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-white">Channel &amp; Tool Queries</h1>
            <p class="text-xs text-slate-400">Tracks every <code>@handle</code>, comparison pair, and domain queried across the platform.</p>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
              <thead>
                <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
                  <th class="py-3 pr-3">Page / Tool Route</th>
                  <th class="py-3 px-3">Queried Detail</th>
                  <th class="py-3 px-3">Queries</th>
                  <th class="py-3 px-3">Unique Users</th>
                  <th class="py-3 px-3">Last Queried</th>
                  <th class="py-3 pl-3 text-right">Inspect</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <?php if (empty($pageQueryBreakdown)): ?>
                  <tr><td colspan="6" class="py-8 text-center text-slate-400">No channel or tool queries recorded yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($pageQueryBreakdown as $pq): ?>
                    <tr class="hover:bg-slate-800/30 transition">
                      <td class="py-3 pr-3 whitespace-nowrap">
                        <a href="/admin?tab=activity&page=<?= urlencode((string)$pq['page_path']) ?>" class="px-2.5 py-1 rounded-lg bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 font-mono text-xs font-bold">
                          <?= htmlspecialchars((string)$pq['page_path'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                      </td>
                      <td class="py-3 px-3 font-semibold text-white"><?= htmlspecialchars((string)$pq['action_detail'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="py-3 px-3 font-bold text-emerald-400"><?= number_format((int)$pq['query_count']) ?></td>
                      <td class="py-3 px-3 text-slate-300"><?= number_format((int)$pq['unique_users']) ?></td>
                      <td class="py-3 px-3 text-xs text-slate-300 font-mono whitespace-nowrap"><?= htmlspecialchars((string)$pq['last_queried_at'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="py-3 pl-3 text-right whitespace-nowrap">
                        <a href="/admin?tab=activity&visitor=<?= urlencode((string)$pq['action_detail']) ?>" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">View Logs</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'guests'): ?>
        <!-- HUMAN GUESTS TAB -->
        <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
          <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-white">Human Guest Visitors</h1>
            <p class="text-xs text-slate-400">Unique <code>GUEST-XXXXXXXX</code> profiles with bots filtered out.</p>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
              <thead>
                <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
                  <th class="py-3 pr-3">Guest ID</th>
                  <th class="py-3 px-3">Location &amp; ISP</th>
                  <th class="py-3 px-3">Device</th>
                  <th class="py-3 px-3">Events</th>
                  <th class="py-3 px-3">Last Active</th>
                  <th class="py-3 pl-3 text-right">Journey</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <?php if (empty($guestProfiles)): ?>
                  <tr><td colspan="6" class="py-8 text-center text-slate-400">No human guest visits recorded yet.</td></tr>
                <?php else: ?>
                  <?php foreach ($guestProfiles as $g):
                    $geoLine = trim(implode(', ', array_filter([$g['city_name'], $g['region_name'], $g['country_name']])));
                  ?>
                    <tr class="hover:bg-slate-800/30 transition">
                      <td class="py-3 pr-3 whitespace-nowrap">
                        <span class="px-2.5 py-1 rounded-lg bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 font-mono text-xs font-bold">
                          <?= htmlspecialchars((string)$g['visitor_uid'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <div class="text-[11px] font-mono text-slate-400 mt-1"><?= htmlspecialchars((string)$g['ip_address'], ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td class="py-3 px-3">
                        <div class="font-semibold text-white"><?= htmlspecialchars($geoLine !== '' ? $geoLine : 'Unknown', ENT_QUOTES, 'UTF-8') ?></div>
                        <?php if (!empty($g['isp_name'])): ?>
                          <div class="text-[11px] text-slate-400 truncate max-w-[210px]"><?= htmlspecialchars((string)$g['isp_name'], ENT_QUOTES, 'UTF-8') ?></div>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-3 text-xs text-slate-300"><?= htmlspecialchars((string)$g['device_info'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="py-3 px-3 whitespace-nowrap">
                        <span class="font-bold text-indigo-400"><?= (int)$g['event_count'] ?></span>
                        <?php if ((int)$g['audit_count'] > 0): ?>
                          <span class="ml-1.5 px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300 text-[11px] font-semibold"><?= (int)$g['audit_count'] ?> q</span>
                        <?php endif; ?>
                      </td>
                      <td class="py-3 px-3 text-xs text-slate-300 font-mono whitespace-nowrap"><?= htmlspecialchars((string)$g['last_seen_at'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="py-3 pl-3 text-right whitespace-nowrap">
                        <a href="/admin?tab=activity&visitor=<?= urlencode((string)$g['visitor_uid']) ?>" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Inspect</a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php elseif ($activeTab === 'users'): ?>
        <!-- REGISTERED USERS TAB -->
        <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
          <div>
            <h1 class="text-xl sm:text-2xl font-extrabold text-white">Registered Users &amp; Roles</h1>
            <p class="text-xs text-slate-400">Authenticated accounts, login counts, and admin permissions.</p>
          </div>
          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
              <thead>
                <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
                  <th class="py-3 pr-4">User</th>
                  <th class="py-3 px-3">Role</th>
                  <th class="py-3 px-3">Logins</th>
                  <th class="py-3 px-3">Actions</th>
                  <th class="py-3 px-3">Last Location</th>
                  <th class="py-3 px-3">Last Login</th>
                  <th class="py-3 pl-3 text-right">Manage</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <?php foreach ($usersReport as $uRow): ?>
                  <tr class="hover:bg-slate-800/30 transition">
                    <td class="py-3 pr-4">
                      <div class="font-bold text-white"><?= htmlspecialchars($uRow['full_name'], ENT_QUOTES, 'UTF-8') ?></div>
                      <div class="text-xs text-slate-400"><?= htmlspecialchars($uRow['email'], ENT_QUOTES, 'UTF-8') ?></div>
                    </td>
                    <td class="py-3 px-3">
                      <?php if (($uRow['role'] ?? 'user') === 'admin'): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-bold">ADMIN</span>
                      <?php else: ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-800 text-slate-300 text-xs font-medium">Member</span>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-3 font-semibold text-slate-200"><?= (int)$uRow['login_count'] ?></td>
                    <td class="py-3 px-3 font-semibold text-indigo-400"><?= (int)$uRow['total_actions'] ?></td>
                    <td class="py-3 px-3 text-xs text-slate-300"><?= htmlspecialchars((string)($uRow['last_location'] ?: '—'), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="py-3 px-3 text-xs text-slate-300 font-mono whitespace-nowrap"><?= htmlspecialchars((string)($uRow['last_login_at'] ?: $uRow['created_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="py-3 pl-3 text-right whitespace-nowrap space-x-2">
                      <a href="/admin?tab=activity&visitor=<?= urlencode((string)$uRow['email']) ?>" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-xs font-semibold">Activity</a>
                      <?php if ((int)$uRow['id'] !== (int)$adminUser['id']): ?>
                        <form method="POST" action="/admin?tab=users" class="inline">
                          <input type="hidden" name="admin_action" value="toggle_role">
                          <input type="hidden" name="target_user_id" value="<?= (int)$uRow['id'] ?>">
                          <input type="hidden" name="new_role" value="<?= ($uRow['role'] ?? 'user') === 'admin' ? 'user' : 'admin' ?>">
                          <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium cursor-pointer">
                            <?= ($uRow['role'] ?? 'user') === 'admin' ? 'Demote' : 'Make Admin' ?>
                          </button>
                        </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php else: ?>
        <!-- LIVE ACTIVITY LOG TAB -->
        <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h1 class="text-xl sm:text-2xl font-extrabold text-white">Live Activity Stream</h1>
              <p class="text-xs text-slate-400">Latest 250 visitor, query, error, and bot events.</p>
            </div>
            <form method="GET" action="/admin" class="flex flex-wrap items-center gap-2">
              <input type="hidden" name="tab" value="activity">
              <input type="text" name="visitor" value="<?= htmlspecialchars($filterVisitor, ENT_QUOTES, 'UTF-8') ?>" placeholder="Guest ID, city, email..." class="rounded-xl bg-slate-950 border border-slate-700 px-3 py-1.5 text-xs text-white placeholder-slate-500 outline-none focus:border-indigo-500">
              <select name="scope" class="rounded-xl bg-slate-950 border border-slate-700 px-3 py-1.5 text-xs text-white outline-none focus:border-indigo-500">
                <option value="">All Traffic</option>
                <option value="guest" <?= $filterScope === 'guest' ? 'selected' : '' ?>>Human Guests</option>
                <option value="member" <?= $filterScope === 'member' ? 'selected' : '' ?>>Members</option>
                <option value="bot" <?= $filterScope === 'bot' ? 'selected' : '' ?>>Bots</option>
                <option value="errors" <?= $filterScope === 'errors' ? 'selected' : '' ?>>Errors</option>
              </select>
              <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold cursor-pointer">Filter</button>
              <?php if ($filterVisitor !== '' || $filterScope !== '' || $filterType !== '' || $filterPage !== ''): ?>
                <a href="/admin?tab=activity" class="px-3 py-1.5 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Reset</a>
              <?php endif; ?>
            </form>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
              <thead>
                <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
                  <th class="py-2.5 pr-3">Time</th>
                  <th class="py-2.5 px-3">Visitor</th>
                  <th class="py-2.5 px-3">Location &amp; Device</th>
                  <th class="py-2.5 px-3">Action</th>
                  <th class="py-2.5 px-3">Detail</th>
                  <th class="py-2.5 pl-3 text-right">JSON</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-800/70">
                <?php if (empty($activityLogs)): ?>
                  <tr><td colspan="6" class="py-8 text-center text-slate-400">No matching activity records found.</td></tr>
                <?php else: ?>
                  <?php foreach ($activityLogs as $log):
                    $vType   = (string)($log['visitor_type'] ?? 'guest');
                    $actType = (string)$log['action_type'];
                    $isErr   = (strpos($actType, 'error') !== false || strpos($actType, 'http_') === 0 || in_array($actType, ['horizontal_overflow', 'tight_line_height', 'broken_image', 'promise_rejection'], true));
                    $locText = trim(implode(', ', array_filter([$log['city_name'] ?? '', $log['country_code'] ?? ''])));
                  ?>
                    <tr class="hover:bg-slate-800/30 transition">
                      <td class="py-2.5 pr-3 whitespace-nowrap text-slate-400 font-mono"><?= htmlspecialchars((string)$log['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="py-2.5 px-3 whitespace-nowrap">
                        <?php if ($vType === 'bot'): ?>
                          <span class="px-2 py-0.5 rounded bg-purple-500/15 text-purple-300 font-mono font-bold"><?= htmlspecialchars((string)($log['visitor_uid'] ?: 'BOT'), ENT_QUOTES, 'UTF-8') ?></span>
                        <?php elseif ($vType === 'guest'): ?>
                          <a href="/admin?tab=activity&visitor=<?= urlencode((string)$log['visitor_uid']) ?>" class="px-2 py-0.5 rounded bg-cyan-500/15 text-cyan-300 font-mono font-bold"><?= htmlspecialchars((string)($log['visitor_uid'] ?: 'GUEST'), ENT_QUOTES, 'UTF-8') ?></a>
                        <?php else: ?>
                          <span class="font-bold text-white"><?= htmlspecialchars((string)$log['user_name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                      </td>
                      <td class="py-2.5 px-3">
                        <div class="font-semibold text-slate-200"><?= htmlspecialchars($locText ?: 'Unknown', ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-[11px] text-slate-400"><?= htmlspecialchars((string)($log['device_info'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td class="py-2.5 px-3 whitespace-nowrap">
                        <span class="px-2 py-0.5 rounded-md <?= $isErr ? 'bg-rose-500/20 text-rose-300' : 'bg-indigo-500/15 text-indigo-300' ?> font-semibold"><?= htmlspecialchars($actType, ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="text-[11px] font-mono text-slate-400 mt-0.5"><?= htmlspecialchars((string)$log['page_path'], ENT_QUOTES, 'UTF-8') ?></div>
                      </td>
                      <td class="py-2.5 px-3 <?= $isErr ? 'text-rose-300' : 'text-slate-200' ?> max-w-xs truncate" title="<?= htmlspecialchars((string)$log['action_detail'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$log['action_detail'], ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="py-2.5 pl-3 text-right whitespace-nowrap">
                        <?php if (!empty($log['context_json'])): ?>
                          <button type="button" data-json-record="<?= htmlspecialchars((string)$log['context_json'], ENT_QUOTES, 'UTF-8') ?>" onclick="openJsonModal(this)" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-indigo-600 text-slate-200 font-mono text-[11px] font-semibold cursor-pointer">JSON</button>
                        <?php else: ?>
                          <span class="text-slate-500">—</span>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Modals -->
<div id="json-inspect-modal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) this.classList.add('hidden');">
  <div class="max-w-xl w-full rounded-2xl bg-slate-900 border border-slate-700 p-5 shadow-2xl space-y-3">
    <div class="flex items-center justify-between">
      <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-400">Structured Telemetry JSON</h3>
      <button type="button" onclick="document.getElementById('json-inspect-modal').classList.add('hidden')" class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 text-xs font-bold cursor-pointer">Close</button>
    </div>
    <pre id="json-inspect-body" class="rounded-xl bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-300 overflow-x-auto max-h-96"></pre>
  </div>
</div>

<div id="ai-fix-modal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) this.classList.add('hidden');">
  <div class="max-w-2xl w-full rounded-2xl bg-slate-900 border border-indigo-500/40 p-5 shadow-2xl space-y-3">
    <div class="flex items-center justify-between gap-2">
      <div>
        <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-400">AI Suggested Fix</h3>
        <p id="ai-fix-meta" class="text-xs text-slate-300 mt-0.5"></p>
      </div>
      <button type="button" onclick="document.getElementById('ai-fix-modal').classList.add('hidden')" class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 text-xs font-bold cursor-pointer">Close</button>
    </div>
    <p id="ai-fix-summary" class="text-xs sm:text-sm text-slate-200"></p>
    <pre id="ai-fix-code" class="rounded-xl bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-300 overflow-x-auto max-h-80"></pre>
  </div>
</div>

<script>
  function openJsonModal(btn) {
    var raw = btn.getAttribute('data-json-record') || '{}';
    try { raw = JSON.stringify(JSON.parse(raw), null, 2); } catch (e) {}
    document.getElementById('json-inspect-body').textContent = raw;
    document.getElementById('json-inspect-modal').classList.remove('hidden');
  }
  function showAiFixModal(bugId, fixObj) {
    document.getElementById('ai-fix-meta').textContent = bugId + (fixObj && fixObj.target_file ? (' • Target: ' + fixObj.target_file) : '');
    document.getElementById('ai-fix-summary').textContent = (fixObj && fixObj.summary) ? fixObj.summary : 'Suggested patch:';
    document.getElementById('ai-fix-code').textContent = (fixObj && fixObj.code_patch) ? fixObj.code_patch : '';
    document.getElementById('ai-fix-modal').classList.remove('hidden');
  }
  function generateOrViewAiFix(btn) {
    var bugId = btn.getAttribute('data-bug-id') || '';
    var existing = null;
    try { existing = JSON.parse(btn.getAttribute('data-existing-fix') || 'null'); } catch (e) {}
    if (existing && existing.code_patch) { showAiFixModal(bugId, existing); return; }
    var orig = btn.textContent;
    btn.disabled = true; btn.textContent = 'Generating...';
    fetch('/api.php?action=ai_bug_fix', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'bug_id=' + encodeURIComponent(bugId)
    })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        btn.disabled = false; btn.textContent = 'View AI Fix';
        if (d && d.ok && d.ai_fix) { btn.setAttribute('data-existing-fix', JSON.stringify(d.ai_fix)); showAiFixModal(bugId, d.ai_fix); }
        else alert((d && d.error) ? d.error : 'Could not generate fix.');
      })
      .catch(function () { btn.disabled = false; btn.textContent = orig; alert('Network error.'); });
  }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
