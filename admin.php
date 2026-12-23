<?php
// admin.php — Refined Dodo/Stripe-Style Split Admin AI Command Center
require_once __DIR__ . '/activity-logger.php';
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$adminUser    = requireAdmin();
$pdo          = getDB();
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';
$isLiveMode   = defined('DODO_MODE') && strtolower((string)DODO_MODE) === 'live';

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
                        if (($item['id'] ?? '') === $bId) $item['status'] = 'resolved';
                    }
                    unset($item);
                    @file_put_contents($bugStoreFile, json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
                    $flashMsg = "Marked {$bId} as resolved.";
                }
            }
        } elseif ($adminAction === 'requeue_lead' && !empty($_POST['lead_id'])) {
            $pdo->prepare("UPDATE auto_leads SET status = 'queued' WHERE id = ?")->execute([(int)$_POST['lead_id']]);
            $flashMsg = 'Lead #' . (int)$_POST['lead_id'] . ' re-queued.';
        } elseif ($adminAction === 'delete_lead' && !empty($_POST['lead_id'])) {
            $pdo->prepare("DELETE FROM auto_leads WHERE id = ?")->execute([(int)$_POST['lead_id']]);
            $flashMsg = 'Lead #' . (int)$_POST['lead_id'] . ' deleted.';
        } elseif ($adminAction === 'bulk_add_leads') {
            $raw = trim((string)($_POST['bulk_text'] ?? ''));
            $lines = preg_split('/\r\n|\r|\n/', $raw);
            $ins = $pdo->prepare("INSERT IGNORE INTO auto_leads (domain, email, company_name, status) VALUES (?, ?, ?, 'queued')");
            $count = 0;
            foreach ($lines as $line) {
                $parts = array_map('trim', str_getcsv($line));
                if (count($parts) < 2) continue;
                $domain = strtolower(preg_replace('#^https?://(www\.)?#i', '', trim($parts[0], " /")));
                $email  = strtolower(trim($parts[1]));
                $comp   = trim($parts[2] ?? '') ?: ucwords(str_replace(['-', '_'], ' ', preg_replace('/\..*$/', '', $domain)));
                if ($domain && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $ins->execute([$domain, $email, $comp]);
                    if ($ins->rowCount() > 0) $count++;
                }
            }
            $flashMsg = "Added {$count} new lead(s) to queue.";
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
    if (is_array($rawBugs)) $capturedBugs = $rawBugs;
}
$openBugCount = count(array_filter($capturedBugs, static fn($b): bool => (($b['status'] ?? 'open') === 'open')));

$allowedTabs = ['overview', 'leads', 'bugs', 'queries', 'handles', 'guests', 'users', 'activity', 'ui-audit'];
$activeTab   = strtolower(trim((string)($_GET['tab'] ?? 'overview')));
if (!in_array($activeTab, $allowedTabs, true)) $activeTab = 'overview';

$filterVisitor = trim((string)($_GET['visitor'] ?? $_GET['user'] ?? ''));
$filterScope   = trim((string)($_GET['scope'] ?? ''));
$filterType    = trim((string)($_GET['type'] ?? ''));
$filterPage    = trim((string)($_GET['page'] ?? ''));
if (!isset($_GET['tab']) && ($filterVisitor !== '' || $filterScope !== '' || $filterType !== '' || $filterPage !== '')) {
    $activeTab = 'activity';
}

$totalUsers = 0; $uniqueGuestsToday = 0; $uniqueGuestsTotal = 0;
$botHitsToday = 0; $errorsToday = 0; $activeSubsCount = 0;
$leadsQueuedCount = 0; $leadsSentCount = 0;
$guestProfiles = []; $usersReport = []; $topLocations = [];
$pageQueryBreakdown = []; $activityLogs = [];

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

    try {
        $leadsQueuedCount = (int)$pdo->query("SELECT COUNT(*) FROM auto_leads WHERE status = 'queued'")->fetchColumn();
        $leadsSentCount   = (int)$pdo->query("SELECT COUNT(*) FROM auto_leads WHERE status = 'sent'")->fetchColumn();
    } catch (Throwable $e) {
        $leadsQueuedCount = 0; $leadsSentCount = 0;
    }

    $autoLeadsList = [];
    $leadsFailedCount = 0;
    $leadsRepliedCount = 0;
    try {
        $leadsFailedCount  = (int)$pdo->query("SELECT COUNT(*) FROM auto_leads WHERE status = 'failed'")->fetchColumn();
        $leadsRepliedCount = (int)$pdo->query("SELECT COUNT(*) FROM auto_leads WHERE status = 'replied'")->fetchColumn();
        $leadFilterStatus = strtolower(trim((string)($_GET['lead_status'] ?? '')));
        $leadFilterSearch = trim((string)($_GET['lead_q'] ?? ''));
        if ($activeTab === 'leads') {
            $lw = []; $lp = [];
            if (in_array($leadFilterStatus, ['queued', 'sent', 'failed', 'replied'], true)) {
                $lw[] = 'status = ?'; $lp[] = $leadFilterStatus;
            } elseif ($leadFilterStatus === 'opened') {
                $lw[] = 'open_count > 0';
            } elseif ($leadFilterStatus === 'clicked') {
                $lw[] = 'click_count > 0';
            }
            if ($leadFilterSearch !== '') {
                $lw[] = '(domain LIKE ? OR email LIKE ? OR company_name LIKE ?)';
                $lk = '%' . $leadFilterSearch . '%';
                $lp[] = $lk; $lp[] = $lk; $lp[] = $lk;
            }
            $lsql = 'SELECT * FROM auto_leads' . ($lw ? ' WHERE ' . implode(' AND ', $lw) : '') . ' ORDER BY id DESC LIMIT 250';
            $lstmt = $pdo->prepare($lsql);
            $lstmt->execute($lp);
            $autoLeadsList = $lstmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {
        $autoLeadsList = [];
    }

    $guestProfiles = $pdo->query("
        SELECT visitor_uid, MAX(city_name) AS city_name, MAX(region_name) AS region_name,
               MAX(country_name) AS country_name, MAX(country_code) AS country_code,
               MAX(isp_name) AS isp_name, MAX(device_info) AS device_info, MAX(ip_address) AS ip_address,
               COUNT(*) AS event_count,
               SUM(CASE WHEN action_type IN ('channel_audit', 'tool_query', 'compare_query', 'domain_check') OR action_detail LIKE 'Queried:%' THEN 1 ELSE 0 END) AS audit_count,
               MAX(created_at) AS last_seen_at
        FROM user_activity_logs
        WHERE visitor_type = 'guest' AND visitor_uid != ''
        GROUP BY visitor_uid ORDER BY last_seen_at DESC LIMIT 60
    ")->fetchAll(PDO::FETCH_ASSOC);


    
    // v2.2.163: Strictly backfill ONLY real @handles and real domains (purge junk entries once)
    $seCleanFlag = __DIR__ . '/cache/se_clean_v163.flag';
    try {
        if (!file_exists($seCleanFlag) && function_exists('recordSearchedEntity')) {
            $pdo->exec("TRUNCATE TABLE searched_entities");
            $histRows = $pdo->query("
                SELECT page_path, action_detail
                FROM user_activity_logs
                WHERE visitor_type <> 'bot'
                  AND action_detail <> ''
                ORDER BY id ASC
                LIMIT 2000
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($histRows as $hr) {
                $dt = trim((string)$hr['action_detail']);
                $pg = trim((string)$hr['page_path']);
                // 1) Extract @handles (e.g. @dgbhaktideep, @archanadeshmukh22)
                if (preg_match_all('/@[a-zA-Z0-9._-]{3,40}/', $dt, $hm)) {
                    $plat = (stripos($pg, 'insta') !== false) ? 'instagram' : 'youtube';
                    foreach ($hm[0] as $h) {
                        recordSearchedEntity($plat, $h, $pg);
                    }
                    continue;
                }
                // 2) Extract real probed domains (e.g. dginfotech.ai, example.com)
                if (preg_match('/(?:Probed domain:\s*|Queried:\s*)(?:https?:\/\/)?(?:www\.)?([a-zA-Z0-9-]+\.[a-zA-Z]{2,}(?:\.[a-zA-Z]{2,})?)/i', $dt, $dm)) {
                    recordSearchedEntity('website', strtolower($dm[1]), $pg);
                }
            }
            @mkdir(__DIR__ . '/cache', 0755, true);
            @file_put_contents($seCleanFlag, date('c'));
        }
    } catch (Throwable $e) {}

    $uniqueHandlesReport = [];
    try {
        $hPlat = strtolower(trim((string)($_GET['platform'] ?? '')));
        $hQ    = trim((string)($_GET['visitor'] ?? ''));
        $hw = []; $hp = [];
        if (in_array($hPlat, ['youtube', 'instagram', 'website'], true)) {
            $hw[] = 'platform = ?'; $hp[] = $hPlat;
        }
        if ($hQ !== '') {
            $hw[] = '(display_target LIKE ? OR normalized_target LIKE ? OR last_source_page LIKE ?)';
            $hl = '%' . $hQ . '%';
            $hp[] = $hl; $hp[] = $hl; $hp[] = $hl;
        }
        $hSql = 'SELECT * FROM searched_entities' . ($hw ? ' WHERE ' . implode(' AND ', $hw) : '') . ' ORDER BY last_seen_at DESC LIMIT 500';
        $hStmt = $pdo->prepare($hSql);
        $hStmt->execute($hp);
        $uniqueHandlesReport = $hStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $uniqueHandlesReport = [];
    }

    $pageQueryBreakdown = $pdo->query("
        SELECT page_path, action_detail, COUNT(*) AS query_count,
               COUNT(DISTINCT COALESCE(NULLIF(user_email, ''), visitor_uid)) AS unique_users,
               MAX(created_at) AS last_queried_at
        FROM user_activity_logs
        WHERE visitor_type <> 'bot'
          AND (action_type IN ('channel_audit', 'tool_query', 'compare_query', 'domain_check') OR action_detail LIKE 'Queried:%')
          AND action_detail <> ''
        GROUP BY page_path, action_detail ORDER BY last_queried_at DESC LIMIT 500
    ")->fetchAll(PDO::FETCH_ASSOC);

    $usersReport = $pdo->query("
        SELECT u.id, u.full_name, u.email, u.role, u.last_login_at, u.created_at,
               COUNT(l.id) AS total_actions,
               SUM(CASE WHEN l.action_type LIKE 'login_%' OR l.action_type LIKE 'signup_%' THEN 1 ELSE 0 END) AS login_count,
               MAX(CONCAT_WS(', ', NULLIF(l.city_name, ''), NULLIF(l.country_name, ''))) AS last_location
        FROM users u LEFT JOIN user_activity_logs l ON l.user_id = u.id
        GROUP BY u.id ORDER BY COALESCE(u.last_login_at, u.created_at) DESC LIMIT 100
    ")->fetchAll(PDO::FETCH_ASSOC);

    $topLocations = $pdo->query("
        SELECT COALESCE(NULLIF(city_name, ''), 'Unknown City') AS city_name,
               COALESCE(NULLIF(region_name, ''), '') AS region_name,
               COALESCE(NULLIF(country_name, ''), 'Unknown') AS country_name,
               COALESCE(NULLIF(country_code, ''), 'UN') AS country_code,
               COUNT(DISTINCT visitor_uid) AS unique_visitors,
               COUNT(*) AS total_hits,
               MAX(NULLIF(isp_name, '')) AS top_isp,
               SUBSTRING_INDEX(GROUP_CONCAT(NULLIF(page_path, '') ORDER BY id DESC SEPARATOR '||'), '||', 1) AS top_page,
               SUBSTRING_INDEX(GROUP_CONCAT(NULLIF(referrer_url, '') ORDER BY id DESC SEPARATOR '||'), '||', 1) AS top_ref,
               SUM(CASE WHEN device_info LIKE 'iPhone%' OR device_info LIKE 'Android%' OR device_info LIKE 'iPad%' THEN 1 ELSE 0 END) AS mobile_hits,
               SUM(CASE WHEN action_type IN ('channel_audit', 'tool_query', 'compare_query', 'domain_check') OR action_detail LIKE 'Queried:%' THEN 1 ELSE 0 END) AS query_hits,
               MAX(created_at) AS last_seen_at
        FROM user_activity_logs
        WHERE visitor_type <> 'bot'
          AND (isp_name = '' OR isp_name NOT REGEXP '(google|amazon|aws|microsoft|azure|digitalocean|linode|vultr|hetzner|ovh|oracle|cloudflare|fastly|hostinger)')
        GROUP BY city_name, region_name, country_name, country_code
        ORDER BY MAX(created_at) DESC, unique_visitors DESC LIMIT 8
    ")->fetchAll(PDO::FETCH_ASSOC);

    $whereClauses = []; $params = [];
    if ($filterVisitor !== '') {
        $whereClauses[] = '(visitor_uid LIKE ? OR user_email LIKE ? OR user_name LIKE ? OR city_name LIKE ? OR country_name LIKE ? OR action_detail LIKE ? OR page_path LIKE ?)';
        $likeVal = '%' . $filterVisitor . '%';
        for ($i = 0; $i < 7; $i++) $params[] = $likeVal;
    }
    if ($filterPage !== '') { $whereClauses[] = 'page_path = ?'; $params[] = $filterPage; }
    if ($filterScope === 'guest') { $whereClauses[] = "visitor_type = 'guest'"; }
    elseif ($filterScope === 'member') { $whereClauses[] = "visitor_type IN ('member', 'admin')"; }
    elseif ($filterScope === 'bot') { $whereClauses[] = "visitor_type = 'bot'"; }
    elseif ($filterScope === 'errors') { $whereClauses[] = "(action_type LIKE '%error%' OR action_type LIKE 'http_%' OR action_type IN ('horizontal_overflow', 'tight_line_height', 'broken_image', 'promise_rejection'))"; }
    if ($filterType !== '') { $whereClauses[] = 'action_type = ?'; $params[] = $filterType; }
    $whereSql = $whereClauses ? ('WHERE ' . implode(' AND ', $whereClauses)) : '';

    $logStmt = $pdo->prepare("
        SELECT id, visitor_uid, visitor_type, user_id, user_email, user_name,
               action_type, page_path, action_detail, country_code, country_name,
               region_name, city_name, isp_name, device_info, ip_address, context_json, created_at
        FROM user_activity_logs {$whereSql} ORDER BY id DESC LIMIT 250
    ");
    $logStmt->execute($params);
    $activityLogs = $logStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $adminDbError = $adminDbError !== '' ? ($adminDbError . ' | ' . $e->getMessage()) : $e->getMessage();
}

$pageTitle = 'Admin AI Command Center | dginfotech.ai';
$pageDescription = 'Sleek split-layout admin panel for subscriptions, AI bug telemetry, and visitor intelligence.';
require_once __DIR__ . '/header.php';
?>

<link rel="stylesheet" href="/assets/admin.css?v=<?= @filemtime(__DIR__ . '/assets/admin.css') ?: time() ?>">

<section class="dg-admin-root">
  <div class="dg-adm-shell">

    <!-- LEFT SIDEBAR -->
    <aside class="dg-adm-aside">
      <div>

        <nav>
          <div class="dg-adm-group-label">Overview</div>
          <a href="/admin?tab=overview" class="dg-adm-link <?= $activeTab === 'overview' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/></svg>
              Overview
            </span>
          </a>

          <div class="dg-adm-group-label">Growth &amp; Revenue</div>
          <a href="/admin-subscriptions.php" class="dg-adm-link">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
              Subscriptions
            </span>
            <span class="dg-adm-badge <?= $activeSubsCount > 0 ? 'dg-adm-badge-ok' : '' ?>"><?= number_format($activeSubsCount) ?></span>
          </a>
          <a href="/admin?tab=leads" class="dg-adm-link <?= $activeTab === 'leads' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z"/><path d="M4 10h16"/><path d="M10 4v16"/></svg>
              Auto Leads
            </span>
            <span class="dg-adm-badge <?= $leadsQueuedCount > 0 ? 'dg-adm-badge-ok' : '' ?>"><?= number_format($leadsQueuedCount) ?></span>
          </a>

          <div class="dg-adm-group-label">Audience &amp; Usage</div>
          <a href="/admin?tab=queries" class="dg-adm-link <?= $activeTab === 'queries' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
              Channel Queries
            </span>
            <span class="dg-adm-badge"><?= count($pageQueryBreakdown) ?></span>
          </a>
          <a href="/admin?tab=handles" class="dg-adm-link <?= $activeTab === 'handles' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 100 4h4a2 2 0 110 4H8"/><path d="M12 18V6"/></svg>
              Unique Handles
            </span>
            <span class="dg-adm-badge"><?= count($uniqueHandlesReport ?? []) ?></span>
          </a>
          <a href="/admin?tab=guests" class="dg-adm-link <?= $activeTab === 'guests' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
              Human Guests
            </span>
            <span class="dg-adm-badge"><?= number_format($uniqueGuestsToday) ?></span>
          </a>
          <a href="/admin?tab=users" class="dg-adm-link <?= $activeTab === 'users' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
              Members
            </span>
            <span class="dg-adm-badge"><?= number_format($totalUsers) ?></span>
          </a>

          <div class="dg-adm-group-label">System &amp; QA</div>
          <a href="/admin?tab=bugs" class="dg-adm-link <?= $activeTab === 'bugs' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
              AI Bug Inbox
            </span>
            <span class="dg-adm-badge <?= $openBugCount > 0 ? 'dg-adm-badge-alert' : '' ?>"><?= $openBugCount ?></span>
          </a>
          <a href="/admin?tab=ui-audit" class="dg-adm-link <?= $activeTab === 'ui-audit' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 12l2 2 4-4"/></svg>
              UI Audit
            </span>
          </a>
          <a href="/admin?tab=activity" class="dg-adm-link <?= $activeTab === 'activity' ? 'is-active' : '' ?>">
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
      <!-- Top Utility Bar -->
      <div class="dg-adm-topbar">
        <form method="GET" action="/admin" class="dg-adm-search">
          <input type="hidden" name="tab" value="activity">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--adm-muted);flex-shrink:0;"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
          <input id="dg-adm-search-input" type="text" name="visitor" value="<?= htmlspecialchars($filterVisitor, ENT_QUOTES, 'UTF-8') ?>" placeholder="Search guests, emails, @handles...">
          <button type="submit" id="dg-adm-search-go" style="padding:0.4rem 0.85rem;border-radius:0.55rem;background:#4f46e5;color:#fff;font-size:0.78rem;font-weight:700;border:none;cursor:pointer;white-space:nowrap;">Search</button>
        </form>

        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
          <a href="/admin?tab=<?= urlencode($activeTab) ?>" class="dg-adm-btn">Refresh</a>
          <form method="POST" action="/admin?tab=<?= urlencode($activeTab) ?>" style="margin:0;">
            <input type="hidden" name="admin_action" value="purge_bot_logs">
            <a href="/admin-preview.php?mode=client" style="display:inline-flex;align-items:center;gap:4px;padding:7px 12px;border-radius:10px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:12px;font-weight:700;text-decoration:none;white-space:nowrap;">View as Client &rarr;</a>
<button type="submit" class="dg-adm-btn">Purge Bots</button>
          </form>
          <form method="POST" action="/admin?tab=<?= urlencode($activeTab) ?>" style="margin:0;">
            <input type="hidden" name="admin_action" value="purge_old_logs">
            <button type="submit" class="dg-adm-btn">Purge &gt;30d</button>
          </form>
        </div>
      </div>

      <!-- Main Body -->
      <div class="dg-adm-body">
        <?php if ($flashMsg !== ''): ?>
          <div style="padding:10px 14px;border-radius:10px;border:1px solid rgba(16,185,129,0.35);background:rgba(16,185,129,0.08);color:#059669;font-size:13px;font-weight:500;">
            <?= htmlspecialchars($flashMsg, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>
        <?php if ($adminDbError !== ''): ?>
          <div style="padding:10px 14px;border-radius:10px;border:1px solid rgba(244,63,94,0.35);background:rgba(244,63,94,0.08);color:#e11d48;font-size:12px;font-family:monospace;">
            <?= htmlspecialchars($adminDbError, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <?php if ($activeTab === 'overview'): ?>
          <div>
            <h1 style="font-size:22px;font-weight:700;margin:0;color:var(--adm-text);letter-spacing:-0.02em;">Overview</h1>
            <p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Live telemetry across subscriptions, traffic, and automated bug monitoring.</p>
          </div>

          <div class="dg-adm-kpi-grid">
            <a href="/admin-subscriptions.php" class="dg-adm-kpi" style="text-decoration:none;">
              <span class="dg-adm-kpi-label">Active Subscriptions</span>
              <span class="dg-adm-kpi-val" style="color:#059669;"><?= number_format($activeSubsCount) ?></span>
              <span class="dg-adm-kpi-sub">Manage CRM &rarr;</span>
            </a>
            <a href="/admin?tab=leads" class="dg-adm-kpi" style="text-decoration:none;">
              <span class="dg-adm-kpi-label">Auto Leads Queue</span>
              <span class="dg-adm-kpi-val" style="color:#4f46e5;"><?= number_format($leadsQueuedCount) ?></span>
              <span class="dg-adm-kpi-sub"><?= number_format($leadsSentCount) ?> sent &bull; Open CRM &rarr;</span>
            </a>
            <a href="/admin?tab=guests" class="dg-adm-kpi" style="text-decoration:none;">
              <span class="dg-adm-kpi-label">Human Guests Today</span>
              <span class="dg-adm-kpi-val"><?= number_format($uniqueGuestsToday) ?></span>
              <span class="dg-adm-kpi-sub"><?= number_format($uniqueGuestsTotal) ?> all-time</span>
            </a>
            <a href="/admin?tab=users" class="dg-adm-kpi" style="text-decoration:none;">
              <span class="dg-adm-kpi-label">Registered Members</span>
              <span class="dg-adm-kpi-val"><?= number_format($totalUsers) ?></span>
              <span class="dg-adm-kpi-sub">View accounts &rarr;</span>
            </a>
            <a href="/admin?tab=bugs" class="dg-adm-kpi" style="text-decoration:none;">
              <span class="dg-adm-kpi-label">Open AI Bugs</span>
              <span class="dg-adm-kpi-val" style="color:<?= $openBugCount > 0 ? '#e11d48' : '#059669' ?>;"><?= $openBugCount ?></span>
              <span class="dg-adm-kpi-sub">Open inbox &rarr;</span>
            </a>
            <a href="/admin?tab=activity&scope=bot" class="dg-adm-kpi" style="text-decoration:none;">
              <span class="dg-adm-kpi-label">Crawlers &amp; Bots Today</span>
              <span class="dg-adm-kpi-val"><?= number_format($botHitsToday) ?></span>
              <span class="dg-adm-kpi-sub">Inspect bots &rarr;</span>
            </a>
            <a href="/admin?tab=activity&scope=errors" class="dg-adm-kpi" style="text-decoration:none;">
              <span class="dg-adm-kpi-label">Errors Today</span>
              <span class="dg-adm-kpi-val" style="color:<?= $errorsToday > 0 ? '#e11d48' : '#059669' ?>;"><?= number_format($errorsToday) ?></span>
              <span class="dg-adm-kpi-sub">View stream &rarr;</span>
            </a>
          </div>

          <div class="dg-adm-card">
            <div style="font-size:14px;font-weight:600;margin-bottom:14px;color:var(--adm-text);">Human Visitor Locations</div>
            <div class="dg-loc-grid">
              <?php foreach ($topLocations as $loc):
                $placeLabel = trim($loc['city_name'] . ($loc['region_name'] !== '' ? ', ' . $loc['region_name'] : ''));
                $uCount = max(1, (int)$loc['unique_visitors']);
                $tHits  = (int)$loc['total_hits'];
                $avgHits = round($tHits / $uCount, 1);
                $isp = trim((string)($loc['top_isp'] ?? ''));
                $isDc = $isp !== '' && (bool)preg_match('/(google|amazon|aws|microsoft|azure|digitalocean|linode|vultr|hetzner|ovh|oracle|cloudflare|fastly|hostinger)/i', $isp);
                $topPage = trim((string)($loc['top_page'] ?? '/'));
                $rawRef  = trim((string)($loc['top_ref'] ?? ''));
                $refHost = $rawRef !== '' ? (string)(parse_url($rawRef, PHP_URL_HOST) ?: '') : '';
                if ($refHost === '' || stripos($refHost, 'dginfotech.ai') !== false) { $refHost = 'Direct'; }
                $mobPct = $tHits > 0 ? (int)round(((int)$loc['mobile_hits'] / $tHits) * 100) : 0;
                $qHits  = (int)($loc['query_hits'] ?? 0);
                $lastSeen = !empty($loc['last_seen_at']) ? date('M j, H:i', strtotime((string)$loc['last_seen_at'])) : '—';
              ?>
                <a href="/admin?tab=activity&visitor=<?= urlencode((string)$loc['city_name']) ?>" class="dg-loc-card <?= $isDc ? 'is-dc' : '' ?>">
                  <div style="display:flex;justify-content:space-between;align-items:center;font-size:10px;font-weight:600;text-transform:uppercase;color:var(--adm-muted);">
                    <span><?= htmlspecialchars($loc['country_name'], ENT_QUOTES, 'UTF-8') ?></span>
                    <div style="display:flex;align-items:center;gap:6px;">
                      <?php if ($isDc): ?>
                        <span class="dg-loc-dc">Cloud/DC</span>
                      <?php else: ?>
                        <span class="dg-loc-human">Human</span>
                      <?php endif; ?>
                      <span style="font-family:monospace;"><?= htmlspecialchars($loc['country_code'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </div>
                  <div class="dg-loc-city"><?= htmlspecialchars($placeLabel, ENT_QUOTES, 'UTF-8') ?></div>
                  <div style="font-size:11px;color:var(--adm-muted);">
                    <strong style="color:var(--adm-text);"><?= number_format((int)$loc['unique_visitors']) ?></strong> unique &bull;
                    <strong><?= number_format($tHits) ?></strong> hits
                    <span style="opacity:0.8;">(<?= $avgHits ?>/user)</span>
                  </div>
                  <div class="dg-loc-bar-wrap" title="Mobile traffic: <?= $mobPct ?>%"><div class="dg-loc-bar-fill" style="width:<?= max(6, $mobPct) ?>%;"></div></div>
                  <div class="dg-loc-meta">
                    <?php if ($isp !== ''): ?>
                      <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars($isp, ENT_QUOTES, 'UTF-8') ?>">
                        ISP: <span style="color:var(--adm-text);"><?= htmlspecialchars($isp, ENT_QUOTES, 'UTF-8') ?></span>
                      </div>
                    <?php endif; ?>
                    <div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                      Page: <span class="dg-loc-pill"><?= htmlspecialchars($topPage, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:6px;">
                      <span>Ref: <strong style="color:var(--adm-text);"><?= htmlspecialchars($refHost, ENT_QUOTES, 'UTF-8') ?></strong></span>
                      <span><?= $mobPct ?>% mob</span>
                    </div>
                    <div style="display:flex;justify-content:space-between;gap:6px;font-size:10px;opacity:0.85;">
                      <span><?= $qHits ?> audit queries</span>
                      <span style="font-family:monospace;"><?= htmlspecialchars($lastSeen, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          </div>

        <?php elseif ($activeTab === 'leads'):
          $cronKey = defined('CRON_SECRET_KEY') ? CRON_SECRET_KEY : 'dg_geo_2026_test';
        ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
              <h1 style="font-size:22px;font-weight:700;margin:0;color:var(--adm-text);letter-spacing:-0.02em;">Auto Leads &amp; Outreach CRM</h1>
              <p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Harvested agencies, GEO audit scores, detected gaps, and email outreach status.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <a href="/cron-harvest-leads.php?key=<?= urlencode($cronKey) ?>" target="_blank" class="dg-adm-btn">Run Harvester &rarr;</a>
              <a href="/cron-auto-outreach.php?key=<?= urlencode($cronKey) ?>" target="_blank" class="dg-adm-btn dg-adm-btn-dark">Run Outreach &rarr;</a>
            </div>
          </div>

          <div class="dg-adm-kpi-grid">
            <div class="dg-adm-kpi">
              <span class="dg-adm-kpi-label">Queued</span>
              <span class="dg-adm-kpi-val" style="color:#4f46e5;"><?= number_format($leadsQueuedCount) ?></span>
            </div>
            <div class="dg-adm-kpi">
              <span class="dg-adm-kpi-label">Sent</span>
              <span class="dg-adm-kpi-val" style="color:#059669;"><?= number_format($leadsSentCount) ?></span>
            </div>
            <div class="dg-adm-kpi">
              <span class="dg-adm-kpi-label">Failed</span>
              <span class="dg-adm-kpi-val" style="color:#e11d48;"><?= number_format($leadsFailedCount) ?></span>
            </div>
            <div class="dg-adm-kpi">
              <span class="dg-adm-kpi-label">Replied</span>
              <span class="dg-adm-kpi-val"><?= number_format($leadsRepliedCount) ?></span>
            </div>
          </div>

          
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:0 0 14px 0;padding:10px 14px;border:1px solid rgba(99,102,241,0.18);border-radius:12px;background:rgba(99,102,241,0.03);">
            <button type="button" onclick="runOutreachDryTest(this)" class="dg-adm-btn dg-adm-btn-dark" style="font-size:12px;padding:7px 14px;">Run Outreach Dry-Test</button>
            <span id="dgDryRunStatus" style="font-size:12px;color:#475569;">
              <?php
                try {
                  $lastDr = $pdo->query("SELECT summary, ran_at FROM cron_dry_runs WHERE job_name='cron-auto-outreach' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
                  if ($lastDr) {
                    echo htmlspecialchars($lastDr['summary'] . ' (' . $lastDr['ran_at'] . ')', ENT_QUOTES, 'UTF-8');
                  } else {
                    echo 'No dry-test recorded yet.';
                  }
                } catch (Throwable $e) { echo 'Click Run Outreach Dry-Test to verify queue & SMTP.'; }
              ?>
            </span>
          </div>
          <script>
          async function runOutreachDryTest(btn) {
            var orig = btn.textContent;
            var el = document.getElementById('dgDryRunStatus');
            btn.disabled = true;
            btn.textContent = 'Running...';
            try {
              var r = await fetch('/cron-auto-outreach.php?dry=1', { credentials: 'same-origin' });
              var raw = await r.text();
              var d = null;
              try { d = JSON.parse(raw); } catch (je) {}
              if (d && d.ok) {
                el.textContent = d.summary + ' (' + d.ran_at + ')';
                el.style.color = d.smtp_ready ? '#059669' : '#d97706';
              } else {
                el.textContent = 'Dry-test failed (HTTP ' + r.status + '): ' + (d && d.error ? d.error : raw.slice(0, 140));
                el.style.color = '#dc2626';
              }
            } catch (e) {
              el.textContent = 'Network error: ' + (e && e.message ? e.message : 'failed');
              el.style.color = '#dc2626';
            }
            btn.disabled = false;
            btn.textContent = orig;
          }
          </script>

<form method="POST" action="/admin?tab=leads" class="dg-adm-card" style="display:flex;flex-direction:column;gap:10px;">
            <input type="hidden" name="admin_action" value="bulk_add_leads">
            <div style="font-size:13px;font-weight:600;color:var(--adm-text);">Quick Add Leads (one per line: <code style="font-family:monospace;">domain,email,company</code>)</div>
            <textarea name="bulk_text" rows="3" placeholder="agency1.com,hello@agency1.com,Agency One&#10;agency2.co.uk,info@agency2.co.uk,Agency Two" style="width:100%;border-radius:8px;border:1px solid var(--adm-border);background:var(--adm-bg);color:var(--adm-text);padding:10px;font-size:12px;font-family:monospace;"></textarea>
<div><button type="submit" class="dg-adm-btn dg-adm-btn-dark">Add to Queue</button></div>
          </form>

          <form id="leads-filter-bar" method="GET" action="/admin#leads-filter-bar" class="dg-adm-card" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;padding:12px 16px;">
            <input type="hidden" name="tab" value="leads">
            <input type="text" name="lead_q" value="<?= htmlspecialchars($leadFilterSearch ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="Filter by domain, email, or company..." class="dg-adm-btn" style="flex:1;min-width:200px;text-align:left;font-weight:400;cursor:text;">
            <select name="lead_status" class="dg-adm-btn" style="padding-right:24px;">
              <option value="">All Statuses</option>
              <option value="queued" <?= ($leadFilterStatus ?? '') === 'queued' ? 'selected' : '' ?>>Queued</option>
              <option value="sent" <?= ($leadFilterStatus ?? '') === 'sent' ? 'selected' : '' ?>>Sent</option>
              <option value="failed" <?= ($leadFilterStatus ?? '') === 'failed' ? 'selected' : '' ?>>Failed</option>
              <option value="replied" <?= ($leadFilterStatus ?? '') === 'replied' ? 'selected' : '' ?>>Replied</option>
              <option value="opened" <?= ($leadFilterStatus ?? '') === 'opened' ? 'selected' : '' ?>>Opened</option>
              <option value="clicked" <?= ($leadFilterStatus ?? '') === 'clicked' ? 'selected' : '' ?>>Clicked</option>
            </select>
            <button type="submit" class="dg-adm-btn dg-adm-btn-dark">Apply Filter</button>
            <?php if (($leadFilterStatus ?? '') !== '' || ($leadFilterSearch ?? '') !== ''): ?>
              <a href="/admin?tab=leads#leads-filter-bar" class="dg-adm-btn">Reset</a>
            <?php endif; ?>
          </form>

                    <div class="dg-adm-card dg-adm-table-wrap-visible" style="padding:0;">
            <table class="dg-adm-table-modern">
              <colgroup>
                <col style="width: 28%;">
                <col style="width: 26%;">
                <col style="width: 18%;">
                <col style="width: 14%;">
                <col style="width: 14%;">
              </colgroup>
              <thead>
                <tr>
                  <th>Lead</th>
                  <th>GEO Score &amp; Top Gap</th>
                  <th>Status &amp; Engagement</th>
                  <th>Sent</th>
                  <th style="text-align:right;">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($autoLeadsList)): ?>
                  <tr><td colspan="5" style="text-align:center;color:var(--adm-muted);padding:36px;">No matching leads found.</td></tr>
                <?php else: foreach ($autoLeadsList as $lead):
                  $st = (string)($lead['status'] ?? 'queued');
                  $stClass = $st === 'sent' ? 'dg-adm-badge-ok' : ($st === 'failed' ? 'dg-adm-badge-alert' : '');
                  $oc = (int)($lead['open_count'] ?? 0);
                  $cc = (int)($lead['click_count'] ?? 0);
                  $sc = $lead['geo_score'] !== null ? (int)$lead['geo_score'] : null;
                  $scClass = $sc === null ? '' : ($sc >= 80 ? 'dg-score-high' : ($sc >= 50 ? 'dg-score-mid' : 'dg-score-low'));
                  $sentAt = !empty($lead['sent_at']) ? date('M j, H:i', strtotime((string)$lead['sent_at'])) : '—';
                ?>
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                        <span style="font-size:10px;font-family:monospace;color:var(--adm-muted);">#<?= (int)$lead['id'] ?></span>
                        <span style="font-weight:700;color:var(--adm-text);"><?= htmlspecialchars((string)$lead['domain'], ENT_QUOTES, 'UTF-8') ?></span>
                      </div>
                      <div style="font-size:11.5px;color:var(--adm-muted);margin-top:2px;"><?= htmlspecialchars((string)($lead['company_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                      <div style="font-size:11.5px;color:#4f46e5;margin-top:3px;"><?= htmlspecialchars((string)$lead['email'], ENT_QUOTES, 'UTF-8') ?></div>
                    </td>
                    <td>
                      <?php if ($sc !== null): ?>
                        <span class="dg-score-pill <?= $scClass ?>"><?= $sc ?>/100</span>
                      <?php else: ?>
                        <span style="font-size:11px;color:var(--adm-muted);font-weight:600;">Pending</span>
                      <?php endif; ?>
                      <div style="font-size:11.5px;color:var(--adm-muted);line-height:1.4;"><?= htmlspecialchars((string)($lead['top_gap'] ?? 'Pending audit'), ENT_QUOTES, 'UTF-8') ?></div>
                    </td>
                    <td>
                      <span class="dg-adm-badge <?= $stClass ?>" style="text-transform:uppercase;display:inline-block;margin-bottom:4px;"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></span>
                      <div style="font-size:11px;line-height:1.45;">
                        <?= $oc > 0 ? "<div style='color:#059669;font-weight:600;'>Opened {$oc}x</div>" : "<div style='color:var(--adm-muted);'>Not opened</div>" ?>
                        <?= $cc > 0 ? "<div style='color:#4f46e5;font-weight:700;'>Clicked {$cc}x</div>" : "<div style='color:var(--adm-muted);'>No clicks</div>" ?>
                      </div>
                    </td>
                    <td style="font-size:11.5px;color:var(--adm-muted);font-family:monospace;">
                      <?= htmlspecialchars($sentAt, ENT_QUOTES, 'UTF-8') ?>
                    </td>
                    <td style="text-align:right;">
                      <div class="dg-act-group">
                        <button type="button" class="dg-icon-btn is-sky" data-tip="Copy email" aria-label="Copy email" onclick="navigator.clipboard&&navigator.clipboard.writeText('<?= htmlspecialchars((string)$lead['email'], ENT_QUOTES, 'UTF-8') ?>');this.style.background='#0284c7';this.style.color='#fff';setTimeout(()=>{this.style.background='';this.style.color='';},900);">
                          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        </button>
                        <form method="POST" action="/admin?tab=leads#leads-filter-bar" style="margin:0;">
                          <input type="hidden" name="admin_action" value="requeue_lead">
                          <input type="hidden" name="lead_id" value="<?= (int)$lead['id'] ?>">
                          <button type="submit" class="dg-icon-btn is-indigo" data-tip="Re-queue for audit &amp; email" aria-label="Re-queue lead">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>
                          </button>
                        </form>
                        <form method="POST" action="/admin?tab=leads#leads-filter-bar" style="margin:0;">
                          <input type="hidden" name="admin_action" value="delete_lead">
                          <input type="hidden" name="lead_id" value="<?= (int)$lead['id'] ?>">
                          <button type="submit" class="dg-icon-btn is-danger" data-tip="Delete lead" aria-label="Delete lead">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

        <?php elseif ($activeTab === 'bugs'): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
              <h1 style="font-size:22px;font-weight:700;margin:0;">AI Bug Inbox</h1>
              <p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Auto-captured layout overflows, broken images, and runtime errors.</p>
            </div>
                        <button type="button" onclick="runAdminHealthCheck(this)" class="dg-adm-btn dg-adm-btn-dark">Run Health Check</button>
            <form method="POST" action="/admin?tab=bugs">
              <input type="hidden" name="admin_action" value="clear_resolved_bugs">
              <button type="submit" style="background:#4f46e5 !important;color:#ffffff !important;border:1px solid #4338ca !important;padding:8px 16px;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap;">Clear Resolved</button>
            </form>
          </div>
          <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
            <table class="dg-adm-table">
              <thead><tr><th>Type</th><th>Page / Env</th><th>Detail</th><th>Hits</th><th style="text-align:right;">Action</th></tr></thead>
              <tbody>
                <?php if (empty($capturedBugs)): ?>
                  <tr><td colspan="5" style="text-align:center;color:var(--adm-muted);padding:32px;">No bugs captured yet.</td></tr>
                <?php else: foreach ($capturedBugs as $bug):
                  $bId = (string)($bug['id'] ?? '');
                  $bStatus = (string)($bug['status'] ?? 'open');
                  $bFixJson = htmlspecialchars(json_encode($bug['ai_fix'] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'null', ENT_QUOTES, 'UTF-8');
                ?>
                  <tr>
                    <td><span class="dg-adm-badge dg-adm-badge-alert"><?= htmlspecialchars((string)($bug['type'] ?? 'bug'), ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td><div style="font-family:monospace;font-size:12px;"><?= htmlspecialchars((string)($bug['page'] ?? '/'), ENT_QUOTES, 'UTF-8') ?></div><div style="font-size:11px;color:var(--adm-muted);"><?= htmlspecialchars((string)($bug['lang'] ?? 'en'), ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars((string)($bug['theme'] ?? 'dark'), ENT_QUOTES, 'UTF-8') ?></div></td>
                    <td style="max-width:340px;font-size:12px;"><?= htmlspecialchars((string)($bug['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)($bug['hits'] ?? 1) ?>x</td>
                    <td style="text-align:right;white-space:nowrap;">
                      <button type="button" data-bug-id="<?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?>" data-existing-fix="<?= $bFixJson ?>" onclick="generateOrViewAiFix(this)" class="dg-adm-btn dg-adm-btn-dark"><?= !empty($bug['ai_fix']) ? 'View Fix' : 'AI Fix' ?></button>
                      <?php if ($bStatus !== 'resolved'): ?>
                        <form method="POST" action="/admin?tab=bugs" style="display:inline;"><input type="hidden" name="admin_action" value="resolve_bug"><input type="hidden" name="bug_id" value="<?= htmlspecialchars($bId, ENT_QUOTES, 'UTF-8') ?>"><button type="submit" class="dg-icon-btn is-success" data-tip="Mark bug as resolved" aria-label="Resolve"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></button></form>
                      <?php else: ?><span class="dg-adm-badge dg-adm-badge-ok">Resolved</span><?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

        <?php elseif ($activeTab === 'queries'): ?>
          <div><h1 style="font-size:22px;font-weight:700;margin:0;">Channel &amp; Tool Queries</h1><p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Every @handle, comparison pair, and domain queried.</p></div>
          <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
            <table class="dg-adm-table">
              <thead><tr><th>Route</th><th>Query</th><th>Count</th><th>Users</th><th>Last Seen</th><th style="text-align:right;">Logs</th></tr></thead>
              <tbody>
                <?php if (empty($pageQueryBreakdown)): ?>
                  <tr><td colspan="6" style="text-align:center;color:var(--adm-muted);padding:32px;">No queries recorded yet.</td></tr>
                <?php else: foreach ($pageQueryBreakdown as $pq): ?>
                  <tr>
                    <td><span style="font-family:monospace;font-size:12px;"><?= htmlspecialchars((string)$pq['page_path'], ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td style="font-weight:600;"><?= htmlspecialchars((string)$pq['action_detail'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= number_format((int)$pq['query_count']) ?></td>
                    <td><?= number_format((int)$pq['unique_users']) ?></td>
                    <td style="font-size:12px;color:var(--adm-muted);font-family:monospace;"><?= htmlspecialchars((string)$pq['last_queried_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="text-align:right;"><a href="/admin?tab=activity&visitor=<?= urlencode((string)$pq['action_detail']) ?>" class="dg-icon-btn is-sky" data-tip="View matching logs" aria-label="View"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></a></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

        <?php elseif ($activeTab === 'handles'):
          $hPlat = strtolower(trim((string)($_GET['platform'] ?? '')));
        ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
              <h1 style="font-size:22px;font-weight:700;margin:0;">Unique Searched Handles &amp; Domains</h1>
              <p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Every unique YouTube @handle, Instagram @handle, and website domain searched across your site.</p>
            </div>
            <form method="GET" action="/admin" style="display:flex;gap:8px;flex-wrap:wrap;">
              <input type="hidden" name="tab" value="handles">
              <input type="hidden" name="visitor" value="<?= htmlspecialchars($filterVisitor, ENT_QUOTES, 'UTF-8') ?>">
              <select name="platform" class="dg-adm-btn" style="padding-right:24px;">
                <option value="">All Platforms</option>
                <option value="youtube" <?= $hPlat === 'youtube' ? 'selected' : '' ?>>YouTube</option>
                <option value="instagram" <?= $hPlat === 'instagram' ? 'selected' : '' ?>>Instagram</option>
                <option value="website" <?= $hPlat === 'website' ? 'selected' : '' ?>>Website</option>
              </select>
              <button type="submit" class="dg-adm-btn dg-adm-btn-dark">Filter</button>
              <?php if ($hPlat !== '' || $filterVisitor !== ''): ?>
                <a href="/admin?tab=handles" class="dg-adm-btn">Reset</a>
              <?php endif; ?>
            </form>
          </div>
          <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
            <table class="dg-adm-table">
              <thead><tr><th>Platform</th><th>Handle / Domain</th><th>Searches</th><th>Last Page</th><th>First Seen</th><th>Last Seen</th></tr></thead>
              <tbody>
                <?php if (empty($uniqueHandlesReport)): ?>
                  <tr><td colspan="6" style="text-align:center;color:var(--adm-muted);padding:32px;">No unique handles or domains tracked yet.</td></tr>
                <?php else: foreach ($uniqueHandlesReport as $uh):
                  $pl = (string)($uh['platform'] ?? 'youtube');
                  $badgeStyle = $pl === 'youtube' ? 'background:#fee2e2;color:#b91c1c;' : ($pl === 'instagram' ? 'background:#fce7f3;color:#be185d;' : 'background:#e0f2fe;color:#0369a1;');
                ?>
                  <tr>
                    <td><span class="dg-adm-badge" style="text-transform:uppercase;<?= $badgeStyle ?>"><?= htmlspecialchars($pl, ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td style="font-weight:700;"><?= htmlspecialchars((string)$uh['display_target'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><strong><?= number_format((int)$uh['search_count']) ?></strong></td>
                    <td style="font-family:monospace;font-size:12px;"><?= htmlspecialchars((string)$uh['last_source_page'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="font-size:12px;color:var(--adm-muted);font-family:monospace;"><?= htmlspecialchars((string)$uh['first_seen_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="font-size:12px;color:var(--adm-muted);font-family:monospace;"><?= htmlspecialchars((string)$uh['last_seen_at'], ENT_QUOTES, 'UTF-8') ?></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

        <?php elseif ($activeTab === 'guests'): ?>
          <div><h1 style="font-size:22px;font-weight:700;margin:0;">Human Guests</h1><p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Unique visitor profiles with bots excluded.</p>

<div id="dg-guest-pro-bar" style="display:flex;flex-direction:column;gap:10px;margin:12px 0 14px 0;">
  <div id="dg-guest-kpis" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;">
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;">
      <div style="font-size:11px;color:#64748b;font-weight:600;">Visible Guests</div>
      <div id="dg-gk-total" style="font-size:20px;font-weight:800;color:#0f172a;">—</div>
    </div>
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;">
      <div style="font-size:11px;color:#047857;font-weight:600;">High-Intent (3+ events)</div>
      <div id="dg-gk-hot" style="font-size:20px;font-weight:800;color:#059669;">—</div>
    </div>
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;">
      <div style="font-size:11px;color:#d97706;font-weight:600;">Cloud / Datacenter IPs</div>
      <div id="dg-gk-cloud" style="font-size:20px;font-weight:800;color:#d97706;">—</div>
    </div>
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;">
      <div style="font-size:11px;color:#4f46e5;font-weight:600;">Unique IPs</div>
      <div id="dg-gk-uniq" style="font-size:20px;font-weight:800;color:#4f46e5;">—</div>
    </div>
  </div>
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
      <button type="button" data-gf="all" class="dg-gf-btn" style="padding:5px 11px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid #4f46e5;background:#4f46e5;color:#fff;cursor:pointer;">All</button>
      <button type="button" data-gf="hot" class="dg-gf-btn" style="padding:5px 11px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid #cbd5e1;background:#fff;color:#334155;cursor:pointer;">High-Intent (3+)</button>
      <button type="button" data-gf="hide_cloud" class="dg-gf-btn" style="padding:5px 11px;border-radius:8px;font-size:12px;font-weight:600;border:1px solid #cbd5e1;background:#fff;color:#334155;cursor:pointer;">Hide Cloud / Repeat IPs</button>
    </div>
    <button type="button" id="dg-guest-export-csv" style="padding:5px 12px;border-radius:8px;font-size:12px;font-weight:700;border:1px solid #cbd5e1;background:#fff;color:#0f172a;cursor:pointer;">Export CSV &darr;</button>
  </div>
</div>
<script>
(function(){
  if (!window.location.search.includes('tab=guests')) return;
  var bar = document.getElementById('dg-guest-pro-bar');
  if (!bar) return;
  var table = bar.nextElementSibling;
  while (table && table.tagName !== 'TABLE') {
    var inner = table.querySelector && table.querySelector('table');
    if (inner) { table = inner; break; }
    table = table.nextElementSibling;
  }
  if (!table) return;
  var rows = Array.prototype.slice.call(table.querySelectorAll('tbody tr'));
  var ipCounts = {};
  rows.forEach(function(tr){
    var m = (tr.innerText || '').match(/\b(?:\d{1,3}\.){3}\d{1,3}\b/);
    if (m) ipCounts[m[0]] = (ipCounts[m[0]] || 0) + 1;
  });

  var hot = 0, cloud = 0, uniq = Object.keys(ipCounts).length;
  rows.forEach(function(tr){
    var txt = tr.innerText || '';
    var ipM = txt.match(/\b(?:\d{1,3}\.){3}\d{1,3}\b/);
    var ip = ipM ? ipM[0] : '';
    var tds = tr.querySelectorAll('td');
    var evVal = tds[3] ? parseInt((tds[3].innerText || '0').replace(/[^0-9]/g,''), 10) : 0;
    var isCloud = ip && (ipCounts[ip] > 1 || /^(54\.|52\.|18\.|3\.|34\.|35\.|157\.245\.)/.test(ip));
    tr.dataset.ev = evVal;
    tr.dataset.cloud = isCloud ? '1' : '0';
    tr.dataset.ip = ip;
    if (evVal >= 3) hot++;
    if (isCloud) cloud++;

    // Add Intent Badge + Copy IP inside Guest ID cell
    if (tds[0] && !tds[0].querySelector('.dg-intent-badge')) {
      var badge = document.createElement('span');
      badge.className = 'dg-intent-badge';
      badge.style.cssText = 'display:inline-block;margin-left:6px;padding:1px 6px;border-radius:6px;font-size:10px;font-weight:700;vertical-align:middle;';
      if (isCloud) {
        badge.textContent = 'Cloud/Bot?';
        badge.style.background = '#fef3c7'; badge.style.color = '#b45309';
      } else if (evVal >= 10) {
        badge.textContent = 'Hot';
        badge.style.background = '#d1fae5'; badge.style.color = '#065f46';
      } else if (evVal >= 3) {
        badge.textContent = 'Warm';
        badge.style.background = '#e0e7ff'; badge.style.color = '#3730a3';
      } else {
        badge.textContent = 'Casual';
        badge.style.background = '#f1f5f9'; badge.style.color = '#64748b';
      }
      var firstEl = tds[0].querySelector('div, span') || tds[0];
      firstEl.appendChild(badge);
    }
    if (ip && tds[0] && !tds[0].querySelector('.dg-copy-ip')) {
      var cb = document.createElement('button');
      cb.type = 'button';
      cb.className = 'dg-copy-ip';
      cb.textContent = 'Copy IP';
      cb.style.cssText = 'margin-left:6px;font-size:10px;padding:1px 5px;border-radius:5px;border:1px solid #cbd5e1;background:#fff;color:#334155;cursor:pointer;';
      cb.onclick = function(){ navigator.clipboard && navigator.clipboard.writeText(ip); cb.textContent='Copied!'; setTimeout(function(){cb.textContent='Copy IP';},1200); };
      tds[0].appendChild(cb);
    }
  });

  document.getElementById('dg-gk-total').textContent = rows.length;
  document.getElementById('dg-gk-hot').textContent = hot;
  document.getElementById('dg-gk-cloud').textContent = cloud;
  document.getElementById('dg-gk-uniq').textContent = uniq;

  document.querySelectorAll('.dg-gf-btn').forEach(function(b){
    b.addEventListener('click', function(){
      document.querySelectorAll('.dg-gf-btn').forEach(function(x){
        x.style.background = '#fff'; x.style.color = '#334155'; x.style.borderColor = '#cbd5e1';
      });
      b.style.background = '#4f46e5'; b.style.color = '#fff'; b.style.borderColor = '#4f46e5';
      var f = b.dataset.gf, vis = 0;
      rows.forEach(function(tr){
        var show = true;
        if (f === 'hot') show = (parseInt(tr.dataset.ev, 10) >= 3);
        if (f === 'hide_cloud') show = (tr.dataset.cloud !== '1');
        tr.style.display = show ? '' : 'none';
        if (show) vis++;
      });
      document.getElementById('dg-gk-total').textContent = vis;
    });
  });

  var exp = document.getElementById('dg-guest-export-csv');
  if (exp) exp.addEventListener('click', function(){
    var lines = ['Guest ID,IP,Location,Device,Events,Last Active,Type'];
    rows.forEach(function(tr){
      if (tr.style.display === 'none') return;
      var tds = tr.querySelectorAll('td');
      var gid = tds[0] ? tds[0].innerText.split('\n')[0].trim().replace(/,/g,' ') : '';
      var loc = tds[1] ? tds[1].innerText.replace(/\n/g,' ').trim().replace(/,/g,' ') : '';
      var dev = tds[2] ? tds[2].innerText.replace(/\n/g,' ').trim().replace(/,/g,' ') : '';
      var ev  = tr.dataset.ev || '0';
      var la  = tds[4] ? tds[4].innerText.replace(/\n/g,' ').trim().replace(/,/g,' ') : '';
      var tp  = tr.dataset.cloud === '1' ? 'Cloud/Bot?' : (parseInt(ev,10) >= 3 ? 'High-Intent' : 'Casual');
      lines.push([gid, tr.dataset.ip || '', loc, dev, ev, la, tp].join(','));
    });
    var blob = new Blob([lines.join('\n')], {type:'text/csv'});
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'human-guests-' + new Date().toISOString().slice(0,10) + '.csv';
    a.click();
  });
})();
</script>

</div>
          <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
            <table class="dg-adm-table">
              <thead><tr><th>Guest ID</th><th>Location</th><th>Device</th><th>Events</th><th>Last Active</th><th style="text-align:right;">Journey</th></tr></thead>
              <tbody>
                <?php if (empty($guestProfiles)): ?>
                  <tr><td colspan="6" style="text-align:center;color:var(--adm-muted);padding:32px;">No guests recorded yet.</td></tr>
                <?php else: foreach ($guestProfiles as $g):
                  $geoLine = trim(implode(', ', array_filter([$g['city_name'], $g['country_name']])));
                ?>
                  <tr>
                    <td><div style="font-family:monospace;font-size:12px;font-weight:600;"><?= htmlspecialchars((string)$g['visitor_uid'], ENT_QUOTES, 'UTF-8') ?></div><div style="font-size:11px;color:var(--adm-muted);font-family:monospace;"><?= htmlspecialchars((string)$g['ip_address'], ENT_QUOTES, 'UTF-8') ?></div></td>
                    <td><?= htmlspecialchars($geoLine ?: 'Unknown', ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="font-size:12px;color:var(--adm-muted);"><?= htmlspecialchars((string)$g['device_info'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= (int)$g['event_count'] ?></td>
                    <td style="font-size:12px;color:var(--adm-muted);font-family:monospace;"><?= htmlspecialchars((string)$g['last_seen_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="text-align:right;"><a href="/admin?tab=activity&visitor=<?= urlencode((string)$g['visitor_uid']) ?>" class="dg-icon-btn is-sky" data-tip="Inspect guest journey" aria-label="Inspect"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></a></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>

        <?php elseif ($activeTab === 'users'): ?>
          <div><h1 style="font-size:22px;font-weight:700;margin:0;">Registered Members</h1><p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Manage accounts, logins, and admin permissions.</p></div>
          <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
            <table class="dg-adm-table">
              <thead><tr><th>User</th><th>Role</th><th>Logins</th><th>Actions</th><th>Last Login</th><th style="text-align:right;">Manage</th></tr></thead>
              <tbody>
                <?php foreach ($usersReport as $uRow): ?>
                  <tr>
                    <td><div style="font-weight:600;"><?= htmlspecialchars($uRow['full_name'], ENT_QUOTES, 'UTF-8') ?></div><div style="font-size:12px;color:var(--adm-muted);"><?= htmlspecialchars($uRow['email'], ENT_QUOTES, 'UTF-8') ?></div></td>
                    <td><span class="dg-adm-badge <?= ($uRow['role'] ?? 'user') === 'admin' ? 'dg-adm-badge-ok' : '' ?>"><?= strtoupper(htmlspecialchars($uRow['role'] ?? 'user', ENT_QUOTES, 'UTF-8')) ?></span></td>
                    <td><?= (int)$uRow['login_count'] ?></td>
                    <td><?= (int)$uRow['total_actions'] ?></td>
                    <td style="font-size:12px;color:var(--adm-muted);font-family:monospace;"><?= htmlspecialchars((string)($uRow['last_login_at'] ?: $uRow['created_at']), ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                      <a href="/admin?tab=activity&visitor=<?= urlencode((string)$uRow['email']) ?>" class="dg-icon-btn is-sky" data-tip="View member activity" aria-label="Activity"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></a>
                      <?php if ((int)$uRow['id'] !== (int)$adminUser['id']): ?>
                        <form method="POST" action="/admin?tab=users" style="display:inline;"><input type="hidden" name="admin_action" value="toggle_role"><input type="hidden" name="target_user_id" value="<?= (int)$uRow['id'] ?>"><input type="hidden" name="new_role" value="<?= ($uRow['role'] ?? 'user') === 'admin' ? 'user' : 'admin' ?>"><button type="submit" class="dg-adm-btn"><?= ($uRow['role'] ?? 'user') === 'admin' ? 'Demote' : 'Make Admin' ?></button></form>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>

        <?php elseif ($activeTab === 'ui-audit'): ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div>
              <h1 style="font-size:22px;font-weight:700;margin:0;">UI &amp; UX Audit</h1>
              <p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Automatically detect oversized icons, header/sidebar overlaps, stacked buttons, horizontal overflow, and broken images across routes.</p>
            </div>
            <button type="button" id="dg-run-ui-audit-btn" onclick="runLiveUiAudit(this)" class="dg-adm-btn dg-adm-btn-dark">Run UI Audit &rarr;</button>
          </div>

          <div class="dg-adm-card" style="display:flex;flex-direction:column;gap:12px;">
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">
              <div style="font-size:13px;font-weight:700;color:var(--adm-text);">Automated Checks</div>
              <span id="dg-ui-audit-status" style="font-size:12px;color:var(--adm-muted);">Click &ldquo;Run UI Audit&rdquo; to scan key pages in a hidden sandbox frame.</span>
            </div>
            <div style="overflow-x:auto;">
              <table class="dg-adm-table">
                <thead><tr><th>Route</th><th>HTTP</th><th>Overflow</th><th>Big SVGs</th><th>Overlap</th><th>Stacked Btns</th><th>Status</th></tr></thead>
                <tbody id="dg-ui-audit-tbody">
                  <tr><td colspan="7" style="text-align:center;color:var(--adm-muted);padding:24px;">Ready to scan.</td></tr>
                </tbody>
              </table>
            </div>
          </div>
          <iframe id="dg-ui-audit-frame" title="UI Audit Sandbox" style="position:fixed;left:-9999px;top:-9999px;width:1280px;height:800px;border:0;visibility:hidden;"></iframe>
          <script>
          async function runLiveUiAudit(btn) {
            var routes = ['/', '/compare', '/revenue-estimator', '/outliers-seo', '/growth-forecaster', '/top-channels', '/directory', '/pricing', '/geo-audit', '/admin?tab=overview', '/admin?tab=leads', '/admin?tab=guests', '/admin?tab=activity'];
            var tbody = document.getElementById('dg-ui-audit-tbody');
            var statusEl = document.getElementById('dg-ui-audit-status');
            var frame = document.getElementById('dg-ui-audit-frame');
            btn.disabled = true;
            tbody.innerHTML = '';

            for (var i = 0; i < routes.length; i++) {
              var route = routes[i];
              statusEl.textContent = 'Scanning ' + (i + 1) + '/' + routes.length + ': ' + route;
              var httpStatus = 0, overflow = false, bigSvgs = 0, overlap = false, stacked = 0;

              try {
                var resp = await fetch(route, { credentials: 'same-origin' });
                httpStatus = resp.status;
                if (resp.ok) {
                  await new Promise(function (resolve) {
                    var timer = setTimeout(resolve, 4000);
                    frame.onload = function () { clearTimeout(timer); setTimeout(resolve, 450); };
                    frame.src = route;
                  });
                  var doc = frame.contentDocument || (frame.contentWindow && frame.contentWindow.document);
                  if (doc && doc.documentElement) {
                    overflow = doc.documentElement.scrollWidth > (frame.contentWindow.innerWidth + 4);
                    doc.querySelectorAll('table svg, .dg-icon-btn svg').forEach(function (svg) {
                      var r = svg.getBoundingClientRect();
                      if (r.width > 48 || r.height > 48) bigSvgs++;
                    });
                    var hdr = doc.querySelector('header');
                    var aside = doc.querySelector('.dg-adm-aside');
                    if (hdr && aside) {
                      var hr = hdr.getBoundingClientRect();
                      var ar = aside.getBoundingClientRect();
                      var pt = parseFloat(frame.contentWindow.getComputedStyle(aside).paddingTop || '0');
                      if (ar.top < hr.bottom - 2 && pt < hr.height - 2) overlap = true;
                    }
                    doc.querySelectorAll('.dg-act-group').forEach(function (grp) {
                      var btns = grp.querySelectorAll('button, a');
                      if (btns.length >= 2) {
                        var r0 = btns[0].getBoundingClientRect();
                        var r1 = btns[1].getBoundingClientRect();
                        if (Math.abs(r0.top - r1.top) > 12 && Math.abs(r0.left - r1.left) < 12) stacked++;
                      }
                    });
                  }
                }
              } catch (e) {}

              var ok = (httpStatus >= 200 && httpStatus < 400) && !overflow && bigSvgs === 0 && !overlap && stacked === 0;
              var tr = document.createElement('tr');
              tr.innerHTML =
                '<td style="font-family:monospace;font-size:12px;"><a href="' + route + '" target="_blank" style="color:#4f46e5;text-decoration:none;">' + route + '</a></td>' +
                '<td>' + (httpStatus || 'ERR') + '</td>' +
                '<td>' + (overflow ? '<span class="dg-adm-badge dg-adm-badge-alert">Yes</span>' : '<span class="dg-adm-badge dg-adm-badge-ok">No</span>') + '</td>' +
                '<td>' + (bigSvgs > 0 ? '<span class="dg-adm-badge dg-adm-badge-alert">' + bigSvgs + '</span>' : '0') + '</td>' +
                '<td>' + (overlap ? '<span class="dg-adm-badge dg-adm-badge-alert">Yes</span>' : '<span class="dg-adm-badge dg-adm-badge-ok">No</span>') + '</td>' +
                '<td>' + (stacked > 0 ? '<span class="dg-adm-badge dg-adm-badge-alert">' + stacked + '</span>' : '0') + '</td>' +
                '<td>' + (ok ? '<span class="dg-adm-badge dg-adm-badge-ok">Pass</span>' : '<span class="dg-adm-badge dg-adm-badge-alert">Check</span>') + '</td>';
              tbody.appendChild(tr);
            }
            statusEl.textContent = 'Completed scan of ' + routes.length + ' routes.';
            btn.disabled = false;
          }
          </script>

        <?php else: ?>
          <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <div><h1 style="font-size:22px;font-weight:700;margin:0;">Activity Log</h1><p style="font-size:13px;color:var(--adm-muted);margin:4px 0 0;">Latest 250 visitor, query, error, and bot events.</p></div>
            <form method="GET" action="/admin" style="display:flex;gap:8px;flex-wrap:wrap;">
              <input type="hidden" name="tab" value="activity">
              <input type="hidden" name="visitor" value="<?= htmlspecialchars($filterVisitor, ENT_QUOTES, 'UTF-8') ?>">
              <select name="scope" class="dg-adm-btn" style="padding-right:24px;">
                <option value="">All Traffic</option>
                <option value="guest" <?= $filterScope === 'guest' ? 'selected' : '' ?>>Human Guests</option>
                <option value="member" <?= $filterScope === 'member' ? 'selected' : '' ?>>Members</option>
                <option value="bot" <?= $filterScope === 'bot' ? 'selected' : '' ?>>Bots</option>
                <option value="errors" <?= $filterScope === 'errors' ? 'selected' : '' ?>>Errors</option>
              </select>
              <button type="submit" class="dg-adm-btn dg-adm-btn-dark">Apply</button>
              <?php if ($filterVisitor !== '' || $filterScope !== '' || $filterType !== '' || $filterPage !== ''): ?>
                <a href="/admin?tab=activity" class="dg-adm-btn">Reset</a>
              <?php endif; ?>
            </form>
          </div>
          <div class="dg-adm-card" style="padding:0;overflow-x:auto;">
            <table class="dg-adm-table">
              <thead><tr><th>Time</th><th>Visitor</th><th>Action</th><th>Detail</th><th style="text-align:right;">JSON</th></tr></thead>
              <tbody>
                <?php if (empty($activityLogs)): ?>
                  <tr><td colspan="5" style="text-align:center;color:var(--adm-muted);padding:32px;">No matching events found.</td></tr>
                <?php else: foreach ($activityLogs as $log):
                  $vType = (string)($log['visitor_type'] ?? 'guest');
                  $actType = (string)$log['action_type'];
                  $isErr = (strpos($actType, 'error') !== false || strpos($actType, 'http_') === 0);
                ?>
                  <tr>
                    <td style="font-size:12px;color:var(--adm-muted);font-family:monospace;white-space:nowrap;"><?= htmlspecialchars((string)$log['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="font-size:12px;font-family:monospace;"><?= $vType === 'member' || $vType === 'admin' ? htmlspecialchars((string)$log['user_name'], ENT_QUOTES, 'UTF-8') : htmlspecialchars((string)($log['visitor_uid'] ?: strtoupper($vType)), ENT_QUOTES, 'UTF-8') ?></td>
                    <td><span class="dg-adm-badge <?= $isErr ? 'dg-adm-badge-alert' : '' ?>"><?= htmlspecialchars($actType, ENT_QUOTES, 'UTF-8') ?></span></td>
                    <td style="max-width:340px;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="<?= htmlspecialchars((string)$log['action_detail'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$log['action_detail'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td style="text-align:right;">
                      <?php if (!empty($log['context_json'])): ?>
                        <button type="button" data-json-record="<?= htmlspecialchars((string)$log['context_json'], ENT_QUOTES, 'UTF-8') ?>" onclick="openJsonModal(this)" class="dg-icon-btn is-amber" data-tip="Inspect telemetry JSON" aria-label="JSON"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg></button>
                      <?php else: ?>—<?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Modals (v2.2.122 — Guaranteed Floating Popup Overlay) -->
<style>
  .dg-adm-modal-overlay {
    position: fixed !important;
    inset: 0 !important;
    z-index: 99990 !important;
    background: rgba(15, 23, 42, 0.55) !important;
    backdrop-filter: blur(4px) !important;
    -webkit-backdrop-filter: blur(4px) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 20px !important;
  }
  .dg-adm-modal-overlay.is-hidden {
    display: none !important;
  }
  .dg-adm-modal-box {
    width: 100% !important;
    max-width: 680px !important;
    max-height: 85vh !important;
    display: flex !important;
    flex-direction: column !important;
    border-radius: 16px !important;
    background: var(--adm-surface, #ffffff) !important;
    border: 1px solid var(--adm-border, #e2e8f0) !important;
    box-shadow: 0 24px 60px -12px rgba(15, 23, 42, 0.35) !important;
    padding: 20px !important;
    gap: 12px !important;
    overflow: hidden !important;
  }
  .dg-adm-modal-pre {
    margin: 0 !important;
    padding: 14px 16px !important;
    border-radius: 10px !important;
    background: #0f172a !important;
    color: #34d399 !important;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace !important;
    font-size: 12px !important;
    line-height: 1.55 !important;
    overflow: auto !important;
    max-height: 60vh !important;
    border: 1px solid rgba(148, 163, 184, 0.2) !important;
  }
</style>

<div id="json-inspect-modal" class="dg-adm-modal-overlay is-hidden" onclick="if (event.target === this) this.classList.add('is-hidden');">
  <div class="dg-adm-modal-box" role="dialog" aria-modal="true" aria-label="Telemetry JSON">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
      <h3 style="margin:0;font-size:12px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#4f46e5;">Telemetry JSON</h3>
      <div style="display:flex;gap:8px;align-items:center;">
        <button type="button" onclick="var b=this;navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('json-inspect-body').textContent||'');b.textContent='Copied!';setTimeout(function(){b.textContent='Copy';},1000);" class="dg-adm-btn">Copy</button>
        <button type="button" onclick="document.getElementById('json-inspect-modal').classList.add('is-hidden')" class="dg-adm-btn">Close</button>
      </div>
    </div>
    <pre id="json-inspect-body" class="dg-adm-modal-pre"></pre>
  </div>
</div>

<div id="ai-fix-modal" class="dg-adm-modal-overlay is-hidden" onclick="if (event.target === this) this.classList.add('is-hidden');">
  <div class="dg-adm-modal-box" role="dialog" aria-modal="true" aria-label="AI Suggested Fix">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
      <div>
        <h3 style="margin:0;font-size:12px;font-weight:800;letter-spacing:0.06em;text-transform:uppercase;color:#4f46e5;">AI Suggested Fix</h3>
        <p id="ai-fix-meta" style="margin:2px 0 0;font-size:12px;color:var(--adm-muted);"></p>
      </div>
      <button type="button" onclick="document.getElementById('ai-fix-modal').classList.add('is-hidden')" class="dg-adm-btn">Close</button>
    </div>
    <p id="ai-fix-summary" style="margin:0;font-size:13px;color:var(--adm-text);"></p>
    <pre id="ai-fix-code" class="dg-adm-modal-pre"></pre>
  </div>
</div>

<script>
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
      var s = document.getElementById('dg-adm-search-input');
      if (s) { e.preventDefault(); s.focus(); }
    }
  });
    document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var jm = document.getElementById('json-inspect-modal');
      var am = document.getElementById('ai-fix-modal');
      if (jm) jm.classList.add('is-hidden');
      if (am) am.classList.add('is-hidden');
    }
  });
  function openJsonModal(btn) {
    var raw = btn.getAttribute('data-json-record') || '{}';
    try { raw = JSON.stringify(JSON.parse(raw), null, 2); } catch (e) {}
    document.getElementById('json-inspect-body').textContent = raw;
    document.getElementById('json-inspect-modal').classList.remove('is-hidden');
  }
  function showAiFixModal(bugId, fixObj) {
    document.getElementById('ai-fix-meta').textContent = bugId + (fixObj && fixObj.target_file ? (' • Target: ' + fixObj.target_file) : '');
    document.getElementById('ai-fix-summary').textContent = (fixObj && fixObj.summary) ? fixObj.summary : 'Suggested patch:';
    document.getElementById('ai-fix-code').textContent = (fixObj && fixObj.code_patch) ? fixObj.code_patch : '';
    document.getElementById('ai-fix-modal').classList.remove('is-hidden');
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
        btn.disabled = false; btn.textContent = 'View Fix';
        if (d && d.ok && d.ai_fix) { btn.setAttribute('data-existing-fix', JSON.stringify(d.ai_fix)); showAiFixModal(bugId, d.ai_fix); }
        else console.error((d && d.error) ? d.error : 'Could not generate fix.');
      })
      .catch(function () { btn.disabled = false; btn.textContent = orig; console.error('Network error.'); });
  }
</script>


<script>
(function () {
  var bar = document.getElementById('leads-filter-bar');
  if (!bar) return;
  bar.style.scrollMarginTop = '120px';

  var params = new URLSearchParams(window.location.search);
  if (params.has('lead_status') || params.has('lead_q') || window.location.hash === '#leads-filter-bar') {
    bar.scrollIntoView({ behavior: 'instant', block: 'start' });
  }

  var sel = bar.querySelector('select[name="lead_status"]');
  if (sel) {
    sel.addEventListener('change', function () {
      bar.submit();
    });
  }
})();
</script>


<script>
async function runAdminHealthCheck(btn) {
  var orig = btn.textContent;
  btn.disabled = true;
  var routes = <?php
    $skip = [
      'api.php','geo-api.php','auth.php','db.php','config.php','plan-guard.php',
      'activity-logger.php','track.php','sitemap.php','domain-check.php',
      'header.php','footer.php','faq-section.php','seo-channel-meta.php',
      'admin.php','admin-subscriptions.php','admin-leads.php','logout.php',
      'setup-admin.php','webhook.php','error-tracker.php','domain-api.php','seo-landing.php','seed-seo-pages.php','seed-seo-niches.php'
    ];
    $dynRoutes = ['/'];
    foreach (glob(__DIR__ . '/*.php') ?: [] as $f) {
      $bn = basename($f);
      if (in_array($bn, $skip, true) || str_starts_with($bn, 'cron-') || $bn === 'index.php') continue;
      $dynRoutes[] = '/' . preg_replace('/\.php$/', '', $bn);
    }
    $dynRoutes[] = '/api.php?q=@dgbhaktideep';
    sort($dynRoutes);
    echo json_encode(array_values(array_unique($dynRoutes)));
  ?>;
  btn.textContent = 'Scanning ' + (Array.isArray(routes) ? routes.length : 0) + ' routes...';
  var issues = 0;
  for (var i = 0; i < (Array.isArray(routes) ? routes.length : 0); i++) {
    var u = routes[i];
    try {
      var r = await fetch(u, { credentials: 'same-origin' });
      var txt = await r.text();
      var hasPhpErr = /<b>\s*(?:Parse error|Fatal error|Warning)\s*<\/b>\s*:|Uncaught (?:Error|PDOException|TypeError|Exception)\b/i.test(txt);
      if (!r.ok || hasPhpErr) {
        issues++;
        await fetch('/api.php?action=log_bug', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            type: hasPhpErr ? 'php_error' : 'http_' + r.status,
            severity: 'high',
            message: (hasPhpErr ? 'PHP Error detected' : 'HTTP ' + r.status) + ' on ' + u,
            selector: 'admin_health_check',
            page: u,
            lang: 'en',
            theme: document.documentElement.getAttribute('data-theme') || 'light',
            viewport: 'server-check'
          })
        });
      }
    } catch (e) {
      issues++;
    }
  }
  btn.disabled = false;
  btn.textContent = orig;
  if (issues === 0) {
    console.log('Health check passed: all routes OK.');
  } else {
    console.log('Health check found ' + issues + ' issue(s).');
    window.location.reload();
  }
}
</script>

<script>
(function () {
  function syncAdminSidebarTop() {
    var aside = document.querySelector('.dg-adm-aside');
    var hdr = document.querySelector('header');
    if (!aside) return;
    if (window.innerWidth < 960) {
      aside.style.removeProperty('top');
      aside.style.removeProperty('padding-top');
      return;
    }
    var h = hdr ? Math.ceil(hdr.getBoundingClientRect().height) : 0;
    aside.style.setProperty('top', '0px', 'important');
    aside.style.setProperty('padding-top', (h + 16) + 'px', 'important');
  }
  syncAdminSidebarTop();
  requestAnimationFrame(syncAdminSidebarTop);
  document.addEventListener('DOMContentLoaded', syncAdminSidebarTop);
  window.addEventListener('load', syncAdminSidebarTop);
  window.addEventListener('resize', syncAdminSidebarTop, { passive: true });
  if (typeof ResizeObserver !== 'undefined') {
    var hdr = document.querySelector('header');
    if (hdr) new ResizeObserver(syncAdminSidebarTop).observe(hdr);
  }
})();
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
