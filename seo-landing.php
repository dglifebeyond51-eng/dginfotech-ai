<?php
// seo-landing.php — Programmatic SEO Template for /youtube-rpm/{slug} (v2.2.102)
require_once __DIR__ . '/db.php';

$slug = trim(strtolower((string)($_GET['slug'] ?? '')), '/');
$pdo  = getDB();

$stmt = $pdo->prepare("SELECT * FROM seo_pages WHERE slug = ? LIMIT 1");
$stmt->execute([$slug]);
$page = $stmt->fetch();

if (!$page) {
    http_response_code(404);
    $pageTitle = 'Page Not Found | dginfotech.ai';
    require_once __DIR__ . '/header.php';
    echo '<main class="max-w-4xl mx-auto px-4 py-16 text-center"><h1 class="text-2xl font-bold text-white">RPM Page Not Found</h1><p class="text-slate-400 mt-2"><a href="/revenue-estimator" class="text-indigo-400 underline">Open the Revenue &amp; RPM Calculator &rarr;</a></p></main>';
    require_once __DIR__ . '/footer.php';
    exit;
}

$pageTitle = (string)$page['meta_title'];
$metaDescription = (string)$page['meta_description'];
$canonicalUrl = 'https://dginfotech.ai/youtube-rpm/' . $page['slug'];

$low = (float)$page['avg_rpm_low'];
$high = (float)$page['avg_rpm_high'];
$countryName = (string)$page['country_name'];

$related = $pdo->query("
    SELECT slug, country_name, avg_rpm_low, avg_rpm_high
    FROM seo_pages
    WHERE slug != " . $pdo->quote($page['slug']) . "
    ORDER BY avg_rpm_high DESC
    LIMIT 8
")->fetchAll();

require_once __DIR__ . '/header.php';
?>
<link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => [
        [
            '@type' => 'Question',
            'name' => "What is the average YouTube RPM in {$countryName} in 2026?",
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "Creators targeting {$countryName} typically earn between \$" . number_format($low, 2) . " and \$" . number_format($high, 2) . " RPM per 1,000 long-form views, depending on niche, video length, and season."
            ]
        ],
        [
            '@type' => 'Question',
            'name' => "Which YouTube niche pays the highest RPM in {$countryName}?",
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => "The highest-paying category in {$countryName} is generally {$page['top_niche']}, where advertiser competition drives above-average CPMs."
            ]
        ]
    ]
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>
</script>

<main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-16 space-y-8">
  <section class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-4">
    <span class="inline-block px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs font-semibold">
      Country RPM Benchmark · <?= htmlspecialchars($page['country_code'], ENT_QUOTES, 'UTF-8') ?>
    </span>
    <h1 class="text-3xl sm:text-4xl font-extrabold text-white">
      <?= ($page['page_type'] === 'niche' ? htmlspecialchars($page['top_niche'] . ' YouTube RPM in ' . $countryName, ENT_QUOTES, 'UTF-8') : 'YouTube RPM &amp; Earnings in ' . htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8')) ?> (2026)
    </h1>
    <p class="text-sm sm:text-base text-slate-300 max-w-3xl leading-relaxed">
      <?= htmlspecialchars((string)$page['unique_intro'], ENT_QUOTES, 'UTF-8') ?>
    </p>
  </section>

  <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
      <div class="text-xs uppercase tracking-wider text-slate-400">Estimated RPM Range (USD)</div>
      <div class="text-2xl font-extrabold text-emerald-400 mt-1">
        $<?= number_format($low, 2) ?> – $<?= number_format($high, 2) ?>
      </div>
    </div>
    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
      <div class="text-xs uppercase tracking-wider text-slate-400">Local Currency</div>
      <div class="text-2xl font-extrabold text-white mt-1">
        <?= htmlspecialchars($page['currency_code'] . ' (' . $page['currency_symbol'] . ')', ENT_QUOTES, 'UTF-8') ?>
      </div>
    </div>
    <div class="rounded-2xl bg-slate-900/80 border border-slate-800 p-5">
      <div class="text-xs uppercase tracking-wider text-slate-400">Top-Paying Niche</div>
      <div class="text-2xl font-extrabold text-indigo-300 mt-1">
        <?= htmlspecialchars((string)$page['top_niche'], ENT_QUOTES, 'UTF-8') ?>
      </div>
    </div>
  </section>

  <section class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-4">
    <h2 class="text-xl font-bold text-white">Estimated AdSense Income in <?= htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="overflow-x-auto">
      <table class="w-full text-left border-collapse text-sm">
        <thead>
          <tr class="border-b border-slate-800 text-xs uppercase text-slate-400">
            <th class="py-3 pr-4">Monthly Views</th>
            <th class="py-3 px-4">Low Estimate (USD)</th>
            <th class="py-3 pl-4">High Estimate (USD)</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/70 text-slate-200">
          <?php foreach ([10000, 100000, 1000000] as $views): ?>
            <tr>
              <td class="py-3 pr-4 font-semibold"><?= number_format($views) ?> views</td>
              <td class="py-3 px-4">$<?= number_format(($views / 1000) * $low, 0) ?></td>
              <td class="py-3 pl-4 text-emerald-400 font-bold">$<?= number_format(($views / 1000) * $high, 0) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="pt-2">
      <a href="/revenue-estimator" class="inline-flex items-center px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold transition">
        Run Live Channel Revenue Audit &rarr;
      </a>
    </div>
  </section>

  <?php
$countryBaseSlug = explode('/', $page['slug'])[0];
$nicheLinks = $pdo->query("
    SELECT slug, top_niche, avg_rpm_low, avg_rpm_high
    FROM seo_pages
    WHERE page_type = 'niche' AND slug LIKE " . $pdo->quote($countryBaseSlug . '/%') . "
    ORDER BY avg_rpm_high DESC
")->fetchAll();
?>
  <?php if (!empty($nicheLinks)): ?>
  <section class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-4">
    <h2 class="text-lg font-bold text-white">YouTube Niche RPMs in <?= htmlspecialchars($countryName, ENT_QUOTES, 'UTF-8') ?></h2>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <?php foreach ($nicheLinks as $nl): ?>
        <a href="/youtube-rpm/<?= htmlspecialchars($nl['slug'], ENT_QUOTES, 'UTF-8') ?>" class="rounded-xl bg-slate-950/70 border border-slate-800 hover:border-indigo-500/50 p-3.5 transition block">
          <div class="text-sm font-bold text-white"><?= htmlspecialchars($nl['top_niche'], ENT_QUOTES, 'UTF-8') ?></div>
          <div class="text-xs text-emerald-400 mt-0.5">$<?= number_format((float)$nl['avg_rpm_low'], 2) ?>–$<?= number_format((float)$nl['avg_rpm_high'], 2) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!empty($related)): ?>
  <section class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 space-y-4">
    <h2 class="text-lg font-bold text-white">Compare Other Country RPMs</h2>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
      <?php foreach ($related as $r): ?>
        <a href="/youtube-rpm/<?= htmlspecialchars($r['slug'], ENT_QUOTES, 'UTF-8') ?>" class="rounded-xl bg-slate-950/70 border border-slate-800 hover:border-indigo-500/50 p-3.5 transition block">
          <div class="text-sm font-bold text-white"><?= htmlspecialchars($r['country_name'], ENT_QUOTES, 'UTF-8') ?></div>
          <div class="text-xs text-emerald-400 mt-0.5">$<?= number_format((float)$r['avg_rpm_low'], 2) ?>–$<?= number_format((float)$r['avg_rpm_high'], 2) ?></div>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>
<?php require_once __DIR__ . '/footer.php'; ?>
