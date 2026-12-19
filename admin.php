<?php
// admin.php — Exclusive Admin Intelligence: Human Guests vs. Bots/Crawlers, AI Bug & Display Telemetry Inbox + Fix Generator, Per-Page Channel Query Tracking & Geolocation
require_once __DIR__ . '/activity-logger.php';

$adminUser = requireAdmin();
$pdo = getDB();

$flashMsg = '';
$adminDbError = '';
$bugStoreFile = __DIR__ . '/cache/bug_reports.json';
$capturedBugs = [];

try {
    ensureAdminSchema($pdo);
    backfillMissingGeoLocations($pdo);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $adminAction = (string)($_POST['admin_action'] ?? '');
        if ($adminAction === 'toggle_role' and !empty($_POST['target_user_id'])) {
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
        } elseif ($adminAction === 'resolve_bug' and !empty($_POST['bug_id'])) {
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

// Filter parameters
$filterVisitor = trim((string)($_GET['visitor'] ?? $_GET['user'] ?? ''));
$filterScope   = trim((string)($_GET['scope'] ?? '')); // '', 'guest', 'member', 'bot', 'errors'
$filterType    = trim((string)($_GET['type'] ?? ''));
$filterPage    = trim((string)($_GET['page'] ?? ''));

// Default safe values
$totalUsers = 0;
$uniqueGuestsToday = 0;
$uniqueGuestsTotal = 0;
$botHitsToday = 0;
$errorsToday = 0;
$guestProfiles = [];
$usersReport = [];
$topLocations = [];
$pageQueryBreakdown = [];
$activityLogs = [];

try {
    $totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $uniqueGuestsToday = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_uid) FROM user_activity_logs WHERE visitor_type = 'guest' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $uniqueGuestsTotal = (int)$pdo->query("SELECT COUNT(DISTINCT visitor_uid) FROM user_activity_logs WHERE visitor_type = 'guest'")->fetchColumn();
    $botHitsToday = (int)$pdo->query("SELECT COUNT(*) FROM user_activity_logs WHERE visitor_type = 'bot' AND DATE(created_at) = CURDATE()")->fetchColumn();
    $errorsToday = (int)$pdo->query("SELECT COUNT(*) FROM user_activity_logs WHERE (action_type LIKE '%error%' OR action_type LIKE 'http_%' OR action_type IN ('horizontal_overflow', 'tight_line_height', 'broken_image', 'promise_rejection')) AND DATE(created_at) = CURDATE()")->fetchColumn();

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
            MAX(referrer_url) AS referrer_url,
            COUNT(*) AS event_count,
            SUM(CASE WHEN action_type IN ('channel_audit', 'tool_query', 'compare_query', 'domain_check') OR action_detail LIKE 'Queried:%' THEN 1 ELSE 0 END) AS audit_count,
            MIN(created_at) AS first_seen_at,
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
        for ($i = 0; $i < 7; $i++) {
            $params[] = $likeVal;
        }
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

$pageTitle = 'Admin Command Center — Guests, AI Bug Fixes, Channel Queries & Bots | dginfotech.ai';
$pageDescription = 'Restricted admin analytics tracking human guests, display/runtime bugs with AI fixes, channel queries, bots, and geolocation.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-16 space-y-8">
  <!-- Admin Header Banner -->
  <div class="rounded-3xl bg-gradient-to-r from-slate-900 via-indigo-950/60 to-slate-900 border border-indigo-500/30 p-6 sm:p-8 shadow-2xl flex flex-wrap items-center justify-between gap-4">
    <div>
      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs font-bold uppercase tracking-wider mb-2">
        Restricted Admin Control Panel
      </span>
      <h1 class="text-2xl sm:text-3xl font-extrabold text-white">
        Visitor, AI Bug Telemetry, Channel Query &amp; Bot Intelligence
      </h1>
      <p class="text-xs sm:text-sm text-slate-300 mt-1">
        Signed in as <strong><?= htmlspecialchars($adminUser['full_name'], ENT_QUOTES, 'UTF-8') ?></strong> (<?= htmlspecialchars($adminUser['email'], ENT_QUOTES, 'UTF-8') ?>)
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5">
      <a href="/admin-subscriptions.php" class="px-4 py-2 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-500/40 text-emerald-300 text-xs sm:text-sm font-semibold transition">
        Subscriptions &amp; Usage
      </a>
      <a href="#ai-bug-inbox" class="px-4 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500/30 border border-rose-500/40 text-rose-300 text-xs sm:text-sm font-semibold transition">
        AI Bug Inbox (<?= count(array_filter($capturedBugs, static fn($b): bool => (($b['status'] ?? 'open') === 'open'))) ?> open)
      </a>
      <a href="/admin?scope=bot#activity-log" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs sm:text-sm font-semibold transition">
        Crawlers &amp; Bots (<?= number_format($botHitsToday) ?> today)
      </a>
      <a href="/admin" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs sm:text-sm font-semibold transition">
        Refresh Live Feed
      </a>
      <form method="POST" action="/admin" onsubmit="return confirm('Purge all crawler & bot logs?');">
        <input type="hidden" name="admin_action" value="purge_bot_logs">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs sm:text-sm font-medium transition">
          Purge Bots
        </button>
      </form>
      <form method="POST" action="/admin" onsubmit="return confirm('Delete activity logs older than 30 days?');">
        <input type="hidden" name="admin_action" value="purge_old_logs">
        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs sm:text-sm font-medium transition">
          Purge &gt;30d Logs
        </button>
      </form>
    </div>
  </div>

  <?php if ($flashMsg !== ''): ?>
    <div class="rounded-2xl bg-emerald-500/15 border border-emerald-500/40 px-4 py-3 text-sm text-emerald-300 font-medium">
      <?= htmlspecialchars($flashMsg, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <?php if ($adminDbError !== ''): ?>
    <div class="rounded-2xl bg-rose-500/15 border border-rose-500/40 px-4 py-3 text-sm text-rose-300 font-mono">
      Admin Telemetry Notice: <?= htmlspecialchars($adminDbError, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <!-- Automated Display & Functionality Bug Inbox + AI Fix Generator -->
  <div id="ai-bug-inbox" class="rounded-3xl bg-slate-900/80 border border-rose-500/30 p-6 shadow-xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-lg sm:text-xl font-bold text-white">Automated Display &amp; Functionality Bug Inbox + AI Fix Generator</h2>
        <p class="text-xs text-slate-400">Automatically captures layout overflows, tight heading line-heights, broken images, and JS/promise errors across pages, languages, and themes.</p>
      </div>
      <form method="POST" action="/admin">
        <input type="hidden" name="admin_action" value="clear_resolved_bugs">
        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-semibold transition">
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
            <tr><td colspan="5" class="py-6 text-center text-slate-400">No display or runtime bugs captured yet. Live visitor telemetry populates this list automatically.</td></tr>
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
                  <div class="text-[11px] font-mono text-slate-400 mt-1"><?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars((string)($bug['severity'] ?? 'medium'), ENT_QUOTES, 'UTF-8') ?></div>
                </td>
                <td class="py-3 px-3 text-xs">
                  <div class="font-mono font-bold text-indigo-300"><?= htmlspecialchars((string)($bug['page'] ?? '/'), ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="text-slate-400 mt-0.5">Lang: <strong><?= htmlspecialchars((string)($bug['lang'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?></strong> &bull; Theme: <strong><?= htmlspecialchars((string)($bug['theme'] ?? 'dark'), ENT_QUOTES, 'UTF-8') ?></strong></div>
                </td>
                <td class="py-3 px-3 text-xs text-slate-200 max-w-md">
                  <div class="font-medium"><?= htmlspecialchars((string)($bug['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                  <?php if (!empty($bug['selector'])): ?>
                    <div class="font-mono text-[11px] text-slate-400 mt-0.5">Selector: <?= htmlspecialchars((string)$bug['selector'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3 font-bold text-amber-300 whitespace-nowrap">
                  <?= (int)($bug['hits'] ?? 1) ?>x
                </td>
                <td class="py-3 pl-3 text-right whitespace-nowrap space-x-1.5">
                  <button
                    type="button"
                    data-bug-id="<?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?>"
                    data-existing-fix="<?= $bFixJson ?>"
                    onclick="generateOrViewAiFix(this)"
                    class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold transition cursor-pointer"
                  >
                    <?= !empty($bug['ai_fix']) ? 'View AI Fix' : 'Generate AI Fix' ?>
                  </button>
                  <?php if ($bStatus !== 'resolved'): ?>
                    <form method="POST" action="/admin#ai-bug-inbox" class="inline">
                      <input type="hidden" name="admin_action" value="resolve_bug">
                      <input type="hidden" name="bug_id" value="<?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-emerald-300 text-xs font-medium transition cursor-pointer">
                        Resolve
                      </button>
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

  <!-- Top KPI Cards -->
  <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
      <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Human Guests Today</p>
      <p class="text-2xl sm:text-3xl font-extrabold text-cyan-400 mt-1"><?= number_format($uniqueGuestsToday) ?></p>
      <p class="text-xs text-slate-400 mt-1">Bots excluded</p>
    </div>

    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
      <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">All-Time Human Guests</p>
      <p class="text-2xl sm:text-3xl font-extrabold text-indigo-400 mt-1"><?= number_format($uniqueGuestsTotal) ?></p>
      <p class="text-xs text-slate-400 mt-1">Real non-logged-in visitors</p>
    </div>

    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
      <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Registered Members</p>
      <p class="text-2xl sm:text-3xl font-extrabold text-emerald-400 mt-1"><?= number_format($totalUsers) ?></p>
      <p class="text-xs text-slate-400 mt-1">Signed-up portal accounts</p>
    </div>

    <a href="/admin?scope=bot#activity-log" class="rounded-2xl bg-slate-900/80 border border-slate-800 hover:border-indigo-500/40 p-5 transition block">
      <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Crawlers &amp; Bots Today</p>
      <p class="text-2xl sm:text-3xl font-extrabold text-purple-400 mt-1"><?= number_format($botHitsToday) ?></p>
      <p class="text-xs text-slate-400 mt-1">Search bots &amp; edge checks</p>
    </a>

    <a href="/admin?scope=errors#activity-log" class="rounded-2xl bg-slate-900/80 border border-slate-800 hover:border-rose-500/40 p-5 transition block">
      <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Client / API Errors Today</p>
      <p class="text-2xl sm:text-3xl font-extrabold <?= $errorsToday > 0 ? 'text-rose-400' : 'text-emerald-400' ?> mt-1"><?= number_format($errorsToday) ?></p>
      <p class="text-xs text-slate-400 mt-1">Auto-captured JS &amp; display issues</p>
    </a>
  </div>

  <!-- Top Visitor Locations (Human Traffic Only) -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl">
    <h2 class="text-lg font-bold text-white mb-3">Human Visitor Locations Breakdown (City &amp; Country)</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <?php foreach ($topLocations as $loc):
        $placeLabel = trim($loc['city_name'] . ($loc['region_name'] !== '' ? ', ' . $loc['region_name'] : ''));
      ?>
        <a href="/admin?visitor=<?= urlencode((string)$loc['city_name']) ?>#activity-log" class="rounded-2xl bg-slate-950/80 border border-slate-800 hover:border-indigo-500/40 p-4 transition block">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-indigo-400"><?= htmlspecialchars($loc['country_name'], ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-2 py-0.5 rounded bg-slate-800 text-[10px] font-mono text-slate-300"><?= htmlspecialchars($loc['country_code'], ENT_QUOTES, 'UTF-8') ?></span>
          </div>
          <p class="text-base font-extrabold text-white mt-1 truncate"><?= htmlspecialchars($placeLabel, ENT_QUOTES, 'UTF-8') ?></p>
          <p class="text-xs text-slate-400 mt-1">
            <strong class="text-slate-200"><?= number_format((int)$loc['unique_visitors']) ?></strong> unique visitors &bull; <?= number_format((int)$loc['total_hits']) ?> hits
          </p>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Every Page Channel & Domain Queries Breakdown -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div>
        <h2 class="text-lg sm:text-xl font-bold text-white">Channel &amp; Tool Queries Across Every Page</h2>
        <p class="text-xs text-slate-400">Tracks every <code class="text-indigo-400">@handle</code>, comparison pair, and domain queried across <code class="text-slate-300">/</code>, <code class="text-slate-300">/outliers-seo</code>, <code class="text-slate-300">/growth-forecaster</code>, <code class="text-slate-300">/compare</code>, <code class="text-slate-300">/revenue-estimator</code> &amp; <code class="text-slate-300">/top-websites</code>.</p>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs sm:text-sm">
        <thead>
          <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
            <th class="py-3 pr-3">Page / Tool Route</th>
            <th class="py-3 px-3">Queried Channel / Detail</th>
            <th class="py-3 px-3">Total Queries</th>
            <th class="py-3 px-3">Unique Users</th>
            <th class="py-3 px-3">Last Queried</th>
            <th class="py-3 pl-3 text-right">Inspect</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/70">
          <?php if (empty($pageQueryBreakdown)): ?>
            <tr><td colspan="6" class="py-6 text-center text-slate-400">No channel or tool queries recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($pageQueryBreakdown as $pq): ?>
              <tr class="hover:bg-slate-800/30 transition">
                <td class="py-3 pr-3 whitespace-nowrap">
                  <a href="/admin?page=<?= urlencode((string)$pq['page_path']) ?>#activity-log" class="px-2.5 py-1 rounded-lg bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 font-mono text-xs font-bold">
                    <?= htmlspecialchars((string)$pq['page_path'], ENT_QUOTES, 'UTF-8') ?>
                  </a>
                </td>
                <td class="py-3 px-3 font-semibold text-white">
                  <?= htmlspecialchars((string)$pq['action_detail'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="py-3 px-3 font-bold text-emerald-400">
                  <?= number_format((int)$pq['query_count']) ?>
                </td>
                <td class="py-3 px-3 text-slate-300">
                  <?= number_format((int)$pq['unique_users']) ?>
                </td>
                <td class="py-3 px-3 text-xs text-slate-300 font-mono whitespace-nowrap">
                  <?= htmlspecialchars((string)$pq['last_queried_at'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="py-3 pl-3 text-right whitespace-nowrap">
                  <a href="/admin?visitor=<?= urlencode((string)$pq['action_detail']) ?>#activity-log" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">
                    View Logs
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Unique Human Guest Visitors Table -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div>
        <h2 class="text-lg sm:text-xl font-bold text-white">Unique Human Guest Visitors (Bots Filtered Out)</h2>
        <p class="text-xs text-slate-400">Every human guest receives a unique <code class="text-cyan-400">GUEST-XXXXXXXX</code> ID with city/country location, ISP, and device profile.</p>
      </div>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs sm:text-sm">
        <thead>
          <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
            <th class="py-3 pr-3">Unique Guest ID</th>
            <th class="py-3 px-3">Location &amp; ISP</th>
            <th class="py-3 px-3">Device / OS / Browser</th>
            <th class="py-3 px-3">Pages / Queries</th>
            <th class="py-3 px-3">Last Active</th>
            <th class="py-3 pl-3 text-right">Journey</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/70">
          <?php if (empty($guestProfiles)): ?>
            <tr><td colspan="6" class="py-6 text-center text-slate-400">No human guest visits recorded yet.</td></tr>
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
                  <div class="font-semibold text-white"><?= htmlspecialchars($geoLine !== '' ? $geoLine : 'Unknown Location', ENT_QUOTES, 'UTF-8') ?></div>
                  <?php if (!empty($g['isp_name'])): ?>
                    <div class="text-[11px] text-slate-400 truncate max-w-[210px]"><?= htmlspecialchars((string)$g['isp_name'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3 text-xs text-slate-300">
                  <?= htmlspecialchars((string)$g['device_info'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="py-3 px-3 whitespace-nowrap">
                  <span class="font-bold text-indigo-400"><?= (int)$g['event_count'] ?></span> <span class="text-xs text-slate-400">events</span>
                  <?php if ((int)$g['audit_count'] > 0): ?>
                    <span class="ml-1.5 px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-300 text-[11px] font-semibold">
                      <?= (int)$g['audit_count'] ?> queries
                    </span>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3 text-xs text-slate-300 whitespace-nowrap font-mono">
                  <?= htmlspecialchars((string)$g['last_seen_at'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="py-3 pl-3 text-right whitespace-nowrap">
                  <a href="/admin?visitor=<?= urlencode((string)$g['visitor_uid']) ?>#activity-log" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white text-xs font-semibold">
                    Inspect Journey
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Registered Members & Login Summary -->
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl">
    <h2 class="text-lg sm:text-xl font-bold text-white mb-1">Registered Users &amp; Login Summary</h2>
    <p class="text-xs text-slate-400 mb-4">Authenticated accounts, login counts, last known location, and role permissions.</p>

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
              <td class="py-3 px-3 text-xs text-slate-300 font-mono">
                <?= htmlspecialchars((string)($uRow['last_login_at'] ?: $uRow['created_at']), ENT_QUOTES, 'UTF-8') ?>
              </td>
              <td class="py-3 pl-3 text-right whitespace-nowrap space-x-2">
                <a href="/admin?visitor=<?= urlencode((string)$uRow['email']) ?>#activity-log" class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-xs font-semibold">
                  Activity
                </a>
                <?php if ((int)$uRow['id'] !== (int)$adminUser['id']): ?>
                  <form method="POST" action="/admin" class="inline">
                    <input type="hidden" name="admin_action" value="toggle_role">
                    <input type="hidden" name="target_user_id" value="<?= (int)$uRow['id'] ?>">
                    <input type="hidden" name="new_role" value="<?= ($uRow['role'] ?? 'user') === 'admin' ? 'user' : 'admin' ?>">
                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium">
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

  <!-- Live Unified Activity Stream -->
  <div id="activity-log" class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 shadow-xl space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="text-lg sm:text-xl font-bold text-white">Live Visitor, Channel Query, Error &amp; Bot Activity Stream (Latest 250 Events)</h2>
        <p class="text-xs text-slate-400">Filter by Guest ID (<code class="text-cyan-400">GUEST-...</code>), route (<code class="text-indigo-400">/outliers-seo</code>), <code class="text-slate-300">@handle</code>, or scope.</p>
      </div>

      <form method="GET" action="/admin#activity-log" class="flex flex-wrap items-center gap-2">
        <input type="text" name="visitor" value="<?= htmlspecialchars($filterVisitor, ENT_QUOTES, 'UTF-8') ?>" placeholder="Guest ID, city, email, @handle..." class="rounded-xl bg-slate-950 border border-slate-700 px-3 py-1.5 text-xs text-white placeholder-slate-500 outline-none focus:border-indigo-500">
        <select name="scope" class="rounded-xl bg-slate-950 border border-slate-700 px-3 py-1.5 text-xs text-white outline-none focus:border-indigo-500">
          <option value="">All Traffic</option>
          <option value="guest" <?= $filterScope === 'guest' ? 'selected' : '' ?>>Human Guests Only</option>
          <option value="member" <?= $filterScope === 'member' ? 'selected' : '' ?>>Members &amp; Admin</option>
          <option value="bot" <?= $filterScope === 'bot' ? 'selected' : '' ?>>Bots &amp; Crawlers</option>
          <option value="errors" <?= $filterScope === 'errors' ? 'selected' : '' ?>>Errors Only</option>
        </select>
        <select name="type" class="rounded-xl bg-slate-950 border border-slate-700 px-3 py-1.5 text-xs text-white outline-none focus:border-indigo-500">
          <option value="">All Actions</option>
          <option value="channel_audit" <?= $filterType === 'channel_audit' ? 'selected' : '' ?>>Channel Audits</option>
          <option value="tool_query" <?= $filterType === 'tool_query' ? 'selected' : '' ?>>Tool Channel Queries</option>
          <option value="compare_query" <?= $filterType === 'compare_query' ? 'selected' : '' ?>>Compare Queries</option>
          <option value="domain_check" <?= $filterType === 'domain_check' ? 'selected' : '' ?>>Domain Checks</option>
          <option value="page_view" <?= $filterType === 'page_view' ? 'selected' : '' ?>>Page Views</option>
          <option value="js_error" <?= $filterType === 'js_error' ? 'selected' : '' ?>>JS Errors</option>
          <option value="horizontal_overflow" <?= $filterType === 'horizontal_overflow' ? 'selected' : '' ?>>Display Overflow</option>
          <option value="tight_line_height" <?= $filterType === 'tight_line_height' ? 'selected' : '' ?>>Tight Line Height</option>
          <option value="login_email" <?= $filterType === 'login_email' ? 'selected' : '' ?>>Email Logins</option>
          <option value="login_google" <?= $filterType === 'login_google' ? 'selected' : '' ?>>Google Logins</option>
        </select>
        <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold">
          Filter
        </button>
        <?php if ($filterVisitor !== '' or $filterScope !== '' or $filterType !== '' or $filterPage !== ''): ?>
          <a href="/admin#activity-log" class="px-3 py-1.5 rounded-xl bg-slate-800 text-slate-300 text-xs font-medium">Reset</a>
        <?php endif; ?>
      </form>
    </div>

    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-xs">
        <thead>
          <tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">
            <th class="py-2.5 pr-3">Time</th>
            <th class="py-2.5 px-3">Visitor / Unique ID</th>
            <th class="py-2.5 px-3">Location &amp; Device</th>
            <th class="py-2.5 px-3">Action &amp; Route</th>
            <th class="py-2.5 px-3">Detail</th>
            <th class="py-2.5 pl-3 text-right">Record</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/70">
          <?php if (empty($activityLogs)): ?>
            <tr><td colspan="6" class="py-6 text-center text-slate-400">No matching activity records found.</td></tr>
          <?php else: ?>
            <?php foreach ($activityLogs as $log):
              $vType   = (string)($log['visitor_type'] ?? 'guest');
              $isGuest = ($vType === 'guest');
              $isBot   = ($vType === 'bot');
              $actType = (string)$log['action_type'];
              $isErrRow = (strpos($actType, 'error') !== false or strpos($actType, 'http_') === 0 or in_array($actType, ['horizontal_overflow', 'tight_line_height', 'broken_image', 'promise_rejection'], true));
              $locText = trim(implode(', ', array_filter([$log['city_name'] ?? '', $log['region_name'] ?? '', $log['country_code'] ?? ''])));
            ?>
              <tr class="hover:bg-slate-800/30 transition">
                <td class="py-2.5 pr-3 whitespace-nowrap text-slate-400 font-mono">
                  <?= htmlspecialchars((string)$log['created_at'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <?php if ($isBot): ?>
                    <span class="px-2 py-0.5 rounded bg-purple-500/15 border border-purple-500/30 text-purple-300 font-mono font-bold">
                      <?= htmlspecialchars((string)($log['visitor_uid'] ?: 'BOT'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <div class="text-[11px] font-mono text-slate-400 mt-0.5"><?= htmlspecialchars((string)$log['ip_address'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php elseif ($isGuest): ?>
                    <a href="/admin?visitor=<?= urlencode((string)$log['visitor_uid']) ?>#activity-log" class="px-2 py-0.5 rounded bg-cyan-500/15 border border-cyan-500/30 text-cyan-300 font-mono font-bold hover:bg-cyan-500/25">
                      <?= htmlspecialchars((string)($log['visitor_uid'] ?: 'GUEST'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <div class="text-[11px] font-mono text-slate-400 mt-0.5"><?= htmlspecialchars((string)$log['ip_address'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php else: ?>
                    <div class="font-bold text-white"><?= htmlspecialchars((string)$log['user_name'], ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="text-[11px] text-emerald-400"><?= htmlspecialchars((string)$log['user_email'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </td>
                <td class="py-2.5 px-3">
                  <div class="font-semibold text-slate-200"><?= htmlspecialchars($locText !== '' ? $locText : 'Unknown', ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="text-[11px] text-slate-400"><?= htmlspecialchars((string)($log['device_info'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span class="px-2 py-0.5 rounded-md <?= $isErrRow ? 'bg-rose-500/20 border border-rose-500/40 text-rose-300' : 'bg-indigo-500/15 border border-indigo-500/30 text-indigo-300' ?> font-semibold">
                    <?= htmlspecialchars($actType, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <div class="text-[11px] font-mono text-slate-400 mt-0.5"><?= htmlspecialchars((string)$log['page_path'], ENT_QUOTES, 'UTF-8') ?></div>
                </td>
                <td class="py-2.5 px-3 <?= $isErrRow ? 'text-rose-300 font-medium' : 'text-slate-200' ?> max-w-xs truncate" title="<?= htmlspecialchars((string)$log['action_detail'], ENT_QUOTES, 'UTF-8') ?>">
                  <?= htmlspecialchars((string)$log['action_detail'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="py-2.5 pl-3 text-right whitespace-nowrap">
                  <?php if (!empty($log['context_json'])): ?>
                    <button
                      type="button"
                      data-json-record="<?= htmlspecialchars((string)$log['context_json'], ENT_QUOTES, 'UTF-8') ?>"
                      onclick="openJsonModal(this)"
                      class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-indigo-600 text-slate-200 hover:text-white font-mono text-[11px] font-semibold transition"
                    >
                      JSON
                    </button>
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
</section>

<!-- Modal for Inspecting Unique Structured JSON Telemetry -->
<div id="json-inspect-modal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) this.classList.add('hidden');">
  <div class="max-w-xl w-full rounded-2xl bg-slate-900 border border-slate-700 p-5 shadow-2xl space-y-3">
    <div class="flex items-center justify-between">
      <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-400">Structured Visitor Telemetry Record</h3>
      <button type="button" onclick="document.getElementById('json-inspect-modal').classList.add('hidden')" class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 hover:text-white text-xs font-bold">
        Close
      </button>
    </div>
    <pre id="json-inspect-body" class="rounded-xl bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-300 overflow-x-auto max-h-96"></pre>
  </div>
</div>

<!-- Modal for AI Fix Suggestion -->
<div id="ai-fix-modal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) this.classList.add('hidden');">
  <div class="max-w-2xl w-full rounded-2xl bg-slate-900 border border-indigo-500/40 p-5 shadow-2xl space-y-3">
    <div class="flex items-center justify-between gap-2">
      <div>
        <h3 class="text-sm font-bold uppercase tracking-wider text-indigo-400">AI Suggested Fix</h3>
        <p id="ai-fix-meta" class="text-xs text-slate-300 mt-0.5"></p>
      </div>
      <button type="button" onclick="document.getElementById('ai-fix-modal').classList.add('hidden')" class="px-2.5 py-1 rounded-lg bg-slate-800 text-slate-300 hover:text-white text-xs font-bold">
        Close
      </button>
    </div>
    <p id="ai-fix-summary" class="text-xs sm:text-sm text-slate-200"></p>
    <pre id="ai-fix-code" class="rounded-xl bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-300 overflow-x-auto max-h-80"></pre>
  </div>
</div>

<script>
  function openJsonModal(btn) {
    var raw = btn.getAttribute('data-json-record') || '{}';
    var pretty = raw;
    try {
      pretty = JSON.stringify(JSON.parse(raw), null, 2);
    } catch (e) {}
    document.getElementById('json-inspect-body').textContent = pretty;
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
    var existingRaw = btn.getAttribute('data-existing-fix') || 'null';
    var existing = null;
    try { existing = JSON.parse(existingRaw); } catch (e) {}
    if (existing && existing.code_patch) {
      showAiFixModal(bugId, existing);
      return;
    }
    var origText = btn.textContent;
    btn.disabled = true;
    btn.textContent = 'Generating...';
    fetch('/api.php?action=ai_bug_fix', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'bug_id=' + encodeURIComponent(bugId)
    })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        btn.disabled = false;
        btn.textContent = 'View AI Fix';
        if (data && data.ok && data.ai_fix) {
          btn.setAttribute('data-existing-fix', JSON.stringify(data.ai_fix));
          showAiFixModal(bugId, data.ai_fix);
        } else {
          alert((data && data.error) ? data.error : 'Could not generate fix.');
        }
      })
      .catch(function () {
        btn.disabled = false;
        btn.textContent = origText;
        alert('Network error while generating AI fix.');
      });
  }
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
