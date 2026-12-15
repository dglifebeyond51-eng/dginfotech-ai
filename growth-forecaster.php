<?php
// growth-forecaster.php — 1, 3, and 5-Year YouTube Subscriber & View Forecaster with FAQs
require_once __DIR__ . '/header.php';
?>

<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14">
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-10 shadow-xl">
    <span class="inline-block px-3 py-1 rounded-full bg-indigo-500/10 border border-indigo-500/25 text-indigo-300 text-xs font-semibold mb-3">
      Compounding Trajectory Model
    </span>
    <h1 class="text-2xl sm:text-4xl font-extrabold text-white">YouTube Subscriber &amp; View Growth Forecaster</h1>
    <p class="mt-2 text-sm text-slate-400">
      Project 1-year, 3-year, and 5-year subscriber and view milestones from live upload momentum.
    </p>

    <form id="forecast-form" class="mt-6 flex flex-col sm:flex-row gap-3">
      <input type="text" id="forecast-query" placeholder="Enter @dgbhaktideep, @dhruvrathee, or @MrBeast" class="flex-1 rounded-2xl bg-slate-950 border border-slate-700/80 px-5 py-3.5 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500" required>
      <button type="submit" class="px-6 py-3.5 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm transition">
        Forecast Growth
      </button>
    </form>

    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-400">
      <span>Try:</span>
      <button type="button" data-forecast-preset="@dgbhaktideep" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">@dgbhaktideep</button>
      <button type="button" data-forecast-preset="@dhruvrathee" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">@dhruvrathee</button>
      <button type="button" data-forecast-preset="@lifebeyond51" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">@lifebeyond51</button>
      <button type="button" data-forecast-preset="@OshoOriginalSpeech" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">@OshoOriginalSpeech</button>
    </div>

    <div id="forecast-status" class="mt-4 text-xs text-slate-400"></div>
    <div id="forecast-cards" class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4"></div>
  </div>

  <!-- Server-Rendered SEO Guide Section -->
  <section class="mt-12 rounded-2xl bg-slate-900/60 border border-slate-800 p-6 sm:p-8 text-slate-300 space-y-4">
    <h2 class="text-xl sm:text-2xl font-bold text-white">How Multi-Year YouTube Channel Projections Work</h2>
    <p class="text-sm leading-relaxed text-slate-400">
      Sustainable YouTube growth compounds as back-catalog videos continue accumulating evergreen search and suggested impressions alongside new uploads. Our forecaster models monthly view velocity and applies a view-to-subscriber conversion factor to estimate 1-year, 3-year, and 5-year channel milestones.
    </p>
  </section>

  <?php
  $faqItems = [
      [
          'q' => 'How does the 1–5 year YouTube growth forecaster project future subscribers?',
          'a' => 'The model combines a channel’s current subscriber baseline with its recent monthly view velocity and an estimated view-to-subscriber conversion rate, applying a modest compounding factor as back-catalog videos continue earning evergreen views.',
      ],
      [
          'q' => 'Can new or small YouTube channels use the growth forecaster?',
          'a' => 'Yes. Even channels under 1,000 subscribers (such as @dgbhaktideep) can run live forecasts to see how consistent monthly view velocity compounds over 12, 36, and 60 months.',
      ],
  ];
  require_once __DIR__ . '/faq-section.php';
  ?>
</section>

<script>
(function() {
  const form = document.getElementById('forecast-form');
  const input = document.getElementById('forecast-query');
  const statusEl = document.getElementById('forecast-status');
  const cardsEl = document.getElementById('forecast-cards');

  async function runForecast(q) {
    if (!q) return;
    input.value = q;
    statusEl.textContent = 'Calculating 1–5 year trajectory for ' + q + '...';
    cardsEl.innerHTML = '';
    try {
      const res = await fetch('/api.php?q=' + encodeURIComponent(q));
      const data = JSON.parse(await res.text());
      if (!res.ok || data.error) throw new Error(data.error || 'Forecast failed');

      statusEl.textContent = 'Current baseline for ' + data.channel.title + ': ' + Number(data.channel.subscribers).toLocaleString() + ' subscribers.';
      cardsEl.innerHTML = (data.projections || []).map(p => `
        <div class="rounded-2xl bg-slate-950 border border-slate-800 p-6">
          <p class="text-xs font-bold uppercase tracking-wider text-indigo-400">${p.years}-Year Milestone</p>
          <p class="text-2xl font-extrabold text-white mt-2">${Number(p.projectedSubs).toLocaleString()} Subs</p>
          <p class="text-xs text-slate-400 mt-1">${Number(p.projectedViews).toLocaleString()} cumulative views</p>
        </div>
      `).join('');
    } catch (err) {
      statusEl.textContent = err.message;
    }
  }

  form.addEventListener('submit', e => {
    e.preventDefault();
    runForecast(input.value.trim());
  });
  document.querySelectorAll('[data-forecast-preset]').forEach(btn => {
    btn.addEventListener('click', () => runForecast(btn.getAttribute('data-forecast-preset')));
  });
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
