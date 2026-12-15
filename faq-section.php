<?php
// faq-section.php — Reusable data-driven FAQ accordion for dginfotech.ai
if (empty($faqItems) or !is_array($faqItems)) {
    return;
}
$faqHeading = $faqHeading ?? 'Frequently asked questions';
?>

<section class="max-w-5xl mx-auto mt-14 mb-6 rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-10 shadow-xl">
  <h2 class="text-2xl sm:text-3xl font-extrabold text-white mb-6">
    <?= htmlspecialchars($faqHeading, ENT_QUOTES, 'UTF-8') ?>
  </h2>

  <div class="divide-y divide-slate-800/90">
    <?php foreach ($faqItems as $idx => $item):
      $qText = (string)($item['q'] ?? '');
      $aText = (string)($item['a'] ?? '');
      if ($qText === '' or $aText === '') continue;
    ?>
      <details class="group py-5 first:pt-1 last:pb-1" <?= $idx === 0 ? 'open' : '' ?>>
        <summary class="flex items-center justify-between gap-4 cursor-pointer list-none text-base sm:text-lg font-bold text-white group-hover:text-indigo-300 transition">
          <span><?= htmlspecialchars($qText, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="shrink-0 w-7 h-7 rounded-full bg-slate-800/80 border border-slate-700/70 flex items-center justify-center text-slate-400 group-open:rotate-180 transition-transform">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
            </svg>
          </span>
        </summary>
        <p class="mt-3 text-sm sm:text-base leading-relaxed text-slate-300">
          <?= htmlspecialchars($aText, ENT_QUOTES, 'UTF-8') ?>
        </p>
      </details>
    <?php endforeach; ?>
  </div>
</section>
