<?php // rpm-calculator.php ?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>YouTube Channel Revenue Estimator — dginfotech.ai</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <link rel="stylesheet" href="styles.css?v=3" />
</head>
<body class="min-h-screen flex flex-col">
  <?php include __DIR__ . '/header.php'; ?>

  <main class="flex-1 max-w-7xl w-full mx-auto px-4 py-8 space-y-6">
    <section class="hero-command-card rounded-3xl p-6 sm:p-8">
      <h1 class="hero-title-gradient text-2xl sm:text-4xl font-black">YouTube Channel Revenue Estimator</h1>
      <p class="text-sm text-slate-300 mt-2 max-w-2xl">Enter only a YouTube channel name or @handle to estimate revenue from live views, detected region, and content signals.</p>
    </section>

    <section class="grid grid-cols-1 lg:grid-cols-12 gap-6">
      <form onsubmit="event.preventDefault(); estimateByChannelOnly();" class="lg:col-span-5 glass-card rounded-2xl p-6 space-y-4">
        <h2 class="text-base font-bold text-white">Channel Lookup Form</h2>
        <div>
          <label for="yt-channel-only" class="block text-xs font-semibold text-slate-300 mb-1.5">YouTube Channel Name or @Handle</label>
          <input id="yt-channel-only" type="text" placeholder="e.g., @dgbhaktideep or @MrBeast" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white" />
        </div>
        <button id="est-submit-btn" type="submit" class="w-full cta-analyze-btn py-2.5 rounded-xl text-sm font-bold text-white cursor-pointer">Estimate Channel Revenue</button>
        <div id="est-status-msg" class="text-xs text-slate-400">Enter a channel name or @handle and submit.</div>
      </form>

      <div class="lg:col-span-7 space-y-6">
        <div class="glass-card rounded-2xl px-5 py-4 flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <img id="est-avatar" src="https://www.youtube.com/img/desktop/yt_1200.png" alt="" class="w-11 h-11 rounded-full border border-slate-700 object-cover" />
            <div>
              <strong id="est-channel-name" class="text-sm sm:text-base font-extrabold text-white block">No Channel Selected</strong>
              <span id="est-channel-meta" class="text-xs text-slate-400">Submit a channel name or @handle to view estimates</span>
            </div>
          </div>
          <span id="est-inferred-badge" class="text-xs font-semibold px-3 py-1 rounded-full bg-blue-500/15 text-blue-300 border border-blue-500/25">Auto RPM Mode</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="glass-card rounded-2xl p-5 border-l-4 border-l-emerald-500">
            <div class="text-xs text-slate-400 font-semibold">EST. MONTHLY REVENUE</div>
            <div id="est-out-monthly" class="text-2xl font-extrabold text-emerald-400 mt-1">$0</div>
          </div>
          <div class="glass-card rounded-2xl p-5 border-l-4 border-l-blue-500">
            <div class="text-xs text-slate-400 font-semibold">EST. ANNUAL RUN-RATE</div>
            <div id="est-out-annual" class="text-2xl font-extrabold text-white mt-1">$0</div>
          </div>
          <div class="glass-card rounded-2xl p-5 border-l-4 border-l-purple-500">
            <div class="text-xs text-slate-400 font-semibold">EST. EFFECTIVE RPM</div>
            <div id="est-out-rpm" class="text-2xl font-extrabold text-purple-400 mt-1">$0.00</div>
          </div>
        </div>

        <div class="glass-card rounded-2xl p-5">
          <h3 class="text-sm font-bold text-white mb-3">12-Month Seasonal Earnings Projection</h3>
          <div class="h-60"><canvas id="rpmSeasonChart"></canvas></div>
        </div>
      </div>
    </section>
  </main>

  <?php include __DIR__ . '/footer.php'; ?>

  <script>
    let seasonChart = null;
    const countryGeoMult = { US: 1.35, GB: 1.30, CA: 1.30, AU: 1.30, DE: 1.25, BR: 0.55, ID: 0.55, IN: 0.38, PK: 0.38, BD: 0.38, GLOBAL: 1.00 };
    function inferBaseRpmFromChannel(ch, videos) {
      const text = [ch.title || '', ch.description || '', ...(ch.topTopics || []), ...(videos || []).slice(0, 10).map(v => v.title || '')].join(' ').toLowerCase();
      if (/(stock|investing|finance|crypto|trading|wealth|loan|mutual fund|money)/i.test(text)) return { rpm: 14.50, label: 'Finance & Investing' };
      if (/(saas|startup|business|marketing|agency|entrepreneur|b2b)/i.test(text)) return { rpm: 12.20, label: 'Business & SaaS' };
      if (/(ai|tech|software|code|programming|python|linux|gadget|review)/i.test(text)) return { rpm: 9.80, label: 'Tech & AI' };
      if (/(bhakti|spiritual|devotional|history|education|tutorial|learn|science|news)/i.test(text)) return { rpm: 6.40, label: 'Education & Culture' };
      if (/(travel|vlog|lifestyle|food|daily|family|routine)/i.test(text)) return { rpm: 4.20, label: 'Lifestyle & Vlogs' };
      if (/(gaming|gameplay|minecraft|bgmi|valorant|stream)/i.test(text)) return { rpm: 2.60, label: 'Gaming' };
      return { rpm: 3.80, label: 'Entertainment & General' };
    }
    function fmtMoney(n) {
      const x = Number.isFinite(n) ? Math.max(0, n) : 0;
      if (x >= 1e6) return '$' + (x / 1e6).toFixed(2) + 'M';
      if (x >= 1e3) return '$' + Math.round(x).toLocaleString();
      return '$' + x.toFixed(0);
    }
    function fmtCompact(n) {
      const x = Number.isFinite(n) ? Math.max(0, n) : 0;
      if (x >= 1e9) return (x / 1e9).toFixed(2) + 'B';
      if (x >= 1e6) return (x / 1e6).toFixed(2) + 'M';
      if (x >= 1e3) return (x / 1e3).toFixed(1) + 'K';
      return Math.round(x).toLocaleString();
    }
    async function estimateByChannelOnly() {
      const query = (document.getElementById('yt-channel-only').value || '').trim();
      const statusEl = document.getElementById('est-status-msg');
      const btnEl = document.getElementById('est-submit-btn');
      if (!query) return;
      btnEl.disabled = true;
      btnEl.textContent = 'Analyzing Channel...';
      statusEl.className = 'text-xs text-blue-400';
      statusEl.textContent = `Fetching channel stats for "${query}"...`;
      try {
        const res = await fetch(`api.php?q=${encodeURIComponent(query)}`);
        const data = await res.json();
        if (!res.ok || data.error) throw new Error(data.error || 'Could not retrieve channel details.');
        const ch = data.channel || {};
        const monthlyViews = Math.max(0, Number(ch.estMonthlyViews) || 0);
        const country = (ch.country || 'GLOBAL').toUpperCase();
        const geoMult = countryGeoMult[country] || 1.00;
        const inferred = inferBaseRpmFromChannel(ch, data.recentVideos || []);
        const totalMonthly = ((monthlyViews / 1000) * (inferred.rpm * geoMult)) * 1.45;
        const effRpm = monthlyViews > 0 ? totalMonthly / (monthlyViews / 1000) : 0;
        const weights = [0.78, 0.82, 0.90, 0.94, 0.96, 1.00, 0.95, 0.98, 1.04, 1.12, 1.24, 1.27];
        const series = weights.map(w => Math.round(totalMonthly * w));
        const annual = series.reduce((a, b) => a + b, 0);

        if (ch.avatar) document.getElementById('est-avatar').src = ch.avatar;
        document.getElementById('est-channel-name').textContent = ch.title || query;
        document.getElementById('est-channel-meta').textContent = `${ch.handle ? ch.handle + ' • ' : ''}${fmtCompact(ch.subscribers || 0)} subs • ~${fmtCompact(monthlyViews)} monthly views • ${country}`;
        document.getElementById('est-inferred-badge').textContent = `${inferred.label} (${geoMult.toFixed(2)}x Geo)`;
        document.getElementById('est-out-monthly').textContent = fmtMoney(totalMonthly);
        document.getElementById('est-out-annual').textContent = fmtMoney(annual);
        document.getElementById('est-out-rpm').textContent = '$' + effRpm.toFixed(2);
        if (seasonChart) { seasonChart.data.datasets[0].data = series; seasonChart.update(); }
        statusEl.className = 'text-xs text-emerald-400';
        statusEl.textContent = `Estimated from ${ch.title || query}'s live upload velocity.`;
      } catch (err) {
        statusEl.className = 'text-xs text-rose-400';
        statusEl.textContent = err.message;
      } finally {
        btnEl.disabled = false;
        btnEl.textContent = 'Estimate Channel Revenue';
      }
    }
    window.addEventListener('DOMContentLoaded', () => {
      seasonChart = new Chart(document.getElementById('rpmSeasonChart'), {
        type: 'bar',
        data: { labels: ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'], datasets: [{ data: Array(12).fill(0), backgroundColor: 'rgba(59,130,246,0.75)', borderRadius: 6 }] },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
      });
    });
  </script>
</body>
</html>
