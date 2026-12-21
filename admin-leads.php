<?php
// public_html/admin-leads.php — Auto Leads Queue, CSV Importer & Outreach Monitor
require_once __DIR__ . '/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Simple admin guard matching your existing admin session
if (empty($_SESSION['is_admin']) && empty($_SESSION['user_role'])) {
    header('Location: /login.php');
    exit;
}

$pdo = getDB();
$msg = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'bulk_add') {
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
        $msg = "Added {$count} new lead(s) to queue.";
    }

    if ($action === 'csv_upload' && !empty($_FILES['csv_file']['tmp_name'])) {
        $ins = $pdo->prepare("INSERT IGNORE INTO auto_leads (domain, email, company_name, status) VALUES (?, ?, ?, 'queued')");
        $count = 0;
        if (($fp = fopen($_FILES['csv_file']['tmp_name'], 'r')) !== false) {
            while (($parts = fgetcsv($fp)) !== false) {
                if (count($parts) < 2) continue;
                $domain = strtolower(preg_replace('#^https?://(www\.)?#i', '', trim($parts[0], " /")));
                $email  = strtolower(trim($parts[1]));
                if ($domain === 'domain' || !filter_var($email, FILTER_VALIDATE_EMAIL)) continue;
                $comp   = trim($parts[2] ?? '') ?: ucwords(str_replace(['-', '_'], ' ', preg_replace('/\..*$/', '', $domain)));
                $ins->execute([$domain, $email, $comp]);
                if ($ins->rowCount() > 0) $count++;
            }
            fclose($fp);
        }
        $msg = "CSV imported: {$count} new lead(s) queued.";
    }

    if ($action === 'requeue' && !empty($_POST['id'])) {
        $pdo->prepare("UPDATE auto_leads SET status = 'queued' WHERE id = ?")->execute([(int)$_POST['id']]);
        $msg = "Lead re-queued.";
    }

    if ($action === 'delete' && !empty($_POST['id'])) {
        $pdo->prepare("DELETE FROM auto_leads WHERE id = ?")->execute([(int)$_POST['id']]);
        $msg = "Lead deleted.";
    }
}

$stats = $pdo->query("
    SELECT status, COUNT(*) AS cnt FROM auto_leads GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);

$leads = $pdo->query("SELECT * FROM auto_leads ORDER BY id DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Auto Leads CRM | dginfotech.ai';
require_once __DIR__ . '/header.php';
$cronKey = defined('CRON_SECRET_KEY') ? CRON_SECRET_KEY : 'dg_geo_2026_test';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl font-extrabold text-white">Auto Leads &amp; GEO Outreach CRM</h1>
      <p class="text-xs sm:text-sm text-slate-400">Monitor harvested agencies, upload CSVs, and check outreach scores.</p>
    </div>
    <div class="flex flex-wrap gap-2 text-xs">
      <a href="/cron-harvest-leads.php?key=<?= urlencode($cronKey) ?>" target="_blank" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 font-semibold">Run Harvester Now &rarr;</a>
      <a href="/cron-auto-outreach.php?key=<?= urlencode($cronKey) ?>" target="_blank" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-semibold">Run Outreach Now &rarr;</a>
    </div>
  </div>

  <?php if ($msg): ?>
    <div class="rounded-xl bg-emerald-500/15 border border-emerald-500/40 px-4 py-3 text-sm text-emerald-300 font-medium">
      <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <!-- Stats -->
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
    <?php foreach (['queued' => 'Queued', 'sent' => 'Sent', 'failed' => 'Failed', 'replied' => 'Replied'] as $k => $label): ?>
      <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-4">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-400"><?= $label ?></p>
        <p class="text-2xl font-extrabold text-white mt-1"><?= (int)($stats[$k] ?? 0) ?></p>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Import Forms -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <form method="POST" class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5 space-y-3">
      <input type="hidden" name="action" value="bulk_add">
      <h2 class="text-sm font-bold text-white">Paste Leads (one per line: <code>domain,email,company</code>)</h2>
      <textarea name="bulk_text" rows="4" placeholder="agency1.com,hello@agency1.com,Agency One&#10;agency2.co.uk,info@agency2.co.uk,Agency Two" class="w-full rounded-xl bg-slate-950 border border-slate-700 p-3 text-xs text-white font-mono"></textarea>
      <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold cursor-pointer">Add to Queue</button>
    </form>

    <form method="POST" enctype="multipart/form-data" class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5 space-y-3">
      <input type="hidden" name="action" value="csv_upload">
      <h2 class="text-sm font-bold text-white">Upload CSV (<code>domain,email,company_name</code>)</h2>
      <input type="file" name="csv_file" accept=".csv" required class="block w-full text-xs text-slate-300">
      <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white text-xs font-bold cursor-pointer">Import CSV</button>
    </form>
  </div>

  <!-- Table -->
  <div class="rounded-2xl bg-slate-900/80 border border-slate-800 overflow-x-auto">
    <table class="w-full text-left text-xs text-slate-300">
      <thead class="bg-slate-950 text-slate-400 uppercase">
        <tr>
          <th class="px-4 py-3">ID</th>
          <th class="px-4 py-3">Domain</th>
          <th class="px-4 py-3">Email</th>
          <th class="px-4 py-3">Score</th>
          <th class="px-4 py-3">Status</th>
          <th class="px-4 py-3">Sent At</th>
          <th class="px-4 py-3 text-right">Actions</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-800">
        <?php foreach ($leads as $row): ?>
          <tr>
            <td class="px-4 py-3 font-mono"><?= (int)$row['id'] ?></td>
            <td class="px-4 py-3 font-semibold text-white"><?= htmlspecialchars($row['domain'], ENT_QUOTES, 'UTF-8') ?></td>
            <td class="px-4 py-3"><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></td>
            <td class="px-4 py-3"><?= $row['geo_score'] !== null ? (int)$row['geo_score'] . '/100' : '—' ?></td>
            <td class="px-4 py-3 uppercase font-bold"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></td>
            <td class="px-4 py-3"><?= htmlspecialchars((string)($row['sent_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
              <form method="POST" class="inline">
                <input type="hidden" name="action" value="requeue">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <button type="submit" class="text-indigo-400 hover:underline cursor-pointer">Re-queue</button>
              </form>
              <form method="POST" class="inline" onsubmit="return confirm('Delete this lead?');">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                <button type="submit" class="text-rose-400 hover:underline cursor-pointer">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
