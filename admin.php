<div style="margin:0 0 8px 0;"><a href="/admin-preview.php?mode=client" style="display:flex;align-items:center;justify-content:center;gap:6px;padding:7px 10px;border-radius:10px;background:#ecfdf5;color:#047857;border:1px solid #a7f3d0;font-size:12px;font-weight:700;text-decoration:none;">View as Client &rarr;</a></div>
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

$allowedTabs = ['overview', 'leads', 'bugs', 'queries', 'guests', 'users', 'activity'];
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
        FROM user_activity_logs WHERE visitor_type <> 'bot'
        GROUP BY city_name, region_name, country_name, country_code
        ORDER BY unique_visitors DESC, total_hits DESC LIMIT 8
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

<style id="dg-dodo-admin-ui">
  /* Clean flat design inspired by Dodo Payments / Stripe / Linear */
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

  /* Override global footer.php rounded card padding/width forcing */
  main > section.dg-admin-root {
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 !important;
    padding: 0 !important;
  }

  .dg-adm-shell {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) !important;
    min-height: calc(100vh - 110px) !important;
    background: var(--adm-bg) !important;
    color: var(--adm-text) !important;
    align-items: start !important;
  }

  /* Sidebar */
  .dg-adm-aside {
    background: var(--adm-surface) !important;
    border-right: 1px solid var(--adm-border) !important;
    padding: 16px 12px !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    gap: 20px !important;
  }
  @media (min-width: 960px) {
    .dg-adm-shell {
      display: block !important;
    }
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
    transform: none !important;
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
  .dg-adm-badge-alert {
    background: rgba(244, 63, 94, 0.14) !important;
    color: #e11d48 !important;
  }
  .dg-adm-badge-ok {
    background: rgba(16, 185, 129, 0.14) !important;
    color: #059669 !important;
  }

  /* Test / Live Toggle */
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
  .dg-adm-mode span {
    padding: 4px 6px !important;
    border-radius: 6px !important;
    color: var(--adm-muted) !important;
  }
  .dg-adm-mode span.on {
    background: #fef3c7 !important;
    color: #92400e !important;
  }
  .dg-adm-mode span.on-live {
    background: #d1fae5 !important;
    color: #065f46 !important;
  }

  /* Right Workspace */
  .dg-adm-content {
    min-width: 0 !important;
    display: flex !important;
    flex-direction: column !important;
  }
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
    font-size: 10px !important;
    font-family: monospace !important;
    padding: 1px 5px !important;
    border-radius: 4px !important;
    border: 1px solid var(--adm-border) !important;
    color: var(--adm-muted) !important;
  }
  .dg-adm-body {
    padding: 24px !important;
    max-width: 1200px !important;
    width: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 20px !important;
  }

  /* Flat Hairline Cards */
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
    transition: border-color 0.15s ease !important;
  }
  .dg-adm-kpi:hover {
    border-color: rgba(99, 102, 241, 0.45) !important;
  }
  .dg-adm-kpi-label {
    font-size: 12px !important;
    font-weight: 500 !important;
    color: var(--adm-muted) !important;
  }
  .dg-adm-kpi-val {
    font-size: 26px !important;
    font-weight: 700 !important;
    letter-spacing: -0.02em !important;
    color: var(--adm-text) !important;
    line-height: 1.1 !important;
  }
  .dg-adm-kpi-sub {
    font-size: 11px !important;
    color: var(--adm-muted) !important;
    text-decoration: none !important;
  }
  .dg-adm-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    padding: 6px 12px !important;
    border-radius: 7px !important;
    border: 1px solid var(--adm-border) !important;
    background: var(--adm-surface) !important;
    color: var(--adm-text) !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    text-decoration: none !important;
    box-shadow: none !important;
  }
  .dg-adm-btn:hover { background: var(--adm-hover) !important; }
  .dg-adm-btn-dark {
    background: #111827 !important;
    color: #ffffff !important;
    border-color: #111827 !important;
  }
  .dg-adm-btn-dark:hover { background: #1f2937 !important; }

  .dg-adm-table {
    width: 100% !important;
    border-collapse: collapse !important;
    font-size: 13px !important;
  }
  .dg-adm-table th {
    text-align: left !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.04em !important;
    color: var(--adm-muted) !important;
    padding: 10px 12px !important;
    border-bottom: 1px solid var(--adm-border) !important;
    background: transparent !important;
  }
  .dg-adm-table td {
    padding: 11px 12px !important;
    border-bottom: 1px solid var(--adm-border) !important;
    color: var(--adm-text) !important;
    vertical-align: middle !important;
  }
  .dg-adm-table tr:last-child td { border-bottom: none !important; }
  .dg-adm-table tbody tr:nth-child(even) {
    background: rgba(148, 163, 184, 0.06) !important;
  }
  html.light .dg-adm-table tbody tr:nth-child(even),
  html.light-theme .dg-adm-table tbody tr:nth-child(even),
  html[data-theme="light"] .dg-adm-table tbody tr:nth-child(even) {
    background: #f8fafc !important;
  }
  .dg-adm-table tbody tr:hover {
    background: rgba(99, 102, 241, 0.06) !important;
    transition: background 0.14s ease !important;
  }
  .dg-adm-table-modern {
    width: 100% !important;
    table-layout: fixed !important;
    border-collapse: collapse !important;
    font-size: 13px !important;
  }
  .dg-adm-table-modern th {
    padding: 12px 14px !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    letter-spacing: 0.05em !important;
    text-transform: uppercase !important;
    color: var(--adm-muted) !important;
    background: var(--adm-bg) !important;
    border-bottom: 1px solid var(--adm-border) !important;
    text-align: left !important;
  }
  .dg-adm-table-modern td {
    padding: 14px !important;
    border-bottom: 1px solid var(--adm-border) !important;
    vertical-align: middle !important;
    word-wrap: break-word !important;
    overflow-wrap: anywhere !important;
    font-variant-numeric: tabular-nums !important;
  }
  .dg-adm-table-modern tr:last-child td { border-bottom: none !important; }
  .dg-adm-table-modern tbody tr:nth-child(even) {
    background: rgba(148, 163, 184, 0.06) !important;
  }
  html.light .dg-adm-table-modern tbody tr:nth-child(even),
  html.light-theme .dg-adm-table-modern tbody tr:nth-child(even),
  html[data-theme="light"] .dg-adm-table-modern tbody tr:nth-child(even) {
    background: #f8fafc !important;
  }
  .dg-adm-table-modern tbody tr:hover {
    background: rgba(99, 102, 241, 0.06) !important;
  }
  .dg-score-pill {
    display: inline-flex !important;
    align-items: center !important;
    padding: 2px 9px !important;
    border-radius: 999px !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    margin-bottom: 4px !important;
  }
  .dg-score-high { background: rgba(16,185,129,0.14) !important; color: #059669 !important; }
  .dg-score-mid  { background: rgba(245,158,11,0.14) !important; color: #b45309 !important; }
  
  /* Modern Icon Action Buttons + Hover Tooltips */
  .dg-act-group {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 6px !important;
  }
  .dg-icon-btn {
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 32px !important;
    height: 32px !important;
    padding: 0 !important;
    border-radius: 8px !important;
    border: 1px solid var(--adm-border) !important;
    background: var(--adm-surface) !important;
    color: var(--adm-muted) !important;
    cursor: pointer !important;
    text-decoration: none !important;
    transition: background 0.14s ease, color 0.14s ease, border-color 0.14s ease, transform 0.1s ease !important;
    box-shadow: none !important;
  }
  .dg-icon-btn svg {
    width: 15px !important;
    height: 15px !important;
    display: block !important;
  }
  .dg-icon-btn:hover {
    background: var(--adm-hover) !important;
    color: var(--adm-text) !important;
    border-color: rgba(99, 102, 241, 0.45) !important;
    transform: translateY(-1px) !important;
  }
  .dg-icon-btn.is-indigo:hover {
    background: rgba(99, 102, 241, 0.12) !important;
    color: #4f46e5 !important;
    border-color: rgba(99, 102, 241, 0.35) !important;
  }
  .dg-icon-btn.is-danger:hover {
    background: rgba(244, 63, 94, 0.12) !important;
    color: #e11d48 !important;
    border-color: rgba(244, 63, 94, 0.35) !important;
  }
  .dg-icon-btn.is-success:hover {
    background: rgba(16, 185, 129, 0.12) !important;
    color: #059669 !important;
    border-color: rgba(16, 185, 129, 0.35) !important;
  }
  /* Crisp Hover Tooltip */
  
  /* Vibrant Resting Colors for Action Icons */
  .dg-icon-btn.is-indigo {
    background: rgba(99, 102, 241, 0.12) !important;
    color: #4f46e5 !important;
    border-color: rgba(99, 102, 241, 0.30) !important;
  }
  .dg-icon-btn.is-indigo:hover {
    background: #4f46e5 !important;
    color: #ffffff !important;
    border-color: #4f46e5 !important;
  }
  .dg-icon-btn.is-danger {
    background: rgba(244, 63, 94, 0.12) !important;
    color: #e11d48 !important;
    border-color: rgba(244, 63, 94, 0.30) !important;
  }
  .dg-icon-btn.is-danger:hover {
    background: #e11d48 !important;
    color: #ffffff !important;
    border-color: #e11d48 !important;
  }
  .dg-icon-btn.is-success {
    background: rgba(16, 185, 129, 0.12) !important;
    color: #059669 !important;
    border-color: rgba(16, 185, 129, 0.30) !important;
  }
  .dg-icon-btn.is-success:hover {
    background: #059669 !important;
    color: #ffffff !important;
    border-color: #059669 !important;
  }
  .dg-icon-btn.is-amber {
    background: rgba(245, 158, 11, 0.14) !important;
    color: #d97706 !important;
    border-color: rgba(245, 158, 11, 0.34) !important;
  }
  .dg-icon-btn.is-amber:hover {
    background: #d97706 !important;
    color: #ffffff !important;
    border-color: #d97706 !important;
  }
  .dg-icon-btn.is-sky {
    background: rgba(14, 165, 233, 0.12) !important;
    color: #0284c7 !important;
    border-color: rgba(14, 165, 233, 0.30) !important;
  }
  .dg-icon-btn.is-sky:hover {
    background: #0284c7 !important;
    color: #ffffff !important;
    border-color: #0284c7 !important;
  }

  .dg-icon-btn[data-tip]::after {
    content: attr(data-tip);
    position: absolute;
    bottom: calc(100% + 7px);
    right: 0;
    padding: 5px 9px;
    border-radius: 6px;
    background: #0f172a;
    color: #f8fafc;
    font-size: 11px;
    font-weight: 500;
    line-height: 1;
    white-space: nowrap;
    pointer-events: none;
    opacity: 0;
    transform: translateY(3px);
    transition: opacity 0.14s ease, transform 0.14s ease;
    z-index: 60;
    box-shadow: 0 6px 16px rgba(15, 23, 42, 0.25);
  }
  .dg-icon-btn[data-tip]:hover::after {
    opacity: 1;
    transform: translateY(0);
  }
  /* Allow tooltips to escape table card */
  .dg-adm-table-wrap-visible {
    overflow: visible !important;
  }

  .dg-score-low  { background: rgba(244,63,94,0.14) !important; color: #e11d48 !important; }


  /* Auto Leads Table Polish v77 */
  .dg-adm-table-modern { border-radius: 12px !important; overflow: hidden !important; }
  .dg-adm-table-modern th {
    padding: 13px 16px !important;
    font-size: 10.5px !important;
    letter-spacing: 0.06em !important;
    background: linear-gradient(180deg, rgba(99,102,241,0.06) 0%, rgba(99,102,241,0.02) 100%) !important;
  }
  .dg-adm-table-modern td {
    padding: 16px !important;
    border-bottom: 1px solid rgba(99, 102, 241, 0.12) !important;
  }
  .dg-adm-table-modern tbody tr {
    transition: background 0.15s ease, box-shadow 0.15s ease !important;
  }
  .dg-adm-table-modern tbody tr:hover {
    background: rgba(79, 70, 229, 0.055) !important;
    box-shadow: inset 3px 0 0 #4f46e5 !important;
  }
  .dg-score-pill {
    padding: 3px 10px !important;
    font-size: 11px !important;
    font-weight: 800 !important;
    letter-spacing: 0.01em !important;
  }
  .dg-adm-badge {
    font-size: 10px !important;
    font-weight: 800 !important;
    letter-spacing: 0.04em !important;
    padding: 3px 9px !important;
  }


  .dg-adm-main,
  .dg-adm-content,
  .dg-adm-shell > main {
    border-left: 0 !important;
    box-shadow: none !important;
  }
  .dg-adm-shell {
    background: #f8fafc !important;
    gap: 0 !important;
  }
  [data-theme="dark"] .dg-adm-sidebar,
  [data-theme="dark"] aside.dg-adm-sidebar,
  [data-theme="dark"] .dg-adm-shell > aside {
    background: #0f172a !important;
    box-shadow: none !important;
  }
  [data-theme="dark"] .dg-adm-shell {
    background: #020617 !important;
  }


  /* Seamless sidebar: kill vertical stripe, scrollbar track & shadows (v2.2.85) */
  .dg-adm-sidebar,
  aside.dg-adm-sidebar,
  .dg-adm-shell > aside,
  .dg-adm-shell > .dg-adm-nav {
    border: 0 !important;
    border-right: 0 !important;
    box-shadow: none !important;
    outline: 0 !important;
    scrollbar-width: none !important;
    -ms-overflow-style: none !important;
    }
  .dg-adm-sidebar::-webkit-scrollbar,
  aside.dg-adm-sidebar::-webkit-scrollbar,
  .dg-adm-shell > aside::-webkit-scrollbar {
    display: none !important;
    width: 0 !important;
  }
  .dg-adm-main,
  .dg-adm-content,
  .dg-adm-shell > main {
    border: 0 !important;
    border-left: 0 !important;
    box-shadow: none !important;
  }
  .dg-adm-shell {
    gap: 0 !important;
    background: #f8fafc !important;
  }


  


  /* v2.2.106 — Rich Executive SaaS Card Design (Light & Dark) */
  .dg-adm-kpi-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)) !important;
    gap: 16px !important;
  }
  .dg-adm-kpi {
    position: relative !important;
    overflow: hidden !important;
    border-radius: 16px !important;
    padding: 20px 20px 18px !important;
    background: linear-gradient(160deg, #ffffff 0%, #f8fafc 100%) !important;
    border: 1px solid rgba(203, 213, 225, 0.85) !important;
    box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.06), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.2s ease, border-color 0.2s ease !important;
    font-variant-numeric: tabular-nums !important;
  }
  html:not(.light):not(.light-theme):not([data-theme="light"]) .dg-adm-kpi {
    background: linear-gradient(160deg, rgba(30, 41, 59, 0.72) 0%, rgba(15, 23, 42, 0.92) 100%) !important;
    border: 1px solid rgba(148, 163, 184, 0.16) !important;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05), 0 10px 24px -12px rgba(0, 0, 0, 0.55) !important;
  }
  .dg-adm-kpi::before {
    content: "";
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #6366f1 0%, #8b5cf6 50%, #06b6d4 100%);
    opacity: 0.75;
  }
  .dg-adm-kpi:hover {
    transform: translateY(-3px) !important;
    border-color: rgba(99, 102, 241, 0.55) !important;
    box-shadow: 0 16px 32px -14px rgba(79, 70, 229, 0.28) !important;
  }
  .dg-adm-kpi-label {
    font-size: 12px !important;
    font-weight: 600 !important;
    letter-spacing: 0.01em !important;
    color: var(--adm-muted) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
  }
  .dg-adm-kpi-val {
    font-size: 32px !important;
    font-weight: 800 !important;
    letter-spacing: -0.03em !important;
    margin: 6px 0 4px !important;
    line-height: 1.05 !important;
  }
  .dg-adm-kpi-sub {
    font-size: 11.5px !important;
    font-weight: 600 !important;
    color: #6366f1 !important;
    opacity: 0.9 !important;
  }

  /* Rich Section Container */
  .dg-adm-card {
    border-radius: 18px !important;
    padding: 22px !important;
    background: #ffffff !important;
    border: 1px solid rgba(203, 213, 225, 0.8) !important;
    box-shadow: 0 8px 24px -16px rgba(15, 23, 42, 0.14), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
  }
  html:not(.light):not(.light-theme):not([data-theme="light"]) .dg-adm-card {
    background: linear-gradient(180deg, rgba(17, 24, 39, 0.94) 0%, rgba(11, 15, 25, 0.98) 100%) !important;
    border: 1px solid rgba(148, 163, 184, 0.14) !important;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04), 0 14px 32px -18px rgba(0, 0, 0, 0.65) !important;
  }

  /* Rich Human Visitor Locations Cards */
  .dg-loc-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(265px, 1fr)) !important;
    gap: 16px !important;
  }
  .dg-loc-card {
    position: relative !important;
    padding: 18px !important;
    border-radius: 16px !important;
    background: linear-gradient(165deg, #ffffff 0%, #f8fafc 100%) !important;
    border: 1px solid rgba(203, 213, 225, 0.85) !important;
    text-decoration: none !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 10px !important;
    overflow: hidden !important;
    font-variant-numeric: tabular-nums !important;
    box-shadow: 0 4px 12px -4px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04) !important;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1), border-color 0.2s ease, box-shadow 0.2s ease !important;
  }
  html:not(.light):not(.light-theme):not([data-theme="light"]) .dg-loc-card {
    background: linear-gradient(165deg, rgba(30, 41, 59, 0.68) 0%, rgba(15, 23, 42, 0.92) 100%) !important;
    border: 1px solid rgba(148, 163, 184, 0.16) !important;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05), 0 10px 26px -14px rgba(0, 0, 0, 0.6) !important;
  }
  .dg-loc-card::before {
    content: "";
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3.5px;
    background: linear-gradient(90deg, #10b981 0%, #06b6d4 100%);
  }
  .dg-loc-card.is-dc::before {
    background: linear-gradient(90deg, #f59e0b 0%, #f97316 100%);
  }
  .dg-loc-card:hover {
    transform: translateY(-3px) !important;
    border-color: rgba(99, 102, 241, 0.5) !important;
    box-shadow: 0 16px 32px -16px rgba(15, 23, 42, 0.24) !important;
  }
  .dg-loc-top {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    gap: 8px !important;
    font-size: 10.5px !important;
    font-weight: 700 !important;
    letter-spacing: 0.06em !important;
    text-transform: uppercase !important;
    color: var(--adm-muted) !important;
  }
  .dg-loc-dc {
    padding: 2.5px 8px !important;
    border-radius: 999px !important;
    background: rgba(245, 158, 11, 0.16) !important;
    color: #d97706 !important;
    border: 1px solid rgba(245, 158, 11, 0.28) !important;
    font-size: 9.5px !important;
    font-weight: 800 !important;
    letter-spacing: 0.04em !important;
  }
  .dg-loc-human {
    padding: 2.5px 8px !important;
    border-radius: 999px !important;
    background: rgba(16, 185, 129, 0.14) !important;
    color: #059669 !important;
    border: 1px solid rgba(16, 185, 129, 0.28) !important;
    font-size: 9.5px !important;
    font-weight: 800 !important;
    letter-spacing: 0.04em !important;
  }
  .dg-loc-city {
    font-size: 16.5px !important;
    font-weight: 800 !important;
    color: var(--adm-text) !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    letter-spacing: -0.02em !important;
    line-height: 1.25 !important;
  }
  .dg-loc-stats {
    font-size: 12px !important;
    color: var(--adm-muted) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 8px !important;
  }
  .dg-loc-stats strong {
    color: var(--adm-text) !important;
    font-weight: 800 !important;
  }
  .dg-loc-bar-wrap {
    height: 5px !important;
    width: 100% !important;
    border-radius: 999px !important;
    background: rgba(148, 163, 184, 0.18) !important;
    overflow: hidden !important;
  }
  .dg-loc-bar-fill {
    height: 100% !important;
    border-radius: 999px !important;
    background: linear-gradient(90deg, #10b981, #06b6d4) !important;
  }
  .dg-loc-card.is-dc .dg-loc-bar-fill {
    background: linear-gradient(90deg, #f59e0b, #f97316) !important;
  }
  .dg-loc-meta {
    border-top: 1px solid var(--adm-border) !important;
    padding-top: 10px !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 6px !important;
    font-size: 11.5px !important;
    color: var(--adm-muted) !important;
  }
  .dg-loc-pill {
    display: inline-flex !important;
    align-items: center !important;
    padding: 2.5px 8px !important;
    border-radius: 7px !important;
    background: rgba(99, 102, 241, 0.1) !important;
    border: 1px solid rgba(99, 102, 241, 0.2) !important;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace !important;
    font-size: 10.5px !important;
    font-weight: 600 !important;
    color: #4f46e5 !important;
    max-width: 100% !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    white-space: nowrap !important;
  }
  html:not(.light):not(.light-theme):not([data-theme="light"]) .dg-loc-pill {
    color: #a5b4fc !important;
    background: rgba(99, 102, 241, 0.18) !important;
    border-color: rgba(129, 140, 248, 0.3) !important;
  }
  .dg-loc-foot {
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
    font-size: 11px !important;
    padding-top: 2px !important;
    color: var(--adm-muted) !important;
  }


  /* v2.2.107 — Modern Executive Admin Command Center (Stripe/Linear/Vercel Grade) */
  @media (min-width: 960px) {
    .dg-adm-shell {
      display: grid !important;
      grid-template-columns: 260px minmax(0, 1fr) !important;
      min-height: calc(100vh - 110px) !important;
      align-items: stretch !important;
      background: #f4f6fb !important;
    }
    html:not(.light):not(.light-theme):not([data-theme="light"]) .dg-adm-shell {
      background: #070b14 !important;
    }
    .dg-adm-aside {
      position: sticky !important;
      top: 0 !important;
      left: auto !important;
      width: 260px !important;
      height: auto !important;
      min-height: calc(100vh - 110px) !important;
      max-height: 100vh !important;
      overflow-y: auto !important;
      z-index: 20 !important;
      padding: 20px 14px !important;
      background: linear-gradient(180deg, #0f172a 0%, #0b1120 100%) !important;
      border-right: 1px solid rgba(148, 163, 184, 0.12) !important;
      box-shadow: 4px 0 24px -12px rgba(2, 6, 23, 0.35) !important;
    }
    .dg-adm-content {
      margin-left: 0 !important;
      width: 100% !important;
      min-width: 0 !important;
    }
    #dg-global-footer {
      margin-left: 0 !important;
      width: 100% !important;
      position: relative !important;
      z-index: 30 !important;
    }
  }

  /* Modern Dark Sidebar Typography & Active Pills */
  .dg-adm-brand {
    padding: 4px 8px 16px !important;
    margin-bottom: 6px !important;
    border-bottom: 1px solid rgba(148, 163, 184, 0.14) !important;
  }
  .dg-adm-avatar {
    width: 34px !important;
    height: 34px !important;
    border-radius: 10px !important;
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%) !important;
    color: #ffffff !important;
    font-size: 12px !important;
    font-weight: 800 !important;
    box-shadow: 0 6px 14px -4px rgba(99, 102, 241, 0.55) !important;
  }
  .dg-adm-brand div[style*="color:var(--adm-text)"] {
    color: #f8fafc !important;
    font-size: 13.5px !important;
  }
  .dg-adm-brand div[style*="color:var(--adm-muted)"] {
    color: #94a3b8 !important;
    font-size: 11px !important;
  }
  .dg-adm-group-label {
    color: #64748b !important;
    font-size: 10px !important;
    font-weight: 800 !important;
    letter-spacing: 0.1em !important;
    padding: 16px 10px 6px !important;
  }
  .dg-adm-link {
    color: #cbd5e1 !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    padding: 9px 11px !important;
    border-radius: 10px !important;
    margin-bottom: 2px !important;
    white-space: nowrap !important;
    transition: all 0.16s ease !important;
  }
  .dg-adm-link-left {
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
  }
  .dg-adm-link svg {
    width: 16px !important;
    height: 16px !important;
    opacity: 0.72 !important;
  }
  .dg-adm-link:hover {
    background: rgba(255, 255, 255, 0.06) !important;
    color: #ffffff !important;
    transform: translateX(2px) !important;
  }
  .dg-adm-link.is-active {
    background: linear-gradient(90deg, rgba(99, 102, 241, 0.24) 0%, rgba(139, 92, 246, 0.12) 100%) !important;
    color: #ffffff !important;
    font-weight: 600 !important;
    box-shadow: inset 3px 0 0 #818cf8 !important;
  }
  .dg-adm-link.is-active svg {
    color: #a5b4fc !important;
    opacity: 1 !important;
  }
  .dg-adm-badge {
    background: rgba(148, 163, 184, 0.16) !important;
    color: #cbd5e1 !important;
    font-size: 10.5px !important;
    font-weight: 700 !important;
    padding: 2px 8px !important;
    border-radius: 999px !important;
    flex-shrink: 0 !important;
  }
  .dg-adm-badge-ok {
    background: rgba(16, 185, 129, 0.2) !important;
    color: #34d399 !important;
  }
  .dg-adm-badge-alert {
    background: rgba(244, 63, 94, 0.22) !important;
    color: #fb7185 !important;
  }
  .dg-adm-mode {
    background: rgba(2, 6, 23, 0.55) !important;
    border-color: rgba(148, 163, 184, 0.18) !important;
    border-radius: 10px !important;
    padding: 4px !important;
  }
  .dg-adm-mode span {
    color: #94a3b8 !important;
    border-radius: 7px !important;
    padding: 5px 8px !important;
  }
  .dg-adm-mode span.on {
    background: rgba(245, 158, 11, 0.2) !important;
    color: #fbbf24 !important;
  }
  .dg-adm-mode span.on-live {
    background: rgba(16, 185, 129, 0.22) !important;
    color: #34d399 !important;
  }

  /* Full-width balanced workspace & Location grid */
  .dg-adm-body {
    max-width: 1440px !important;
    padding: 28px !important;
    gap: 24px !important;
  }
  .dg-adm-topbar {
    padding: 14px 28px !important;
    background: rgba(255, 255, 255, 0.9) !important;
    backdrop-filter: blur(10px) !important;
  }
  html:not(.light):not(.light-theme):not([data-theme="light"]) .dg-adm-topbar {
    background: rgba(15, 23, 42, 0.85) !important;
  }
  .dg-loc-grid {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(245px, 1fr)) !important;
    gap: 16px !important;
  }
  .dg-loc-card {
    border-radius: 16px !important;
    padding: 18px !important;
    background: #ffffff !important;
    border: 1px solid rgba(203, 213, 225, 0.78) !important;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04), 0 12px 24px -18px rgba(15, 23, 42, 0.22) !important;
  }
  html:not(.light):not(.light-theme):not([data-theme="light"]) .dg-loc-card {
    background: linear-gradient(165deg, rgba(30, 41, 59, 0.78) 0%, rgba(15, 23, 42, 0.95) 100%) !important;
    border: 1px solid rgba(148, 163, 184, 0.16) !important;
  }

  /* Fix Footer column text overlap */
  #dg-global-footer .grid > div {
    min-width: 0 !important;
    overflow-wrap: anywhere !important;
  }

</style>

<section class="dg-admin-root">
  <div class="dg-adm-shell">

    <!-- LEFT SIDEBAR -->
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
          <a href="/admin?tab=overview" class="dg-adm-link <?= $activeTab === 'overview' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z"/></svg>
              Overview
            </span>
          </a>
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
          <a href="/admin?tab=bugs" class="dg-adm-link <?= $activeTab === 'bugs' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
              AI Bug Inbox
            </span>
            <span class="dg-adm-badge <?= $openBugCount > 0 ? 'dg-adm-badge-alert' : '' ?>"><?= $openBugCount ?></span>
          </a>

          <div class="dg-adm-group-label">Intelligence</div>
          <a href="/admin?tab=queries" class="dg-adm-link <?= $activeTab === 'queries' ? 'is-active' : '' ?>">
            <span class="dg-adm-link-left">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
              Channel Queries
            </span>
            <span class="dg-adm-badge"><?= count($pageQueryBreakdown) ?></span>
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
          <span class="dg-adm-kbd">/</span>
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

<!-- Modals -->
<div id="json-inspect-modal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) this.classList.add('hidden');">
  <div class="max-w-xl w-full rounded-xl bg-slate-900 border border-slate-700 p-5 shadow-2xl space-y-3">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-400">Telemetry JSON</h3>
      <button type="button" onclick="document.getElementById('json-inspect-modal').classList.add('hidden')" class="dg-adm-btn">Close</button>
    </div>
    <pre id="json-inspect-body" class="rounded-lg bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-300 overflow-x-auto max-h-96"></pre>
  </div>
</div>

<div id="ai-fix-modal" class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-sm flex items-center justify-center p-4" onclick="if (event.target === this) this.classList.add('hidden');">
  <div class="max-w-2xl w-full rounded-xl bg-slate-900 border border-indigo-500/40 p-5 shadow-2xl space-y-3">
    <div style="display:flex;justify-content:space-between;align-items:center;">
      <div><h3 class="text-xs font-bold uppercase tracking-wider text-indigo-400">AI Suggested Fix</h3><p id="ai-fix-meta" class="text-xs text-slate-300 mt-0.5"></p></div>
      <button type="button" onclick="document.getElementById('ai-fix-modal').classList.add('hidden')" class="dg-adm-btn">Close</button>
    </div>
    <p id="ai-fix-summary" class="text-xs sm:text-sm text-slate-200"></p>
    <pre id="ai-fix-code" class="rounded-lg bg-slate-950 border border-slate-800 p-4 text-xs font-mono text-emerald-300 overflow-x-auto max-h-80"></pre>
  </div>
</div>

<script>
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
      var s = document.getElementById('dg-adm-search-input');
      if (s) { e.preventDefault(); s.focus(); }
    }
  });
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

<?php require_once __DIR__ . '/footer.php'; ?>
