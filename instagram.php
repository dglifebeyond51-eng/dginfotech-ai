<?php
// instagram.php — Instagram Creator & Business Intelligence Suite (Official Meta Graph API + Interactive Preview Mode)
$pageTitle = 'Instagram Profile Audit, Engagement Rate & Outlier Reels Analyzer | dginfotech.ai';
$pageDescription = 'Audit public Instagram Creator and Business accounts for engagement rate, median likes, 2x+ viral outlier Reels, sponsorship deal estimates, and AI captions.';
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
          Enter any public Instagram <strong class="text-white">Creator or Business @username</strong> to analyze engagement rate, median likes, <strong class="text-white">2x+ outlier Reels</strong>, estimated brand sponsorship rates, and caption hooks.
        </p>

        <form id="ig-search-form" class="pt-1 flex flex-col sm:flex-row gap-3">
          <input
            type="text"
            id="ig-query-input"
            value="<?= htmlspecialchars($initialHandle, ENT_QUOTES, 'UTF-8') ?>"
            placeholder="e.g. @archanadeshmukh22, @natgeo, @mrbeast"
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
            <button type="button" data-ig-quick="@archanadeshmukh22" class="dg-nav-pill px-3 py-1 rounded-full bg-slate-800/80 hover:bg-slate-700 border border-slate-700/80 text-slate-200 font-medium transition cursor-pointer whitespace-nowrap">@archanadeshmukh22</button>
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

  function renderIgDashboard(data) {
    lastIgData = data;
    var container = document.getElementById('ig-results-container');
    if (!container || !data || !data.ok || !data.profile) return;

    var p = data.profile;
    var m = data.metrics || {};
    var posts = Array.isArray(data.media) ? data.media : [];
    var isPreview = Boolean(data.preview_mode);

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

      return (
        '<tr class="hover:bg-slate-800/35 transition">' +
          '<td class="py-3 pr-3">' +
            '<div class="min-w-[200px] max-w-[360px]">' +
              '<a href="' + escHtml(item.permalink || '#') + '" target="_blank" rel="noopener" class="font-bold text-xs sm:text-sm text-white hover:text-indigo-400 transition line-clamp-1 block">' +
                escHtml(item.caption || 'Instagram Post') +
              '</a>' +
              '<div class="flex items-center gap-2 mt-1">' + fmtTag + '<span class="text-[11px] text-slate-400">' + escHtml(item.date || '') + '</span></div>' +
            '</div>' +
          '</td>' +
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
    var defaultHashtags = '#' + String(p.username || 'creator').replace(/[^a-zA-Z0-9_]/g, '') + ' #instagramreels #contentcreator #creatorgrowth #reelsindia #digitalmarketing #viralreels #socialmediatips';

    container.innerHTML =
      modeBanner +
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
          '<a href="' + escHtml(p.profileUrl || '#') + '" target="_blank" rel="noopener" class="inline-flex items-center px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs sm:text-sm font-bold whitespace-nowrap">View on Instagram &rarr;</a>' +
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

      '<div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
        '<div class="flex flex-wrap items-center justify-between gap-3">' +
          '<h3 class="text-lg sm:text-xl font-extrabold text-white">Recent Posts &amp; Outlier Reels</h3>' +
          '<div class="inline-flex items-center p-1 rounded-xl bg-slate-950/90 border border-slate-800 gap-1">' +
            '<button type="button" data-ig-fmt="all" class="' + fmtBtnCls(activeIgFormat === 'all') + '">All (' + posts.length + ')</button>' +
            '<button type="button" data-ig-fmt="reels" class="' + fmtBtnCls(activeIgFormat === 'reels') + '">Reels</button>' +
            '<button type="button" data-ig-fmt="posts" class="' + fmtBtnCls(activeIgFormat === 'posts') + '">Posts</button>' +
          '</div>' +
        '</div>' +
        '<div class="overflow-x-auto">' +
          '<table class="w-full text-left border-collapse text-xs sm:text-sm">' +
            '<thead>' +
              '<tr class="border-b border-slate-800 text-[11px] uppercase tracking-wider text-slate-400">' +
                '<th class="py-2.5 pr-3">Caption &amp; Format</th>' +
                '<th class="py-2.5 px-3">Likes</th>' +
                '<th class="py-2.5 px-3">Comments</th>' +
                '<th class="py-2.5 px-3">Outlier Score</th>' +
                '<th class="py-2.5 pl-3 text-right">Action</th>' +
              '</tr>' +
            '</thead>' +
            '<tbody class="divide-y divide-slate-800/70">' + (postRows || '<tr><td colspan="5" class="py-6 text-center text-slate-400">No items match this filter.</td></tr>') + '</tbody>' +
          '</table>' +
        '</div>' +
      '</div>' +

      '<div class="rounded-3xl bg-slate-900/70 border border-slate-800 p-6 sm:p-8 shadow-xl space-y-4">' +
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
      '</div>';

    container.classList.remove('hidden');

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
