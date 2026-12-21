<?php
// pricing.php — Global AI Search Visibility (GEO) Plans & Metered Credit Tiers (USA, UK, UAE, KSA)
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
$supportEmail = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'support@dginfotech.ai';

$pdo = null;
if (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
    if (function_exists('getDB')) {
        try { $pdo = getDB(); } catch (Throwable $e) { $pdo = null; }
    }
}

$currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$entitlements = [
    'plan_name'         => 'Free',
    'credits_remaining' => 3,
    'credits_limit'     => 3,
];
if (file_exists(__DIR__ . '/plan-guard.php')) {
    require_once __DIR__ . '/plan-guard.php';
    if (function_exists('dgGetEntitlements')) {
        $entitlements = dgGetEntitlements($pdo, $currentUserId);
    }
}

$pageTitle = 'Pricing & AI Credit Plans — dginfotech.ai';
$pageDescription = 'Simple hybrid subscription + AI credit pricing for digital agencies and brands across the USA, UK, UAE, and Saudi Arabia.';
require_once __DIR__ . '/header.php';
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
  <div class="text-center space-y-3 max-w-3xl mx-auto">
    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-500/15 border border-indigo-500/30 text-indigo-300 text-xs font-semibold">
      Hybrid Subscription + Metered AI Credits
    </span>
    <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight">
      Simple, Transparent <span class="dg-grad-text">Pricing &amp; Plans</span>
    </h1>
    <p class="text-sm sm:text-base text-slate-400">
      Every credit runs 1 full AI GEO Audit, JSON-LD Schema, 3 Page Rewrites, and a Client Pitch Email.
      Current plan: <span class="font-bold text-indigo-400"><?= htmlspecialchars($entitlements['plan_name']) ?></span>
      (<?= number_format((int)$entitlements['credits_remaining']) ?> / <?= number_format((int)$entitlements['credits_limit']) ?> credits left).
    </p>

    <!-- Billing Cycle & Currency Controls -->
    <div class="pt-3 flex flex-wrap items-center justify-center gap-4">
      <div class="inline-flex items-center p-1 rounded-xl bg-slate-900 border border-slate-800">
        <button type="button" id="dg-cycle-annual" class="px-4 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-indigo-600 text-white cursor-pointer">
          Annual <span class="ml-1 text-[11px] text-emerald-300">(Save ~20%)</span>
        </button>
        <button type="button" id="dg-cycle-monthly" class="px-4 py-1.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-400 hover:text-white cursor-pointer">
          Monthly
        </button>
      </div>

      <div class="inline-flex items-center p-1 rounded-xl bg-slate-900 border border-slate-800">
        <button type="button" data-curr="USD" class="dg-curr-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white cursor-pointer">USD ($)</button>
        <button type="button" data-curr="GBP" class="dg-curr-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white cursor-pointer">GBP (£)</button>
        <button type="button" data-curr="AED" class="dg-curr-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white cursor-pointer">AED</button>
      </div>
    </div>
  </div>

  <!-- 3-Column Agency Plan Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
    <!-- STARTER -->
    <div class="dg-crisp-card rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 flex flex-col justify-between space-y-6 shadow-xl">
      <div class="space-y-4">
        <div class="flex items-baseline justify-between gap-2">
          <h2 class="text-2xl font-extrabold text-white">Starter</h2>
          <div class="text-right">
            <span id="price-starter" class="text-3xl font-black text-white">$24</span>
            <span class="text-xs text-slate-400">/mo</span>
          </div>
        </div>
        <p class="text-xs sm:text-sm text-slate-400">For solo consultants and growing brands testing AI Search Visibility.</p>

        <button type="button" data-checkout="starter" class="w-full py-3 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-bold transition cursor-pointer">
          Get Starter
        </button>
        <p id="note-starter" class="text-[11px] text-center text-slate-500">Billed $288/year. 30 credits reset monthly.</p>

        <ul class="space-y-2.5 pt-3 text-xs sm:text-sm text-slate-300 border-t border-slate-800/80">
          <li>&#10003; <strong>30 AI GEO Audits</strong> / month</li>
          <li>&#10003; Copy-paste JSON-LD schema generator</li>
          <li>&#10003; 3 entity-rich page rewrites per audit</li>
          <li>&#10003; 1 workspace seat</li>
        </ul>
      </div>
    </div>

    <!-- PRO -->
    <div class="dg-crisp-card rounded-3xl bg-slate-900/90 border-2 border-indigo-500/70 p-6 sm:p-8 flex flex-col justify-between space-y-6 shadow-2xl">
      <div class="space-y-4">
        <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">Most Popular</span>
        <div class="flex items-baseline justify-between gap-2">
          <h2 class="text-2xl font-extrabold text-white">Pro</h2>
          <div class="text-right">
            <span id="price-pro" class="text-3xl font-black text-white">$64</span>
            <span class="text-xs text-slate-400">/mo</span>
          </div>
        </div>
        <p class="text-xs sm:text-sm text-slate-400">For SEO freelancers and boutique agencies delivering weekly client fixes.</p>

        <button type="button" data-checkout="pro" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold transition shadow cursor-pointer">
          Get Pro
        </button>
        <p id="note-pro" class="text-[11px] text-center text-slate-400">Billed $768/year. 120 credits reset monthly.</p>

        <ul class="space-y-2.5 pt-3 text-xs sm:text-sm text-slate-300 border-t border-slate-800/80">
          <li>&#10003; <strong>120 AI GEO Audits</strong> / month</li>
          <li>&#10003; Everything in Starter included</li>
          <li>&#10003; Auto-drafted Client Pitch Email per audit</li>
          <li>&#10003; 3 team seats &amp; saved audit history</li>
        </ul>
      </div>
    </div>

    <!-- AGENCY -->
    <div class="dg-crisp-card rounded-3xl bg-slate-900/90 border-2 border-amber-400/70 p-6 sm:p-8 flex flex-col justify-between space-y-6 shadow-2xl">
      <div class="space-y-4">
        <span class="inline-block px-3 py-0.5 rounded-full text-[11px] font-bold bg-amber-400 text-slate-950">Best Value for Agencies</span>
        <div class="flex items-baseline justify-between gap-2">
          <h2 class="text-2xl font-extrabold text-white">Agency</h2>
          <div class="text-right">
            <span id="price-agency" class="text-3xl font-black text-white">$119</span>
            <span class="text-xs text-slate-400">/mo</span>
          </div>
        </div>
        <p class="text-xs sm:text-sm text-slate-400">For agencies in USA, UK, UAE &amp; KSA running high-volume client audits.</p>

        <button type="button" data-checkout="agency" class="w-full py-3 px-4 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-sm font-extrabold transition shadow cursor-pointer">
          Get Agency
        </button>
        <p id="note-agency" class="text-[11px] text-center text-slate-400">Billed $1,428/year. 350 credits reset monthly.</p>

        <ul class="space-y-2.5 pt-3 text-xs sm:text-sm text-slate-300 border-t border-slate-800/80">
          <li>&#10003; <strong>350 AI GEO Audits</strong> / month</li>
          <li>&#10003; Everything in Pro included</li>
          <li>&#10003; 10 team seats &amp; priority processing</li>
          <li>&#10003; Optional credit top-up packs anytime</li>
        </ul>
      </div>
    </div>
  </div>

  <div class="text-center space-y-1.5 text-xs text-slate-500">
    <p>Start testing immediately with our live <a href="/geo-audit" class="text-indigo-400 hover:underline font-semibold">AI GEO Audit tool &rarr;</a></p>
    <p>Billing questions or custom enterprise plans? Email <a href="mailto:<?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?>" class="text-indigo-400 hover:underline font-semibold"><?= htmlspecialchars($supportEmail, ENT_QUOTES, 'UTF-8') ?></a></p>
  </div>
</section>

<script>
(function () {
  var state = { cycle: 'annual', currency: 'USD' };
  var rates = {
    USD: { sym: '$',    starter: [29, 24],  pro: [79, 64],   agency: [149, 119] },
    GBP: { sym: '£',    starter: [23, 19],  pro: [62, 50],   agency: [118, 94] },
    AED: { sym: 'AED ', starter: [106, 88], pro: [290, 235], agency: [547, 437] }
  };
  var credits = { starter: 30, pro: 120, agency: 350 };

  var checkoutLinks = {
    starter: 'https://test.checkout.dodopayments.com/buy/pdt_0NuPm2LkwUpDhCBXyT2Mg?quantity=1&redirect_url=https://dginfotech.ai%2Fgeo-audit%3Fpayment%3Dsuccess',
    pro:     'https://test.checkout.dodopayments.com/buy/pdt_0NuPmSsLKklz1Kni1oRR5?quantity=1&redirect_url=https://dginfotech.ai%2Fgeo-audit%3Fpayment%3Dsuccess',
    agency:  'https://test.checkout.dodopayments.com/buy/pdt_0NuPmfeBbhuGVMtIf1Eyw?quantity=1&redirect_url=https://dginfotech.ai%2Fgeo-audit%3Fpayment%3Dsuccess'
  };

  function render() {
    var r = rates[state.currency];
    var idx = state.cycle === 'annual' ? 1 : 0;
    ['starter', 'pro', 'agency'].forEach(function (plan) {
      var mo = r[plan][idx];
      var priceEl = document.getElementById('price-' + plan);
      var noteEl = document.getElementById('note-' + plan);
      if (priceEl) priceEl.textContent = r.sym + mo;
      if (noteEl) {
        noteEl.textContent = state.cycle === 'annual'
          ? ('Billed ' + r.sym + (mo * 12).toLocaleString('en-US') + '/year. ' + credits[plan] + ' credits reset monthly.')
          : ('Billed ' + r.sym + mo + '/month. Cancel anytime.');
      }
    });

    var bAnn = document.getElementById('dg-cycle-annual');
    var bMon = document.getElementById('dg-cycle-monthly');
    if (bAnn && bMon) {
      bAnn.className = state.cycle === 'annual'
        ? 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-indigo-600 text-white cursor-pointer'
        : 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-400 hover:text-white cursor-pointer';
      bMon.className = state.cycle === 'monthly'
        ? 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-indigo-600 text-white cursor-pointer'
        : 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-400 hover:text-white cursor-pointer';
    }

    document.querySelectorAll('.dg-curr-btn').forEach(function (btn) {
      var active = btn.getAttribute('data-curr') === state.currency;
      btn.className = active
        ? 'dg-curr-btn px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white cursor-pointer'
        : 'dg-curr-btn px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white cursor-pointer';
    });
  }

  document.getElementById('dg-cycle-annual').addEventListener('click', function () { state.cycle = 'annual'; render(); });
  document.getElementById('dg-cycle-monthly').addEventListener('click', function () { state.cycle = 'monthly'; render(); });
  document.querySelectorAll('.dg-curr-btn').forEach(function (b) {
    b.addEventListener('click', function () { state.currency = b.getAttribute('data-curr'); render(); });
  });
  document.querySelectorAll('[data-checkout]').forEach(function (b) {
    b.addEventListener('click', function () {
      var planKey = b.getAttribute('data-checkout');
      var url = checkoutLinks[planKey];
      if (url) {
        window.location.href = url;
      }
    });
  });

  render();
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
