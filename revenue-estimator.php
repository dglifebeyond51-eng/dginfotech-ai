<?php
// revenue-estimator.php — Interactive YouTube Revenue & RPM Calculator with SEO RPM Table & FAQs
require_once __DIR__ . '/header.php';
?>

<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14">
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-10 shadow-xl">
    <span class="inline-block px-3 py-1 rounded-full bg-emerald-500/10 border border-emerald-500/25 text-emerald-300 text-xs font-semibold mb-3">
      AdSense &amp; Sponsorship Calculator
    </span>
    <h1 class="text-2xl sm:text-4xl font-extrabold text-white">YouTube Revenue &amp; RPM Estimator</h1>
    <p class="mt-2 text-sm text-slate-400">
      Calculate daily, monthly, and yearly YouTube earnings based on monthly views and niche RPM—or load live channel stats for <button type="button" onclick="document.getElementById('rev-channel-handle').value='@dgbhaktideep'" class="text-indigo-400 hover:underline">@dgbhaktideep</button> or <button type="button" onclick="document.getElementById('rev-channel-handle').value='@dhruvrathee'" class="text-indigo-400 hover:underline">@dhruvrathee</button>.
    </p>

    <!-- Optional Live Channel Prefill -->
    <div class="mt-6 flex flex-col sm:flex-row gap-2.5">
      <input type="text" id="rev-channel-handle" placeholder="Prefill monthly views from @dgbhaktideep or @dhruvrathee" class="flex-1 rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-2.5 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500">
      <button type="button" id="rev-fetch-btn" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-semibold transition">
        Load Channel Views
      </button>
    </div>

    <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="space-y-5">
        <div>
          <div class="flex justify-between text-sm mb-2">
            <label for="rev-views" class="font-medium text-slate-200">Estimated Monthly Views</label>
            <span id="rev-views-label" class="font-bold text-indigo-400">500,000</span>
          </div>
          <input type="range" id="rev-views" min="10000" max="20000000" step="10000" value="500000" class="w-full accent-indigo-500">
        </div>

        <div>
          <div class="flex justify-between text-sm mb-2">
            <label for="rev-rpm" class="font-medium text-slate-200">Average RPM ($ per 1,000 views)</label>
            <span id="rev-rpm-label" class="font-bold text-emerald-400">$2.50</span>
          </div>
          <input type="range" id="rev-rpm" min="0.25" max="25.00" step="0.25" value="2.50" class="w-full accent-emerald-500">
        </div>

        <div>
          <label for="rev-niche-preset" class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Quick Niche &amp; Region Preset</label>
          <select id="rev-niche-preset" class="w-full rounded-xl bg-slate-950 border border-slate-700/80 px-4 py-2.5 text-sm text-white outline-none focus:border-indigo-500">
            <option value="1.10">Devotional, Biography &amp; Culture (India) — $1.10 RPM</option>
            <option value="2.50" selected>Education &amp; Explainers (India / Global Mix) — $2.50 RPM</option>
            <option value="8.50">Tech, AI &amp; Software Tutorials (Global) — $8.50 RPM</option>
            <option value="14.00">Personal Finance &amp; Investing (Tier-1) — $14.00 RPM</option>
            <option value="0.75">Entertainment, Vlogs &amp; Music (India) — $0.75 RPM</option>
          </select>
        </div>
      </div>

      <div class="rounded-2xl bg-slate-950/90 border border-slate-800 p-6 flex flex-col justify-between space-y-4">
        <div>
          <p class="text-xs uppercase tracking-wider text-slate-400 font-semibold">Estimated Monthly AdSense</p>
          <p id="rev-monthly-out" class="text-3xl sm:text-4xl font-extrabold text-emerald-400 mt-1">$1,250</p>
        </div>
        <div class="grid grid-cols-2 gap-4 pt-4 border-t border-slate-800">
          <div>
            <p class="text-xs text-slate-400">Daily Estimate</p>
            <p id="rev-daily-out" class="text-lg font-bold text-white mt-0.5">$42</p>
          </div>
          <div>
            <p class="text-xs text-slate-400">Yearly Projection</p>
            <p id="rev-yearly-out" class="text-lg font-bold text-indigo-300 mt-0.5">$15,000</p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Server-Rendered SEO Content & RPM Benchmark Table -->
  <section class="mt-12 rounded-2xl bg-slate-900/60 border border-slate-800 p-6 sm:p-8 text-slate-300 space-y-6">
    <h2 class="text-xl sm:text-2xl font-bold text-white">How YouTube RPM &amp; AdSense Earnings Are Calculated</h2>
    <p class="text-sm leading-relaxed text-slate-400">
      Revenue Per Mille (RPM) measures actual creator earnings per 1,000 monetized views after YouTube's platform revenue share. Unlike raw CPM (what advertisers pay), RPM reflects real take-home ad revenue across long-form videos and Shorts, varying significantly by viewer geography, video length (mid-roll eligibility at 8+ minutes), and advertiser demand.
    </p>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-xs sm:text-sm border-collapse">
        <thead>
          <tr class="border-b border-slate-800 text-slate-200">
            <th class="py-2.5 pr-4">Content Niche</th>
            <th class="py-2.5 pr-4">Typical India RPM (USD)</th>
            <th class="py-2.5 pr-4">Typical US / Tier-1 RPM (USD)</th>
            <th class="py-2.5">Primary Monetization Driver</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-800/70 text-slate-400">
          <tr>
            <td class="py-2.5 pr-4 font-medium text-slate-200">Finance, SaaS &amp; AI Tutorials</td>
            <td class="py-2.5 pr-4">$1.80 &ndash; $4.50</td>
            <td class="py-2.5 pr-4">$12.00 &ndash; $28.00</td>
            <td class="py-2.5">High-intent B2B &amp; fintech advertisers</td>
          </tr>
          <tr>
            <td class="py-2.5 pr-4 font-medium text-slate-200">Tech Reviews &amp; Coding</td>
            <td class="py-2.5 pr-4">$1.20 &ndash; $3.00</td>
            <td class="py-2.5 pr-4">$8.00 &ndash; $16.00</td>
            <td class="py-2.5">Consumer electronics &amp; developer tools</td>
          </tr>
          <tr>
            <td class="py-2.5 pr-4 font-medium text-slate-200">Devotional, Biography &amp; Culture</td>
            <td class="py-2.5 pr-4">$0.60 &ndash; $1.60</td>
            <td class="py-2.5 pr-4">$3.50 &ndash; $7.50</td>
            <td class="py-2.5">High watch-time retention &amp; repeat series views</td>
          </tr>
          <tr>
            <td class="py-2.5 pr-4 font-medium text-slate-200">Entertainment, Vlogs &amp; Music</td>
            <td class="py-2.5 pr-4">$0.40 &ndash; $1.10</td>
            <td class="py-2.5 pr-4">$2.50 &ndash; $5.50</td>
            <td class="py-2.5">High volume scale &amp; YouTube Premium watch share</td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <?php
  $faqItems = [
      [
          'q' => 'What is the difference between YouTube CPM and RPM?',
          'a' => 'CPM (Cost Per Mille) is the gross rate advertisers pay per 1,000 ad impressions before YouTube’s revenue share. RPM (Revenue Per Mille) is your actual take-home earnings per 1,000 total video views across ads, YouTube Premium, and Shorts.',
      ],
      [
          'q' => 'What is a typical YouTube RPM in India compared to the US?',
          'a' => 'In India, YouTube RPM typically ranges from $0.40 to $1.60 for entertainment, vlogs, and devotional content, and $1.50 to $4.50 for tech and finance. In the US and Tier-1 markets, RPM commonly ranges from $3.50 to $25.00+ depending on advertiser demand.',
      ],
      [
          'q' => 'How can I estimate earnings for a specific YouTube channel?',
          'a' => 'Enter any channel @handle into the Channel Lookup box at the top of this calculator to load its estimated monthly views, then adjust the RPM slider or niche preset to model monthly and annual AdSense run-rates.',
      ],
  ];
  require_once __DIR__ . '/faq-section.php';
  ?>
</section>

<script>
(function() {
  const viewsInput = document.getElementById('rev-views');
  const rpmInput = document.getElementById('rev-rpm');
  const presetSelect = document.getElementById('rev-niche-preset');
  const fetchBtn = document.getElementById('rev-fetch-btn');
  const handleInput = document.getElementById('rev-channel-handle');

  function recalc() {
    const views = Number(viewsInput.value || 0);
    const rpm = Number(rpmInput.value || 0);
    const monthly = (views / 1000) * rpm;
    document.getElementById('rev-views-label').textContent = views.toLocaleString();
    document.getElementById('rev-rpm-label').textContent = '$' + rpm.toFixed(2);
    document.getElementById('rev-monthly-out').textContent = '$' + Math.round(monthly).toLocaleString();
    document.getElementById('rev-daily-out').textContent = '$' + Math.round(monthly / 30).toLocaleString();
    document.getElementById('rev-yearly-out').textContent = '$' + Math.round(monthly * 12).toLocaleString();
  }

  viewsInput.addEventListener('input', recalc);
  rpmInput.addEventListener('input', recalc);
  presetSelect.addEventListener('change', () => {
    rpmInput.value = presetSelect.value;
    recalc();
  });

  if (fetchBtn) {
    fetchBtn.addEventListener('click', async () => {
      const q = (handleInput.value || '').trim();
      if (!q) return;
      fetchBtn.disabled = true;
      fetchBtn.textContent = 'Loading...';
      try {
        const res = await fetch('/api.php?q=' + encodeURIComponent(q));
        const data = await res.json();
        if (data.channel && data.channel.estMonthlyViews) {
          viewsInput.value = Math.min(20000000, Math.max(10000, data.channel.estMonthlyViews));
          recalc();
        }
      } catch (e) {}
      fetchBtn.disabled = false;
      fetchBtn.textContent = 'Load Channel Views';
    });
  }
  recalc();
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
