<?php
// instagram.php — Instagram Creator & Business Intelligence Suite (Official Meta Graph API + Interactive Preview Mode)
$pageTitle = 'Instagram Profile Audit, Engagement Rate & Outlier Reels Analyzer | dginfotech.ai';
$pageDescription = 'Audit public Instagram Creator and Business accounts for engagement rate, median likes, 2x+ viral outlier Reels, format mix, best posting days, sponsorship deal estimates, and AI captions.';
require_once __DIR__ . '/header.php';

$initialHandle = trim((string)($_GET['u'] ?? $_GET['q'] ?? ''));
if ($initialHandle !== '' && $initialHandle[0] !== '@') {
    $initialHandle = '@' . ltrim($initialHandle, '@');
}
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-10 space-y-6">
  <!-- Two-Column Showcase Hero -->
  <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-[#150f26] to-pink-950/40 border border-slate-800/90 p-6 sm:p-10 shadow-2xl">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
      <!-- Left Column -->
      <div class="lg:col-span-7 space-y-5">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-pink-500/15 border border-pink-500/30 text-pink-300 text-xs font-semibold">
          <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
          <span>Meta Graph API &bull; Instagram Business Discovery</span>
        </div>

        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-white leading-[1.12]">
          Instagram Creator &amp; Reels Intelligence
        </h1>

        <p class="text-sm sm:text-base text-slate-300 max-w-2xl leading-relaxed">
          Enter any public Instagram <strong class="text-white">Creator or Business @username</strong> to analyze engagement rate, median likes, <strong class="text-white">2x+ outlier Reels</strong>, format mix, best posting days, sponsorship rates, and caption hooks.
        </p>

        <form id="ig-search-form" class="pt-1 flex flex-col sm:flex-row gap-3">
          <input
            type="text"
            id="ig-query-input"
            value="<?= htmlspecialchars($initialHandle, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="e.g. @dgbhaktideep, @natgeo, @mrbeast"
            class="flex-1 rounded-2xl bg-[#070b14] border border-slate-700/80 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/30 px-5 py-3.5 sm:py-4 text-white placeholder-slate-500 text-sm sm:text-base outline-none transition"
            required
          >
          <button
            type="submit"
            id="ig-analyze-btn"
            class="px-7 py-3.5 sm:py-4 rounded-2xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white font-bold text-sm sm:text-base shadow-lg shadow-indigo-600/25 transition flex items-center justify-center gap-2 shrink-0 cursor-pointer"
          >
            <span>Analyze Profile</span>
            <span aria-hidden="true">&rarr;</span>
          </button>
        </form>

        <div class="pt-1 space-y-3 text-xs">
          <div class="flex flex-wrap items-center gap-2 text-slate-400">
            <span class="font-semibold text-slate-300 mr-0.5">Instant sample:</span>
            <button type="button" data-ig-quick="@dgbhaktideep" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@dgbhaktideep</button>
            <button type="button" data-ig-quick="@natgeo" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@natgeo</button>
            <button type="button" data-ig-quick="@mrbeast" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@mrbeast</button>
            <button type="button" data-ig-quick="@cristiano" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@cristiano</button>
          </div>
          <div id="ig-status-banner" class="text-slate-400"></div>
        </div>
      </div>

      <!-- Right Column -->
      <div class="lg:col-span-5">
        <div class="rounded-2xl bg-slate-950/80 border border-slate-800/90 p-5 sm:p-6 shadow-xl space-y-4">
          <div class="flex items-center justify-between gap-2 border-b border-slate-800/80 pb-3">
            <div>
              <span class="text-[11px] font-bold uppercase tracking-wider text-pink-400 block">Instagram Signals</span>
              <span class="text-sm sm:text-base font-extrabold text-white">Reels, Engagement &amp; Deal Value</span>
            </div>
            <span class="px-2.5 py-1 rounded-lg bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-[11px] font-bold whitespace-nowrap shrink-0">
              API Ready
            </span>
          </div>

          <div class="grid grid-cols-1 gap-2.5">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-900/90 border border-slate-800 px-4 py-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-white">Engagement Rate Benchmark</p>
                <p class="text-[11px] text-slate-400">(Avg Likes + Comments) &divide; Followers across recent posts</p>
              </div>
              <span class="px-2.5 py-1 rounded-md bg-indigo-500/15 text-indigo-300 text-[11px] font-bold whitespace-nowrap shrink-0">ER %</span>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-900/90 border border-slate-800 px-4 py-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-white">Viral Outlier Reels Scanner</p>
                <p class="text-[11px] text-slate-400">Flags posts performing 2x+ above median engagement</p>
              </div>
              <span class="px-2.5 py-1 rounded-md bg-pink-500/15 text-pink-300 text-[11px] font-bold whitespace-nowrap shrink-0">2x+ Ready</span>
            </div>

            <div class="flex items-center justify-between gap-3 rounded-xl bg-slate-900/90 border border-slate-800 px-4 py-3">
              <div class="min-w-0">
                <p class="text-xs font-bold text-white">Brand Sponsorship Estimator</p>
                <p class="text-[11px] text-slate-400">Models Reel &amp; Post deal rates by audience scale</p>
              </div>
              <span class="px-2.5 py-1 rounded-md bg-emerald-500/15 text-emerald-300 text-[11px] font-bold whitespace-nowrap shrink-0">Deal Rate</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Results Container -->
  <div id="ig-results-container" class="hidden space-y-6"></div>

  <!-- Info Card -->
  <section class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 text-slate-300 space-y-4 shadow-xl">
    <h2 class="text-xl sm:text-2xl font-bold text-white">How dginfotech.ai Audits Instagram Profiles</h2>
    <p class="text-sm leading-relaxed text-slate-400">
      Our Instagram engine connects to Meta’s official Graph API <code class="text-indigo-300">business_discovery</code> endpoint for public Creator and Business accounts. Unlike personal accounts (which Meta restricts from public API queries), professional profiles expose follower counts, media counts, recent Reels/posts, likes, and comments—enabling accurate median engagement baselines and sponsorship deal modeling.
    </p>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 text-xs sm:text-sm">
      <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-5">
        <h3 class="font-bold text-white mb-1">1. True Engagement Rate</h3>
        <p class="text-slate-400">Measures real interaction intensity (likes + comments relative to follower count) rather than vanity follower totals.</p>
      </div>
      <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-5">
        <h3 class="font-bold text-white mb-1">2. Outlier Reels &amp; Carousels</h3>
        <p class="text-slate-400">Computes the channel median per post to surface high-performing formats and repeatable content hooks.</p>
      </div>
      <div class="rounded-2xl bg-slate-950/70 border border-slate-800/80 p-5">
        <h3 class="font-bold text-white mb-1">3. Hook &amp; Hashtag Limits</h3>
        <p class="text-slate-400">Generates 125-character above-the-fold Instagram hooks and deduplicated niche hashtag sets (&le;30 tags).</p>
      </div>
    </div>
  </section>

  <?php
  $faqItems = [
      [
          'q' => 'Which Instagram accounts can be audited on dginfotech.ai?',
          'a' => 'Meta’s official Graph API supports public Instagram Creator and Business accounts via business_discovery. Private and personal accounts are restricted by Meta policy.',
      ],
      [
          'q' => 'How is the estimated Reel sponsorship rate calculated?',
          'a' => 'Estimated brand deal rates are modeled from follower count, average engagement rate per post/Reel, and content tier benchmarks rather than standard ad RPM.',
      ],
      [
          'q' => 'Why does Instagram show Preview Mode before adding a Meta token?',
          'a' => 'When META_IG_ACCESS_TOKEN and META_IG_USER_ID are not yet configured in config.php, the portal returns a structured preview response so you can test the full analytics UI and connect live Meta Graph API credentials anytime.',
      ],
  ];
  require_once __DIR__ . '/faq-section.php';
  ?>
</section>

<script>
(function () {
  var lastIgData = null;
  var activeIgFormat = 'all';

  function escHtml(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function fmtNum(n) {
    var x = Number(n || 0);
    return isNaN(x) ? '0' : x.toLocaleString('en-US');
  }
  function fmtCompact(n) {
    var x = Number(n || 0);
    if (x >= 1e9) return (x / 1e9).toFixed(2).replace(/\.00$/, '') + 'B';
    if (x >= 1e6) return (x / 1e6).toFixed(2).replace(/\.00$/, '') + 'M';
    if (x >= 1e3) return (x / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
    return fmtNum(x);
  }
  function truncateAtWord(str, maxLen) {
    var clean = String(str || '').replace(/\s+/g, ' ').trim();
    if (clean.length <= maxLen) return clean;
    var sliced = clean.slice(0, maxLen);
    var sp = sliced.lastIndexOf(' ');
    return (sp > Math.floor(maxLen * 0.55) ? sliced.slice(0, sp) : sliced).trim();
  }

  function buildIgFormatDonutSvg(reelsPct, carouselPct, imagePct) {
    var r = 34;
    var c = 2 * Math.PI * r;
    var rDash = (reelsPct / 100) * c;
    var cDash = (carouselPct / 100) * c;
    var iDash = (imagePct / 100) * c;
    if (reelsPct === 0 && carouselPct === 0 && imagePct === 0) {
      return '<svg width="88" height="88" viewBox="0 0 88 88" class="shrink-0"><circle cx="44" cy="44" r="' + r + '" fill="none" stroke="#334155" stroke-width="10" /></svg>';
    }
    return (
      '<svg width="88" height="88" viewBox="0 0 88 88" class="shrink-0 -rotate-90">' +
        '<circle cx="44" cy="44" r="' + r + '" fill="none" stroke="#1e293b" stroke-width="10" />' +
        '<circle cx="44" cy="44" r="' + r + '" fill="none" stroke="#ec4899" stroke-width="10" stroke-dasharray="' + rDash.toFixed(2) + ' ' + c.toFixed(2) + '" stroke-dashoffset="0" />' +
        '<circle cx="44" cy="44" r="' + r + '" fill="none" stroke="#6366f1" stroke-width="10" stroke-dasharray="' + cDash.toFixed(2) + ' ' + c.toFixed(2) + '" stroke-dashoffset="' + (-rDash).toFixed(2) + '" />' +
        '<circle cx="44" cy="44" r="' + r + '" fill="none" stroke="#10b981" stroke-width="10" stroke-dasharray="' + iDash.toFixed(2) + ' ' + c.toFixed(2) + '" stroke-dashoffset="' + (-(rDash + cDash)).toFixed(2) + '" />' +
      '</svg>'
    );
  }

  function exportIgCsv(data) {
    if (!data || !data.profile) return;
    var p = data.profile;
    var posts = Array.isArray(data.media) ? data.media : [];
    var rows = [
      ['Instagram Profile Audit', p.handle || '', new Date().toISOString().slice(0, 10)],
      ['Caption', 'Format', 'Date', 'Likes', 'Comments', 'Views', 'Total Engagement', 'Outlier Ratio', 'Permalink']
    ];
    posts.forEach(function (it) {
      rows.push([
        it.caption || '',
        it.isReel ? 'REELS' : (it.mediaType || 'POST'),
        it.date || '',
        it.likes || 0,
        it.comments || 0,
        it.views != null ? it.views : (it.view_count != null ? it.view_count : ''),
        it.totalEng || ((it.likes || 0) + (it.comments || 0)),
        (it.outlierRatio || 0) + 'x',
        it.permalink || ''
      ]);
    });
    var csv = rows.map(function (r) {
      return r.map(function (cell) {
        return '"' + String(cell == null ? '' : cell).replace(/"/g, '""') + '"';
      }).join(',');
    }).join('\r\n');
    var blob = new Blob(['\uFEFF' + csv], { type: 'text/csv;charset=utf-8;' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'dginfotech-ig-' + (p.username || 'profile') + '-' + new Date().toISOString().slice(0, 10) + '.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
  }

  function renderIgDashboard(data) {
    lastIgData = data;
    var container = document.getElementById('ig-results-container');
    if (!container || !data || !data.ok || !data.profile) return;

    var p = data.profile;
    var m = data.metrics || {};
    var posts = Array.isArray(data.media) ? data.media : [];
    var isPreview = Boolean(data.preview_mode);

    // Format Breakdown (Reels vs Carousels vs Images)
    var reelsCnt = 0, carouselCnt = 0, imageCnt = 0;
    var reelsEng = 0, carouselEng = 0, imageEng = 0;
    var hasAnyViews = false;

    posts.forEach(function (it) {
      var eng = Number(it.totalEng != null ? it.totalEng : ((it.likes || 0) + (it.comments || 0)));
      var mt = String(it.mediaType || '').toUpperCase();
      if (it.views != null || it.view_count != null) hasAnyViews = true;
      if (it.isReel || mt === 'REELS' || mt === 'VIDEO') {
        reelsCnt++;
        reelsEng += eng;
      } else if (mt.indexOf('CAROUSEL') !== -1) {
        carouselCnt++;
        carouselEng += eng;
      } else {
        imageCnt++;
        imageEng += eng;
      }
    });

    var totalPosts = Math.max(1, posts.length);
    var reelsPct = posts.length ? Math.round((reelsCnt / totalPosts) * 100) : 0;
    var carouselPct = posts.length ? Math.round((carouselCnt / totalPosts) * 100) : 0;
    var imagePct = posts.length ? Math.max(0, 100 - reelsPct - carouselPct) : 0;
    var avgReelsEng = reelsCnt ? Math.round(reelsEng / reelsCnt) : 0;
    var avgCarouselEng = carouselCnt ? Math.round(carouselEng / carouselCnt) : 0;
    var avgImageEng = imageCnt ? Math.round(imageEng / imageCnt) : 0;

    // Best Day to Post & Posting Cadence (from post dates)
    var dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    var dayStats = dayNames.map(function (name) { return { name: name, count: 0, engSum: 0 }; });
    var parsedDates = [];
    posts.forEach(function (it) {
      var dStr = it.timestamp || it.date || '';
      var ts = Date.parse(dStr);
      if (!isNaN(ts)) {
        parsedDates.push(ts);
        var dObj = new Date(ts);
        var di = dObj.getDay();
        var eng = Number(it.totalEng != null ? it.totalEng : ((it.likes || 0) + (it.comments || 0)));
        dayStats[di].count++;
        dayStats[di].engSum += eng;
      }
    });
    var bestDay = { name: '—', avg: 0 };
    var maxDayAvg = 0;
    dayStats.forEach(function (ds) {
      var avg = ds.count ? Math.round(ds.engSum / ds.count) : 0;
      ds.avg = avg;
      if (avg > maxDayAvg) {
        maxDayAvg = avg;
        bestDay = { name: ds.name, avg: avg };
      }
    });
    var postsPerWeek = '—';
    if (parsedDates.length >= 2) {
      parsedDates.sort(function (a, b) { return b - a; });
      var spanDays = Math.max(1, (parsedDates[0] - parsedDates[parsedDates.length - 1]) / 86400000);
      postsPerWeek = ((parsedDates.length / spanDays) * 7).toFixed(1) + '/wk';
    }

    // Top Hashtags extracted from captions
    var tagMap = {};
    posts.forEach(function (it) {
      var cap = String(it.caption || '');
      var matches = cap.match(/#[\p{L}\p{N}_]+/gu) || [];
      var eng = Number(it.totalEng != null ? it.totalEng : ((it.likes || 0) + (it.comments || 0)));
      var seenInPost = {};
      matches.forEach(function (tg) {
        var key = tg.toLowerCase();
        if (seenInPost[key]) return;
        seenInPost[key] = true;
        if (!tagMap[key]) tagMap[key] = { tag: tg, count: 0, engSum: 0 };
        tagMap[key].count++;
        tagMap[key].engSum += eng;
      });
    });
    var topTags = Object.keys(tagMap).map(function (k) {
      var t = tagMap[k];
      return { tag: t.tag, count: t.count, avgEng: Math.round(t.engSum / t.count) };
    }).sort(function (a, b) {
      return b.avgEng - a.avgEng;
    }).slice(0, 8);

    var filteredPosts = posts.filter(function (item) {
      if (activeIgFormat === 'reels') return item.isReel;
      if (activeIgFormat === 'posts') return !item.isReel;
      return true;
    });

    function fmtBtnCls(active) {
      return active
        ? 'px-3 py-1 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow cursor-pointer'
        : 'dg-nav-pill px-3 py-1 rounded-lg text-xs font-semibold text-slate-300 cursor-pointer';
    }

    var modeBanner = isPreview
      ? '<div class="rounded-2xl bg-amber-500/10 border border-amber-500/30 px-4 py-3 text-xs sm:text-sm text-amber-200 flex flex-wrap items-center justify-between gap-2">' +
          '<span><strong>Interactive Preview Mode:</strong> Showing modeled analytics structure. Add <code>META_IG_ACCESS_TOKEN</code> and <code>META_IG_USER_ID</code> in <code>config.php</code> to switch to live Meta Graph API data.</span>' +
          '<span class="px-2 py-0.5 rounded bg-amber-500/20 text-[11px] font-bold uppercase">Demo Data</span>' +
        '</div>'
      : '';

    var postRows = filteredPosts.map(function (item) {
      var outRatio = Number(item.outlierRatio || 0);
      var outBadge = outRatio >= 2.0
        ? '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/15 border border-emerald-500/30 text-emerald-400">' + outRatio.toFixed(1) + 'x</span>'
        : '<span class="text-xs font-mono text-slate-400">' + outRatio.toFixed(1) + 'x</span>';
      var fmtTag = item.isReel
        ? '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-pink-500/15 text-pink-300 border border-pink-500/30">Reel</span>'
        : '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-500/15 text-indigo-300 border border-indigo-500/30">' + escHtml(item.mediaType || 'Post') + '</span>';
      var viewsVal = item.views != null ? item.views : (item.view_count != null ? item.view_count : null);
      var viewsTd = hasAnyViews
        ? '<td class="py-3 px-3 font-semibold text-indigo-300 whitespace-nowrap">' + (viewsVal != null ? fmtCompact(viewsVal) : '—') + '</td>'
        : '';

      return (
        '<tr class="hover:bg-slate-800/35 transition">' +
          '<td class="py-3 pr-3">' +
            '<div class="min-w-[200px] max-w-[340px]">' +
              '<a href="' + escHtml(item.permalink || '#') + '" target="_blank" rel="noopener" class="font-bold text-xs sm:text-sm text-white hover:text-indigo-400 transition line-clamp-1 block">' +
                escHtml(item.caption || 'Instagram Post') +
              '</a>' +
              '<div class="flex items-center gap-2 mt-1">' + fmtTag + '<span class="text-[11px] text-slate-400">' + escHtml(item.date || '') + '</span></div>' +
            '</div>' +
          '</td>' +
          viewsTd +
          '<td class="py-3 px-3 font-bold text-white whitespace-nowrap">' + fmtNum(item.likes) + '</td>' +
          '<td class="py-3 px-3 text-slate-300 whitespace-nowrap">' + fmtNum(item.comments) + '</td>' +
          '<td class="py-3 px-3 whitespace-nowrap">' + outBadge + '</td>' +
          '<td class="py-3 pl-3 text-right whitespace-nowrap">' +
            '<a href="' + escHtml(item.permalink || '#') + '" target="_blank" rel="noopener" class="inline-flex items-center px-3 py-1 rounded-full bg-indigo-600 text-white text-[11px] font-bold">Open &rarr;</a>' +
          '</td>' +
        '</tr>'
      );
    }).join('');

    var hooks = [
      truncateAtWord('Stop scrolling if you care about ' + (p.category || 'growth') + ' — here is what actually works.', 125),
      truncateAtWord('3 lessons from ' + (p.handle || '@creator') + ' that changed how we create Reels.', 125),
      truncateAtWord('Save this before your next upload: the ' + (p.category || 'creator') + ' checklist.', 125)
    ];
    var defaultHashtags = topTags.length >= 3
      ? topTags.map(function (t) { return t.tag; }).join(' ')
      : '#' + String(p.username || 'creator').replace(/[^a-zA-Z0-9_]/g, '') + ' #instagramreels #contentcreator #creatorgrowth #reelsindia #digitalmarketing #viralreels #socialmediatips';

    var dayBarsHtml = dayStats.map(function (ds) {
      var pct = maxDayAvg > 0 ? Math.max(10, Math.round((ds.avg / maxDayAvg) * 100)) : 6;
      var isBest = (ds.name === bestDay.name && ds.avg > 0);
      var barBg = isBest
        ? 'linear-gradient(180deg, #f59e0b 0%, #db2777 100%)'
        : (ds.count ? 'linear-gradient(180deg, #818cf8 0%, #4f46e5 100%)' : '#1e293b');
      return (
        '<div style="display:flex;flex-direction:column;align-items:center;gap:6px;min-width:0;">' +
          '<span style="font-size:11px;font-weight:700;color:' + (isBest ? '#ec4899' : '#94a3b8') + ';">' + (ds.count ? fmtCompact(ds.avg) : '—') + '</span>' +
          '<div style="width:100%;height:110px;border-radius:10px;background:rgba(15,23,42,0.08);border:1px solid rgba(148,163,184,0.22);display:flex;align-items:flex-end;padding:4px;box-sizing:border-box;">' +
            '<div style="width:100%;height:' + (ds.count ? pct : 6) + '%;border-radius:7px;background:' + barBg + ';transition:height 0.25s ease;" title="' + ds.name + ': ' + fmtNum(ds.avg) + ' avg eng (' + ds.count + ' posts)"></div>' +
          '</div>' +
          '<span style="font-size:12px;font-weight:700;color:' + (isBest ? '#ec4899' : '#475569') + ';">' + ds.name + '</span>' +
          '<span style="font-size:10px;color:#64748b;">' + ds.count + ' post' + (ds.count === 1 ? '' : 's') + '</span>' +
        '</div>'
      );
    }).join('');

    var hashtagCardsHtml = topTags.length
      ? topTags.map(function (t) {
          return (
            '<div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-950/80 border border-slate-800 text-xs">' +
              '<span class="font-bold text-indigo-300">' + escHtml(t.tag) + '</span>' +
              '<span class="text-[11px] font-mono text-emerald-400">' + fmtCompact(t.avgEng) + ' avg</span>' +
              '<span class="text-[10px] text-slate-500">(' + t.count + ')</span>' +
            '</div>'
          );
        }).join('')
      : '<p class="text-xs text-slate-400">No hashtags found in recent captions.</p>';

    container.innerHTML =
      modeBanner +
      // Profile Summary Card
      '<div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-6">' +
        '<div class="flex flex-wrap items-center justify-between gap-4">' +
          '<div class="flex items-center gap-4">' +
            (p.avatar
              ? '<img src="' + escHtml(p.avatar) + '" alt="" class="w-16 h-16 rounded-full object-cover border-2 border-indigo-500/40 shrink-0">'
              : '<span class="w-16 h-16 rounded-full bg-gradient-to-br from-indigo-600 to-pink-600 text-white font-extrabold text-xl flex items-center justify-center shrink-0">' + escHtml((p.username || 'IG').slice(0, 2).toUpperCase()) + '</span>') +
            '<div>' +
              '<div class="flex flex-wrap items-center gap-2">' +
                '<h2 class="text-xl sm:text-2xl font-extrabold text-white">' + escHtml(p.name || p.handle) + '</h2>' +
                '<span class="px-2.5 py-0.5 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs font-bold">Grade ' + escHtml(m.grade || 'B+') + '</span>' +
              '</div>' +
              '<p class="text-xs sm:text-sm text-slate-400 font-mono mt-0.5">' + escHtml(p.handle) + ' &bull; ' + escHtml(p.category || 'Creator') + '</p>' +
              (p.biography ? '<p class="text-xs text-slate-300 mt-1.5 max-w-2xl">' + escHtml(p.biography) + '</p>' : '') +
            '</div>' +
          '</div>' +
          '<div class="flex flex-wrap items-center gap-2">' +
            '<button type="button" id="ig-export-csv-btn" class="dg-nav-pill inline-flex items-center px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs sm:text-sm font-bold whitespace-nowrap cursor-pointer">&#11015; Export CSV</button>' +
            '<a href="' + escHtml(p.profileUrl || '#') + '" target="_blank" rel="noopener" class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs sm:text-sm font-bold whitespace-nowrap">View on Instagram &rarr;</a>' +
          '</div>' +
        '</div>' +

        '<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">' +
          '<div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">' +
            '<p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Followers</p>' +
            '<p class="text-2xl font-extrabold text-white mt-1">' + fmtCompact(p.followers) + '</p>' +
            '<p class="text-xs text-slate-400 mt-0.5">' + fmtNum(p.mediaCount) + ' posts</p>' +
          '</div>' +
          '<div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">' +
            '<p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Engagement Rate</p>' +
            '<p class="text-2xl font-extrabold text-emerald-400 mt-1">' + Number(m.engagementRate || 0).toFixed(2) + '%</p>' +
            '<p class="text-xs text-slate-400 mt-0.5">Avg ' + fmtCompact(m.avgLikes) + ' likes/post</p>' +
          '</div>' +
          '<div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">' +
            '<p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Viral Outliers (2x+)</p>' +
            '<p class="text-2xl font-extrabold text-indigo-400 mt-1">' + fmtNum(m.outlierCount) + '</p>' +
            '<p class="text-xs text-slate-400 mt-0.5">Median ' + fmtCompact(m.medianEngagement) + ' eng/post</p>' +
          '</div>' +
          '<div class="rounded-2xl bg-slate-950/80 border border-slate-800 p-4">' +
            '<p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Est. Reel Deal Rate</p>' +
            '<p class="text-2xl font-extrabold text-white mt-1">$' + fmtNum(m.estReelDealMin) + '&ndash;$' + fmtNum(m.estReelDealMax) + '</p>' +
            '<p class="text-xs text-slate-400 mt-0.5">Sponsored Reel estimate</p>' +
          '</div>' +
        '</div>' +
      '</div>' +

      // Format Split Donut + Best Day to Post Grid (Inline styles so it never breaks on uncompiled Tailwind classes)
      '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:1.5rem;align-items:stretch;">' +
        '<div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 shadow-xl" style="display:flex;flex-direction:column;justify-content:center;gap:18px;">' +
          '<div>' +
            '<h3 class="text-base sm:text-lg font-extrabold text-white">Content Format Mix</h3>' +
            '<p class="text-xs text-slate-400 mt-0.5">Reels vs. Carousels vs. Images across last ' + posts.length + ' posts</p>' +
          '</div>' +
          '<div style="display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;">' +
            '<div style="display:flex;flex-direction:column;gap:12px;flex:1;min-width:170px;">' +
              '<div style="padding-left:10px;border-left:3px solid #ec4899;">' +
                '<div style="font-size:11px;color:#64748b;">Reels (' + reelsCnt + ')</div>' +
                '<div style="font-size:14px;font-weight:800;" class="text-white">' + reelsPct + '% <span style="font-size:12px;font-weight:500;color:#64748b;">&bull; ' + fmtCompact(avgReelsEng) + ' avg eng</span></div>' +
              '</div>' +
              '<div style="padding-left:10px;border-left:3px solid #6366f1;">' +
                '<div style="font-size:11px;color:#64748b;">Carousels (' + carouselCnt + ')</div>' +
                '<div style="font-size:14px;font-weight:800;" class="text-white">' + carouselPct + '% <span style="font-size:12px;font-weight:500;color:#64748b;">&bull; ' + fmtCompact(avgCarouselEng) + ' avg eng</span></div>' +
              '</div>' +
              '<div style="padding-left:10px;border-left:3px solid #10b981;">' +
                '<div style="font-size:11px;color:#64748b;">Images (' + imageCnt + ')</div>' +
                '<div style="font-size:14px;font-weight:800;" class="text-white">' + imagePct + '% <span style="font-size:12px;font-weight:500;color:#64748b;">&bull; ' + fmtCompact(avgImageEng) + ' avg eng</span></div>' +
              '</div>' +
            '</div>' +
            '<div style="position:relative;width:110px;height:110px;flex-shrink:0;display:flex;align-items:center;justify-content:center;">' +
              buildIgFormatDonutSvg(reelsPct, carouselPct, imagePct).replace('width="88" height="88"', 'width="110" height="110"') +
              '<div style="position:absolute;text-align:center;line-height:1.1;">' +
                '<div style="font-size:18px;font-weight:800;" class="text-white">' + posts.length + '</div>' +
                '<div style="font-size:10px;color:#64748b;font-weight:600;">posts</div>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</div>' +

        '<div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 shadow-xl" style="display:flex;flex-direction:column;justify-content:space-between;gap:16px;">' +
          '<div style="display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:8px;">' +
            '<div>' +
              '<h3 class="text-base sm:text-lg font-extrabold text-white">Best Day to Post &amp; Cadence</h3>' +
              '<p class="text-xs text-slate-400 mt-0.5">Avg engagement (likes + comments) &amp; post count by day</p>' +
            '</div>' +
            '<div style="display:flex;align-items:center;gap:8px;font-size:12px;">' +
              '<span class="px-2.5 py-1 rounded-lg bg-pink-500/15 border border-pink-500/30 text-pink-300 font-bold">Best: ' + escHtml(bestDay.name) + ' (' + fmtCompact(bestDay.avg) + ')</span>' +
              '<span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-slate-300 font-mono font-bold">' + escHtml(postsPerWeek) + '</span>' +
            '</div>' +
          '</div>' +
          '<div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:10px;align-items:end;">' + dayBarsHtml + '</div>' +
        '</div>' +
      '</div>' +

      // Recent Posts & Outlier Reels Table
      '<div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
        '<div class="flex flex-wrap items-center justify-between gap-3">' +
          '<h3 class="text-lg sm:text-xl font-extrabold text-white">Recent Posts &amp; Outlier Reels</h3>' +
          '<div class="inline-flex items-center p-1 rounded-xl bg-slate-950/90 border border-slate-800 gap-1">' +
            '<button type="button" data-ig-fmt="all" class="' + fmtBtnCls(activeIgFormat === 'all') + '">All (' + posts.length + ')</button>' +
            '<button type="button" data-ig-fmt="reels" class="' + fmtBtnCls(activeIgFormat === 'reels') + '">Reels (' + reelsCnt + ')</button>' +
            '<button type="button" data-ig-fmt="posts" class="' + fmtBtnCls(activeIgFormat === 'posts') + '">Posts (' + (posts.length - reelsCnt) + ')</button>' +
          '</div>' +
        '</div>' +
        '<div class="overflow-x-auto">' +
          '<table class="w-full text-left border-collapse text-xs sm:text-sm">' +
            '<thead>' +
              '<tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">' +
                '<th class="py-2.5 pr-3">Caption &amp; Format</th>' +
                (hasAnyViews ? '<th class="py-2.5 px-3">Views</th>' : '') +
                '<th class="py-2.5 px-3">Likes</th>' +
                '<th class="py-2.5 px-3">Comments</th>' +
                '<th class="py-2.5 px-3">Outlier Score</th>' +
                '<th class="py-2.5 pl-3 text-right">Action</th>' +
              '</tr>' +
            '</thead>' +
            '<tbody class="divide-y divide-slate-800/70">' + (postRows || '<tr><td colspan="' + (hasAnyViews ? 6 : 5) + '" class="py-6 text-center text-slate-400">No items match this filter.</td></tr>') + '</tbody>' +
          '</table>' +
        '</div>' +
      '</div>' +

      // Top Hashtags + Reel Hook & Hashtag Generator
      '<div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-5">' +
        '<div class="space-y-2.5">' +
          '<h3 class="text-base sm:text-lg font-extrabold text-white">Top Performing Hashtags (from Recent Captions)</h3>' +
          '<div class="flex flex-wrap gap-2">' + hashtagCardsHtml + '</div>' +
        '</div>' +
        '<div class="pt-4 border-t border-slate-800/80 space-y-4">' +
          '<div class="flex flex-wrap items-center justify-between gap-2">' +
            '<h3 class="text-lg sm:text-xl font-extrabold text-white">Reel Hook &amp; Hashtag Generator</h3>' +
            '<span class="px-2.5 py-1 rounded-lg bg-slate-950 border border-slate-800 text-[11px] font-mono text-slate-300">Hook &le;125 chars &bull; &le;30 Hashtags</span>' +
          '</div>' +
          '<div class="space-y-2">' +
            hooks.map(function (h, i) {
              return (
                '<div class="flex items-center justify-between gap-3 p-3 rounded-xl bg-slate-950/80 border border-slate-800">' +
                  '<div class="min-w-0 flex-1 flex flex-wrap items-center gap-2">' +
                    '<span class="text-xs sm:text-sm font-semibold text-white">' + (i + 1) + '. ' + escHtml(h) + '</span>' +
                    '<span class="px-2 py-0.5 rounded bg-emerald-500/15 border border-emerald-500/30 text-emerald-400 text-[10px] font-mono font-bold">' + h.length + '/125</span>' +
                  '</div>' +
                  '<button type="button" data-ig-copy="' + escHtml(h) + '" class="dg-nav-pill shrink-0 px-2.5 py-1 rounded-lg bg-slate-800 border border-slate-700 text-[11px] font-bold text-slate-200 cursor-pointer">Copy</button>' +
                '</div>'
              );
            }).join('') +
          '</div>' +
          '<div class="p-3.5 rounded-xl bg-slate-950/80 border border-slate-800 flex flex-wrap items-center justify-between gap-3">' +
            '<p class="text-xs text-slate-300 break-words flex-1">' + escHtml(defaultHashtags) + '</p>' +
            '<button type="button" data-ig-copy="' + escHtml(defaultHashtags) + '" class="dg-nav-pill shrink-0 px-3 py-1.5 rounded-lg bg-slate-800 border border-slate-700 text-xs font-bold text-slate-200 cursor-pointer">Copy Hashtags</button>' +
          '</div>' +
        '</div>' +
      '</div>';

    container.classList.remove('hidden');

    var csvBtn = document.getElementById('ig-export-csv-btn');
    if (csvBtn) csvBtn.onclick = function () { exportIgCsv(lastIgData); };

    container.querySelectorAll('[data-ig-fmt]').forEach(function (btn) {
      btn.onclick = function () {
        activeIgFormat = btn.getAttribute('data-ig-fmt') || 'all';
        renderIgDashboard(lastIgData);
      };
    });
    container.querySelectorAll('[data-ig-copy]').forEach(function (btn) {
      btn.onclick = function () {
        if (navigator.clipboard) navigator.clipboard.writeText(btn.getAttribute('data-ig-copy') || '').catch(function () {});
        var orig = btn.textContent;
        btn.textContent = 'Copied!';
        setTimeout(function () { btn.textContent = orig; }, 1200);
      };
    });
  }

  function runIgAudit(rawHandle) {
    var clean = String(rawHandle || '').trim().replace(/^@+/, '');
    if (!clean) return;
    var banner = document.getElementById('ig-status-banner');
    if (banner) banner.textContent = 'Auditing @' + clean + '...';

    fetch('/api.php?action=ig_audit&u=' + encodeURIComponent('@' + clean))
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.ok) {
          if (banner) banner.textContent = (res && res.error) ? res.error : 'Unable to audit Instagram profile.';
          return;
        }
        if (banner) banner.textContent = res.preview_mode ? 'Loaded preview model for @' + clean : 'Live Meta Graph API audit complete.';
        if (window.history && window.history.replaceState) {
          window.history.replaceState({ ig: clean }, '', '/instagram/@' + encodeURIComponent(clean));
        }
        renderIgDashboard(res);
      })
      .catch(function () {
        if (banner) banner.textContent = 'Network error while querying Instagram audit API.';
      });
  }

  var form = document.getElementById('ig-search-form');
  var input = document.getElementById('ig-query-input');
  if (form && input) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      activeIgFormat = 'all';
      runIgAudit(input.value);
    });
  }

  document.querySelectorAll('[data-ig-quick]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var q = btn.getAttribute('data-ig-quick') || '';
      if (input) input.value = q;
      activeIgFormat = 'all';
      runIgAudit(q);
    });
  });

  if (input && input.value.trim() !== '') {
    runIgAudit(input.value.trim());
  }
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
