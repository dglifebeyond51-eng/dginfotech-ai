<?php
// directory.php — Public Audited Channels <span class="dg-grad-text">Directory</span> & Popular Matchups (/directory & /directory/page/2)
require_once __DIR__ . '/db.php';

$pageNum = max(1, (int)($_GET['page'] ?? 1));
$reqPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
if (preg_match('~^/directory/page/(\d+)/?$~i', $reqPath, $pm)) {
    $pageNum = max(1, (int)$pm[1]);
}

$searchQuery = trim((string)($_GET['search'] ?? ''));
$nicheFilter = trim((string)($_GET['niche'] ?? ''));

function dgLoadDirectoryChannels(): array
{
    $items = [];
    $seenIds = [];

    // 1. Load from JSON cache files first (contains full metadata, avatars, RPM, SEO score)
    $cacheDir = __DIR__ . '/cache';
    if (is_dir($cacheDir)) {
        $files = glob($cacheDir . '/*.json') ?: [];
        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            if (!$raw) {
                continue;
            }
            $data = json_decode($raw, true);
            $ch = $data['channel'] ?? null;
            if (!is_array($ch) || empty($ch['id']) || empty($ch['title'])) {
                continue;
            }
            $cid = (string)$ch['id'];
            if (isset($seenIds[$cid])) {
                continue;
            }
            $seenIds[$cid] = true;

            $handle = trim((string)($ch['handle'] ?? ''));
            if ($handle === '') {
                $handle = $cid;
            } elseif ($handle[0] !== '@' && strpos($handle, 'UC') !== 0) {
                $handle = '@' . $handle;
            }

            $items[] = [
                'id'             => $cid,
                'handle'         => $handle,
                'title'          => (string)$ch['title'],
                'avatar'         => (string)($ch['avatar'] ?? ''),
                'niche'          => (string)($ch['niche'] ?? 'Creator'),
                'country'        => (string)($ch['country'] ?? 'GLOBAL'),
                'subscribers'    => (int)($ch['subscribers'] ?? 0),
                'totalViews'     => (int)($ch['totalViews'] ?? 0),
                'monthlyViews'   => (int)($ch['monthlyViews'] ?? 0),
                'monthlyRevenue' => (float)($ch['monthlyRevenue'] ?? 0),
                'seoScore'       => (int)($ch['seoScore'] ?? 0),
                'grade'          => (string)($ch['grade'] ?? 'B'),
                'updatedAt'      => (int)@filemtime($file),
            ];
        }
    }

    // 2. Merge any additional channels recorded in MySQL channel_daily_snapshots
    try {
        if (function_exists('getDB')) {
            $pdo = getDB();
            if ($pdo instanceof PDO) {
                $stmt = $pdo->query("
                    SELECT channel_id,
                           MAX(channel_handle) AS channel_handle,
                           MAX(channel_title) AS channel_title,
                           MAX(subscribers) AS subscribers,
                           MAX(total_views) AS total_views,
                           MAX(UNIX_TIMESTAMP(snapshot_date)) AS updated_at
                    FROM channel_daily_snapshots
                    GROUP BY channel_id
                    ORDER BY subscribers DESC
                    LIMIT 500
                ");
                if ($stmt) {
                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                        $cid = trim((string)($row['channel_id'] ?? ''));
                        if ($cid === '' || isset($seenIds[$cid])) {
                            continue;
                        }
                        $seenIds[$cid] = true;
                        $handle = trim((string)($row['channel_handle'] ?? ''));
                        if ($handle === '') {
                            $handle = $cid;
                        } elseif ($handle[0] !== '@' && strpos($handle, 'UC') !== 0) {
                            $handle = '@' . $handle;
                        }
                        $items[] = [
                            'id'             => $cid,
                            'handle'         => $handle,
                            'title'          => (string)($row['channel_title'] ?? $handle),
                            'avatar'         => '',
                            'niche'          => 'Creator',
                            'country'        => 'GLOBAL',
                            'subscribers'    => (int)($row['subscribers'] ?? 0),
                            'totalViews'     => (int)($row['total_views'] ?? 0),
                            'monthlyViews'   => 0,
                            'monthlyRevenue' => 0,
                            'seoScore'       => 0,
                            'grade'          => 'B',
                            'updatedAt'      => (int)($row['updated_at'] ?? time()),
                        ];
                    }
                }
            }
        }
    } catch (Throwable $e) {
        // Fallback gracefully to cache-only items
    }

    usort($items, static function (array $a, array $b): int {
        return ($b['subscribers'] <=> $a['subscribers']) ?: ($b['updatedAt'] <=> $a['updatedAt']);
    });

    return $items;
}

function dgFmtCompact(float $num): string
{
    if ($num >= 1e9) {
        return rtrim(rtrim(number_format($num / 1e9, 2), '0'), '.') . 'B';
    }
    if ($num >= 1e6) {
        return rtrim(rtrim(number_format($num / 1e6, 2), '0'), '.') . 'M';
    }
    if ($num >= 1e3) {
        return rtrim(rtrim(number_format($num / 1e3, 1), '0'), '.') . 'K';
    }
    return number_format($num);
}

$allChannels = dgLoadDirectoryChannels();

// Extract unique niches for filter pills
$niches = [];
foreach ($allChannels as $item) {
    $n = trim($item['niche']);
    if ($n !== '') {
        $niches[$n] = ($niches[$n] ?? 0) + 1;
    }
}
arsort($niches);

// Apply search and niche filters
$filtered = array_values(array_filter($allChannels, static function (array $item) use ($searchQuery, $nicheFilter): bool {
    if ($nicheFilter !== '' && strcasecmp($item['niche'], $nicheFilter) !== 0) {
        return false;
    }
    if ($searchQuery !== '') {
        $haystack = strtolower($item['title'] . ' ' . $item['handle'] . ' ' . $item['niche'] . ' ' . $item['country']);
        if (strpos($haystack, strtolower($searchQuery)) === false) {
            return false;
        }
    }
    return true;
}));

$perPage    = 24;
$totalItems = count($filtered);
$totalPages = max(1, (int)ceil($totalItems / $perPage));
$pageNum    = min($pageNum, $totalPages);
$offset     = ($pageNum - 1) * $perPage;
$pageItems  = array_slice($filtered, $offset, $perPage);

$pageTitle = $pageNum > 1
    ? "Audited YouTube Channels Directory — Page {$pageNum} | dginfotech.ai"
    : "Audited YouTube Channels Directory — Live Stats, SEO & RPM Database | dginfotech.ai";
$pageDescription = "Browse " . number_format(count($allChannels)) . "+ live-audited YouTube channels with subscriber counts, monthly views, SEO scores, and estimated ad revenue on dginfotech.ai.";

require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
    <div>
      <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 mb-3">
        Live Indexed Database · <?= number_format(count($allChannels)) ?> Channels
      </span>
      <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
        Audited YouTube Channels Directory
      </h1>
      <p class="mt-2 text-sm sm:text-base text-slate-400 max-w-2xl">
        Explore recently audited YouTube creators, inspect live subscriber and view velocity, or launch head-to-head RPM comparisons.
      </p>
    </div>

    <!-- Search Bar -->
    <form method="get" action="/directory" class="flex items-center gap-2 w-full md:w-auto">
      <?php if ($nicheFilter !== ''): ?>
        <input type="hidden" name="niche" value="<?= htmlspecialchars($nicheFilter, ENT_QUOTES, 'UTF-8') ?>">
      <?php endif; ?>
      <input type="text" name="search" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
             placeholder="Filter by channel or @handle..."
             class="w-full md:w-64 px-4 py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-sm text-white placeholder-slate-500 focus:outline-none focus:border-indigo-500">
      <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold transition cursor-pointer">
        Filter
      </button>
      <?php if ($searchQuery !== '' || $nicheFilter !== ''): ?>
        <a href="/directory" class="px-3 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-300">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Niche Filter Pills -->
  <?php if (!empty($niches)): ?>
    <div class="flex items-center gap-2 overflow-x-auto pb-3 mb-8 no-scrollbar">
      <a href="/directory"
         class="px-3.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition <?= $nicheFilter === '' ? 'bg-indigo-600 text-white' : 'bg-slate-900 border border-slate-800 text-slate-300 hover:text-white' ?>">
        All Niches (<?= number_format(count($allChannels)) ?>)
      </a>
      <?php foreach (array_slice($niches, 0, 12, true) as $nName => $nCount): ?>
        <a href="/directory?niche=<?= urlencode($nName) ?>"
           class="px-3.5 py-1.5 rounded-xl text-xs font-semibold whitespace-nowrap transition <?= strcasecmp($nicheFilter, $nName) === 0 ? 'bg-indigo-600 text-white' : 'bg-slate-900 border border-slate-800 text-slate-300 hover:text-white' ?>">
          <?= htmlspecialchars($nName, ENT_QUOTES, 'UTF-8') ?> (<?= $nCount ?>)
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Channels Grid -->
  <?php if (empty($pageItems)): ?>
    <div class="bg-slate-900/90 border border-slate-800 rounded-2xl p-10 text-center">
      <p class="text-slate-300 font-semibold">No audited channels matched your filter yet.</p>
      <a href="/" class="inline-block mt-4 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold">
        Audit Any Channel Live →
      </a>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
      <?php foreach ($pageItems as $ch):
        $slug = rawurlencode($ch['handle']);
        $slug = str_replace('%40', '@', $slug);
        $auditHref = '/channel/' . $slug;
        $initial = strtoupper(substr(ltrim($ch['title'], '@'), 0, 1) ?: 'D');
      ?>
        <article class="bg-slate-900/90 border border-slate-800 hover:border-indigo-500/50 rounded-2xl p-5 flex flex-col justify-between transition shadow-lg">
          <div>
            <div class="flex items-center gap-3.5">
              <?php if ($ch['avatar'] !== ''): ?>
                <img src="<?= htmlspecialchars($ch['avatar'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="<?= htmlspecialchars($ch['title'], ENT_QUOTES, 'UTF-8') ?>"
                     loading="lazy"
                     class="w-12 h-12 rounded-xl object-cover border border-slate-700 shrink-0">
              <?php else: ?>
                <div class="w-12 h-12 rounded-xl bg-indigo-600/20 border border-indigo-500/30 text-indigo-300 font-black flex items-center justify-center shrink-0">
                  <?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?>
                </div>
              <?php endif; ?>
              <div class="min-w-0 flex-1">
                <div class="flex items-center justify-between gap-2">
                  <h2 class="text-base font-bold text-white truncate">
                    <a href="<?= htmlspecialchars($auditHref, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-indigo-400 transition">
                      <?= htmlspecialchars($ch['title'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                  </h2>
                  <span class="px-2 py-0.5 rounded-md text-[11px] font-black bg-indigo-500/15 text-indigo-300 border border-indigo-500/30 shrink-0">
                    <?= htmlspecialchars($ch['grade'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </div>
                <p class="text-xs text-slate-400 truncate mt-0.5">
                  <?= htmlspecialchars($ch['handle'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($ch['niche'], ENT_QUOTES, 'UTF-8') ?>
                </p>
              </div>
            </div>

            <div class="grid grid-cols-3 gap-2 mt-4 pt-4 border-t border-slate-800/80 text-center">
              <div>
                <span class="block text-[10px] uppercase tracking-wider text-slate-400">Subscribers</span>
                <span class="text-sm font-extrabold text-white"><?= dgFmtCompact($ch['subscribers']) ?></span>
              </div>
              <div>
                <span class="block text-[10px] uppercase tracking-wider text-slate-400">Total Views</span>
                <span class="text-sm font-extrabold text-white"><?= dgFmtCompact($ch['totalViews']) ?></span>
              </div>
              <div>
                <span class="block text-[10px] uppercase tracking-wider text-slate-400">SEO Score</span>
                <span class="text-sm font-extrabold text-emerald-400"><?= $ch['seoScore'] > 0 ? ($ch['seoScore'] . '/100') : 'Live' ?></span>
              </div>
            </div>
          </div>

          <div class="mt-4 pt-3 border-t border-slate-800/60 flex items-center justify-between gap-2 text-xs">
            <a href="<?= htmlspecialchars($auditHref, ENT_QUOTES, 'UTF-8') ?>"
               class="font-bold text-indigo-400 hover:text-indigo-300 transition">
              Full Channel Audit →
            </a>
            <a href="/compare/<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>-vs-@MrBeast"
               class="font-semibold text-slate-400 hover:text-white transition">
              Compare ⇄
            </a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
      <nav aria-label="Directory Pagination" class="mt-10 flex items-center justify-center gap-2">
        <?php if ($pageNum > 1): ?>
          <a href="<?= $pageNum === 2 ? '/directory' : '/directory/page/' . ($pageNum - 1) ?>"
             class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs font-bold text-slate-200 hover:border-indigo-500">
            ← Previous
          </a>
        <?php endif; ?>
        <span class="px-4 py-2 text-xs font-semibold text-slate-400">
          Page <?= $pageNum ?> of <?= $totalPages ?>
        </span>
        <?php if ($pageNum < $totalPages): ?>
          <a href="/directory/page/<?= $pageNum + 1 ?>"
             class="px-4 py-2 rounded-xl bg-slate-900 border border-slate-800 text-xs font-bold text-slate-200 hover:border-indigo-500">
            Next →
          </a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
  <?php endif; ?>

  <!-- Featured Head-to-Head Matchups for Internal Linking -->
  <div class="mt-14 bg-slate-900/80 border border-slate-800 rounded-2xl p-6">
    <h2 class="text-base sm:text-lg font-bold text-white mb-4">Popular Channel Comparisons</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs font-semibold">
      <a href="/compare/@MrBeast-vs-@TSeries" class="px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 text-slate-200 hover:text-indigo-300 transition">@MrBeast vs @TSeries →</a>
      <a href="/compare/@mkbhd-vs-@LinusTechTips" class="px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 text-slate-200 hover:text-indigo-300 transition">@mkbhd vs @LinusTechTips →</a>
      <a href="/compare/@SETIndia-vs-@ZeeMusicCompany" class="px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 text-slate-200 hover:text-indigo-300 transition">@SETIndia vs @ZeeMusicCompany →</a>
      <a href="/compare/@PewDiePie-vs-@MrBeast" class="px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 text-slate-200 hover:text-indigo-300 transition">@PewDiePie vs @MrBeast →</a>
    </div>
  </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
