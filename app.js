// app.js — Interactive YouTube Channel Audit, Pills, Cards & Charts for dginfotech.ai
(function () {
  const form = document.getElementById('yt-search-form');
  const input = document.getElementById('yt-query-input');
  const btn = document.getElementById('yt-analyze-btn');
  const statusBanner = document.getElementById('api-status-banner');
  const resultsContainer = document.getElementById('yt-results-container');

  function formatCompact(num) {
    const n = Number(num || 0);
    if (n >= 1e9) return (n / 1e9).toFixed(2) + 'B';
    if (n >= 1e6) return (n / 1e6).toFixed(1) + 'M';
    if (n >= 1e3) return (n / 1e3).toFixed(1) + 'K';
    return n.toLocaleString();
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function estimateRpm(channel, videos) {
    const blob = (
      (channel.title || '') + ' ' +
      (channel.description || '') + ' ' +
      (videos || []).slice(0, 10).map(v => v.title).join(' ')
    ).toLowerCase();

    const isIndia = (channel.country || '').toUpperCase() === 'IN';
    let baseRpm = isIndia ? 1.35 : 4.20;
    let niche = isIndia ? 'General / Regional (IN)' : 'General Creator';

    if (/\b(finance|investing|stocks|crypto|saas|software|coding|programming|developer|tech|artificial intelligence)\b/i.test(blob)) {
      baseRpm = isIndia ? 3.20 : 12.50;
      niche = 'Tech, AI & Finance';
    } else if (/\b(explainer|documentary|geopolitics|education|science|history|case study)\b/i.test(blob)) {
      baseRpm = isIndia ? 2.10 : 6.80;
      niche = 'Education & Explainers';
    } else if (/\b(bhakti|devotional|spiritual|biography|marathi|sanskrit|katha|temple|sant)\b/i.test(blob)) {
      baseRpm = isIndia ? 1.15 : 4.10;
      niche = 'Devotional & Biography';
    }
    return { rpm: baseRpm, niche };
  }

  function renderAuditResults(data) {
    if (!resultsContainer) return;
    const ch = data.channel || {};
    const videos = data.recentVideos || [];
    const projections = data.projections || [];
    const { rpm, niche } = estimateRpm(ch, videos);

    const monthlyViews = Number(ch.estMonthlyViews || 0);
    const estMonthlyRev = Math.round((monthlyViews / 1000) * rpm);
    const estYearlyRev = estMonthlyRev * 12;

    const outliers = [...videos].sort((a, b) => b.outlierScore - a.outlierScore).slice(0, 6);

    resultsContainer.innerHTML = `
      <!-- Channel Overview Card -->
      <div class="rounded-3xl bg-slate-900/90 border border-slate-800 p-6 sm:p-8 shadow-xl">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-slate-800">
          <div class="flex items-center gap-4">
            ${ch.avatar ? `<img src="${escapeHtml(ch.avatar)}" alt="" class="w-16 h-16 rounded-2xl object-cover border border-slate-700">` : ''}
            <div>
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-xl sm:text-2xl font-extrabold text-white">${escapeHtml(ch.title)}</h2>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-500/20 border border-indigo-500/40 text-indigo-300 text-xs font-bold">
                  Grade ${escapeHtml(ch.grade)} (${escapeHtml(ch.percentile)})
                </span>
              </div>
              <p class="text-xs sm:text-sm text-slate-400 mt-1">
                ${escapeHtml(ch.handle || ch.id)} &bull; Country: ${escapeHtml(ch.country || 'GLOBAL')} &bull; Niche: ${escapeHtml(niche)}
              </p>
            </div>
          </div>
          <div class="flex flex-wrap gap-2">
            <a href="/revenue-estimator" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200 transition">Adjust RPM &rarr;</a>
            <a href="/outliers-seo" class="px-3.5 py-2 rounded-xl bg-indigo-600/20 hover:bg-indigo-600/30 border border-indigo-500/40 text-xs font-semibold text-indigo-200 transition">Full Outlier Scan &rarr;</a>
          </div>
        </div>

        <!-- Core KPI Grid -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 pt-6">
          <div class="rounded-2xl bg-slate-950/80 border border-slate-800/80 p-4">
            <p class="text-xs text-slate-400">Subscribers</p>
            <p class="text-xl font-extrabold text-white mt-1">${formatCompact(ch.subscribers)}</p>
          </div>
          <div class="rounded-2xl bg-slate-950/80 border border-slate-800/80 p-4">
            <p class="text-xs text-slate-400">Total Views</p>
            <p class="text-xl font-extrabold text-white mt-1">${formatCompact(ch.totalViews)}</p>
          </div>
          <div class="rounded-2xl bg-slate-950/80 border border-slate-800/80 p-4">
            <p class="text-xs text-slate-400">Avg Views / Video</p>
            <p class="text-xl font-extrabold text-indigo-300 mt-1">${formatCompact(ch.avgViewsPerVideo)}</p>
          </div>
          <div class="rounded-2xl bg-slate-950/80 border border-slate-800/80 p-4">
            <p class="text-xs text-slate-400">Est. Monthly Views</p>
            <p class="text-xl font-extrabold text-white mt-1">${formatCompact(monthlyViews)}</p>
          </div>
          <div class="rounded-2xl bg-slate-950/80 border border-slate-800/80 p-4">
            <p class="text-xs text-slate-400">Est. Monthly RPM ($${rpm.toFixed(2)})</p>
            <p class="text-xl font-extrabold text-emerald-400 mt-1">$${estMonthlyRev.toLocaleString()}</p>
            <p class="text-[11px] text-slate-500">$${estYearlyRev.toLocaleString()}/yr</p>
          </div>
          <div class="rounded-2xl bg-slate-950/80 border border-slate-800/80 p-4">
            <p class="text-xs text-slate-400">SEO &amp; Engagement</p>
            <p class="text-xl font-extrabold text-amber-300 mt-1">${ch.avgSeoScore}/100</p>
            <p class="text-[11px] text-slate-500">${ch.avgEngagement}% eng. rate</p>
          </div>
        </div>

        <!-- 1-5 Year Growth Projections -->
        ${projections.length ? `
          <div class="mt-6 pt-6 border-t border-slate-800">
            <h3 class="text-sm font-bold uppercase tracking-wider text-slate-300 mb-3">1&ndash;5 Year Subscriber &amp; View Trajectory</h3>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
              ${projections.map(p => `
                <div class="rounded-2xl bg-slate-950/60 border border-slate-800 p-4">
                  <p class="text-xs font-semibold text-indigo-400">${p.years}-Year Forecast</p>
                  <p class="text-lg font-extrabold text-white mt-1">${formatCompact(p.projectedSubs)} Subscribers</p>
                  <p class="text-xs text-slate-400 mt-0.5">${formatCompact(p.projectedViews)} cumulative views</p>
                </div>
              `).join('')}
            </div>
          </div>
        ` : ''}
      </div>

      <!-- Top Viral Outlier Videos -->
      ${outliers.length ? `
        <div class="rounded-3xl bg-slate-900/90 border border-slate-800 p-6 sm:p-8 shadow-xl">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-white">Top Performing &amp; Outlier Videos (Last 30 Uploads)</h3>
            <span class="text-xs text-slate-400">Sorted by outlier multiplier</span>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            ${outliers.map(v => `
              <a href="${escapeHtml(v.url)}" target="_blank" rel="noopener" class="block rounded-2xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 p-4 transition">
                ${v.thumbnail ? `<img src="${escapeHtml(v.thumbnail)}" alt="" class="w-full h-36 object-cover rounded-xl mb-3">` : ''}
                <div class="flex items-center justify-between text-xs font-bold mb-1.5">
                  <span class="px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300">${v.outlierScore}x Outlier</span>
                  <span class="text-emerald-400">SEO ${v.seoScore}/100</span>
                </div>
                <h4 class="text-sm font-semibold text-white line-clamp-2">${escapeHtml(v.title)}</h4>
                <p class="text-xs text-slate-400 mt-2">${Number(v.views).toLocaleString()} views &bull; ${v.engagementRate}% eng.</p>
              </a>
            `).join('')}
          </div>
        </div>
      ` : ''}
    `;

    resultsContainer.classList.remove('hidden');
    resultsContainer.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  async function analyzeChannel(rawQuery) {
    const q = (rawQuery || '').trim();
    if (!q) return;

    if (input) input.value = q;
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<span>Analyzing...</span>';
    }
    if (statusBanner) {
      statusBanner.innerHTML = '<span class="text-indigo-400">Fetching live YouTube Data API v3 metrics for ' + escapeHtml(q) + '...</span>';
    }

    try {
      const res = await fetch('/api.php?q=' + encodeURIComponent(q));
      const text = await res.text();
      let data;
      try {
        data = JSON.parse(text);
      } catch (parseErr) {
        throw new Error('Invalid server response from api.php');
      }

      if (!res.ok || data.error) {
        throw new Error(data.error || 'Channel lookup failed.');
      }

      if (statusBanner) {
        statusBanner.innerHTML = '<span class="text-emerald-400">Live audit complete for ' + escapeHtml(data.channel.title) + ' (' + (data.recentVideos || []).length + ' recent uploads analyzed).</span>';
      }
      renderAuditResults(data);
    } catch (err) {
      if (statusBanner) {
        statusBanner.innerHTML = '<span class="text-rose-400">' + escapeHtml(err.message) + '</span>';
      }
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<span>Deep Analyze</span>';
      }
    }
  }

  // Bind Deep Analyze form submit
  if (form && input) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      analyzeChannel(input.value);
    });
  }

  // Bind all "Try:" pills and Popular Channel cards
  document.querySelectorAll('[data-quick-query]').forEach(function (el) {
    el.addEventListener('click', function () {
      const q = el.getAttribute('data-quick-query');
      if (q) analyzeChannel(q);
    });
  });

  // Auto-run if ?q= is present in URL (e.g. clicking a channel from /top-channels)
  if (input && input.value.trim() !== '') {
    analyzeChannel(input.value.trim());
  }
})();
