<?php
// outliers-seo.php — Viral Outlier Video Finder, Metadata SEO Scorer & FAQs
require_once __DIR__ . '/header.php';
?>

<section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 pt-10 pb-14">
  <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-10 shadow-xl">
    <span class="inline-block px-3 py-1 rounded-full bg-purple-500/10 border border-purple-500/25 text-purple-300 text-xs font-semibold mb-3">
      Breakout Video &amp; Metadata Engine
    </span>
    <h1 class="text-2xl sm:text-4xl font-extrabold text-white">YouTube Outlier Video Finder &amp; SEO Analyzer</h1>
    <p class="mt-2 text-sm text-slate-400">
      Scan any channel's recent 30 uploads to uncover 2x&ndash;10x viral outliers and inspect title, tag, and description SEO scores.
    </p>

    <form id="outlier-form" class="mt-6 flex flex-col sm:flex-row gap-3">
      <input type="text" id="outlier-query" placeholder="Enter @dgbhaktideep, @dhruvrathee, @MrBeast, or channel URL" class="flex-1 rounded-2xl bg-slate-950 border border-slate-700/80 px-5 py-3.5 text-sm text-white placeholder-slate-500 outline-none focus:border-indigo-500" required>
      <button type="submit" id="outlier-btn" class="px-6 py-3.5 rounded-2xl bg-indigo-600 hover:bg-indigo-500 text-white font-bold text-sm transition">
        Scan Outliers
      </button>
    </form>

    <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-slate-400">
      <span>Try:</span>
      <button type="button" data-outlier-preset="@dgbhaktideep" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">@dgbhaktideep</button>
      <button type="button" data-outlier-preset="@dhruvrathee" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">@dhruvrathee</button>
      <button type="button" data-outlier-preset="@Fireship" class="px-2.5 py-1 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200">@Fireship</button>
    </div>

    <div id="outlier-status" class="mt-4 text-xs text-slate-400"></div>
    <div id="outlier-results" class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"></div>
  </div>

  <!-- Server-Rendered SEO Guide Section -->
  <section class="mt-12 rounded-2xl bg-slate-900/60 border border-slate-800 p-6 sm:p-8 text-slate-300 space-y-4">
    <h2 class="text-xl sm:text-2xl font-bold text-white">What Is a YouTube Outlier Video?</h2>
    <p class="text-sm leading-relaxed text-slate-400">
      An outlier video outperforms a channel's median upload views by <strong class="text-slate-200">2x to 10x+</strong>. Rather than copying saturated mega-channel trends, analyzing recent outliers on active channels reveals proven topic-title-thumbnail combinations that the recommendation algorithm is actively serving to new audiences.
    </p>
    <ul class="list-disc pl-5 text-sm text-slate-400 space-y-2">
      <li><strong class="text-slate-200">1.0x &ndash; 1.9x Baseline:</strong> Standard subscriber performance matching channel expectations.</li>
      <li><strong class="text-slate-200">2.0x &ndash; 4.9x Breakout:</strong> Strong browse and suggested distribution beyond core subscribers.</li>
      <li><strong class="text-slate-200">5.0x+ Viral Outlier:</strong> High-leverage topic format worth adapting into a multi-part series.</li>
    </ul>
  </section>

  <?php
  $faqItems = [
      [
          'q' => 'What counts as a viral outlier video on YouTube?',
          'a' => 'Any video generating 2x or more than a channel’s median upload views is an outlier. Videos reaching 5x to 10x+ signal strong browse and suggested-feed momentum that creators can adapt into follow-up topics.',
      ],
      [
          'q' => 'How is the 0–100 Video SEO Score calculated?',
          'a' => 'Each upload is scored across three metadata signals: optimal title length (35–70 characters for high click-through rate without truncation), keyword tag coverage (8+ relevant tags), and description depth (250+ characters of searchable context).',
      ],
  ];
  require_once __DIR__ . '/faq-section.php';
  ?>
</section>

<script>
(function() {
  const form = document.getElementById('outlier-form');
  const input = document.getElementById('outlier-query');
  const statusEl = document.getElementById('outlier-status');
  const gridEl = document.getElementById('outlier-results');

  async function runScan(q) {
    if (!q) return;
    input.value = q;
    statusEl.textContent = 'Scanning recent uploads for ' + q + '...';
    gridEl.innerHTML = '';
    try {
      const res = await fetch('/api.php?q=' + encodeURIComponent(q));
      const raw = await res.text();
      const data = JSON.parse(raw);
      if (!res.ok || data.error) throw new Error(data.error || 'Audit failed');

      const sorted = [...(data.recentVideos || [])].sort((a, b) => b.outlierScore - a.outlierScore);
      statusEl.textContent = 'Sorted ' + sorted.length + ' uploads by outlier multiplier for ' + data.channel.title + '.';

      gridEl.innerHTML = sorted.map(v => `
        <a href="${v.url}" target="_blank" rel="noopener" class="block rounded-2xl bg-slate-950 border border-slate-800 hover:border-indigo-500/50 p-4 transition">
          <img src="${v.thumbnail}" alt="" class="w-full h-36 object-cover rounded-xl mb-3">
          <div class="flex items-center justify-between text-xs font-bold mb-1.5">
            <span class="px-2 py-0.5 rounded bg-indigo-500/20 text-indigo-300">${v.outlierScore}x Outlier</span>
            <span class="text-emerald-400">SEO ${v.seoScore}/100</span>
          </div>
          <h3 class="text-sm font-semibold text-white line-clamp-2">${v.title}</h3>
          <p class="text-xs text-slate-400 mt-2">${Number(v.views).toLocaleString()} views &bull; ${v.engagementRate}% eng.</p>
        </a>
      `).join('');
    } catch (err) {
      statusEl.textContent = err.message;
    }
  }

  form.addEventListener('submit', e => {
    e.preventDefault();
    runScan(input.value.trim());
  });
  document.querySelectorAll('[data-outlier-preset]').forEach(btn => {
    btn.addEventListener('click', () => runScan(btn.getAttribute('data-outlier-preset')));
  });
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
