<?php
// pricing.php — Subscription Plans & Monthly AI Credit Tiers for dginfotech.ai
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

require_once __DIR__ . '/plan-guard.php';

$pdo = null;
if (file_exists(__DIR__ . '/db.php')) {
    require_once __DIR__ . '/db.php';
    if (function_exists('getDB')) {
        try { $pdo = getDB(); } catch (Throwable $e) { $pdo = null; }
    }
}

$currentUserId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$entitlements  = dgGetEntitlements($pdo, $currentUserId);
$catalog       = dgPlanCatalog();

$pageTitle = 'Pricing & Plans — dginfotech.ai';
if (file_exists(__DIR__ . '/header.php')) {
    require_once __DIR__ . '/header.php';
}
?>

<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
  <div class="text-center space-y-3 max-w-3xl mx-auto">
    <h1 class="text-3xl sm:text-4xl font-black text-white tracking-tight">
      dginfotech.ai Pricing and Plans
    </h1>
    <p class="text-sm sm:text-base text-slate-400">
      Choose the plan and monthly AI credit tier that fits your channel workflow. Current plan:
      <span class="font-bold text-indigo-400"><?= htmlspecialchars($entitlements['plan_name']) ?></span>
      (<?= number_format($entitlements['credits_remaining']) ?> / <?= number_format($entitlements['credits_limit']) ?> credits left).
    </p>

    <!-- Billing Cycle & Currency Controls -->
    <div class="pt-3 flex flex-wrap items-center justify-center gap-4">
      <div class="inline-flex items-center p-1 rounded-xl bg-slate-900 border border-slate-800">
        <button type="button" id="dg-cycle-yearly" class="px-4 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-indigo-600 text-white cursor-pointer">
          Billed Yearly <span class="ml-1 text-[11px] text-emerald-300">(Save ~33%)</span>
        </button>
        <button type="button" id="dg-cycle-monthly" class="px-4 py-1.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-400 hover:text-white cursor-pointer">
          Monthly
        </button>
      </div>

      <div class="inline-flex items-center p-1 rounded-xl bg-slate-900 border border-slate-800">
        <button type="button" id="dg-curr-inr" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white cursor-pointer">INR (₹)</button>
        <button type="button" id="dg-curr-usd" class="px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white cursor-pointer">USD ($)</button>
      </div>
    </div>
  </div>

  <!-- 3-Column Plan Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
    <!-- FREE PLAN -->
    <div class="rounded-3xl bg-slate-900/80 border border-slate-800 p-6 sm:p-8 flex flex-col justify-between space-y-6 shadow-xl">
      <div class="space-y-4">
        <div class="flex items-baseline justify-between gap-2">
          <h2 class="text-2xl font-extrabold text-white">Free</h2>
          <span class="text-2xl font-black text-white" data-free-price>₹0</span>
        </div>
        <p class="text-xs sm:text-sm text-slate-400">Test drive core YouTube channel intelligence tools.</p>

        <a href="<?= $currentUserId ? '/' : '/login' ?>" class="w-full inline-flex items-center justify-center py-3 px-4 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-sm font-bold transition">
          <?= $currentUserId ? 'Continue on Free Plan' : 'Sign Up for Free' ?>
        </a>
        <p class="text-[11px] text-center text-slate-500">Core tools included. Upgrade anytime.</p>

        <ul class="space-y-2.5 pt-2 text-xs sm:text-sm text-slate-300 border-t border-slate-800/80">
          <li>&#10003; 150 AI Credits every month</li>
          <li>&#10003; Live channel audit &amp; basic outlier score</li>
          <li>&#10003; Up to 5 channel audits per day</li>
          <li>&#10003; 1 tracked channel slot</li>
        </ul>
      </div>
    </div>

    <!-- BOOST PLAN -->
    <div class="rounded-3xl bg-slate-900/90 border-2 border-indigo-500/70 p-6 sm:p-8 flex flex-col justify-between space-y-6 shadow-2xl relative">
      <div class="space-y-4">
        <div class="flex items-center justify-between gap-2">
          <span class="px-3 py-0.5 rounded-full text-[11px] font-bold bg-indigo-600 text-white">Most Popular</span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <h2 class="text-2xl font-extrabold text-white">Boost</h2>
          <div class="text-right">
            <span id="boost-price-display" class="text-2xl font-black text-white">₹399</span>
            <span class="text-xs text-slate-400">/mo</span>
          </div>
        </div>
        <p class="text-xs sm:text-sm text-slate-400">Create smarter, grow faster with full historical ledgers.</p>

        <!-- Selectable Boost Credit Tiers -->
        <div class="grid grid-cols-3 gap-2 pt-1">
          <?php foreach ($catalog['boost']['credit_tiers'] as $idx => $cTier): ?>
            <button type="button"
                    data-plan="boost"
                    data-credits="<?= (int)$cTier ?>"
                    class="dg-tier-btn py-2 px-2 rounded-xl text-xs font-bold border cursor-pointer transition <?= $idx === 0 ? 'bg-indigo-600/20 border-indigo-500 text-white' : 'bg-slate-950/70 border-slate-800 text-slate-300 hover:border-slate-600' ?>">
              <?= number_format((int)$cTier) ?> Credits
            </button>
          <?php endforeach; ?>
        </div>

        <button type="button" id="dg-subscribe-boost" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-bold transition shadow cursor-pointer">
          Subscribe to Boost
        </button>
        <p id="boost-billing-note" class="text-[11px] text-center text-slate-400">Billed ₹4,788 per year. Auto-resets credits monthly.</p>

        <ul class="space-y-2.5 pt-2 text-xs sm:text-sm text-slate-300 border-t border-slate-800/80">
          <li>&#10003; <span id="boost-feature-credits">2,000</span> AI Credits monthly</li>
          <li>&#10003; Full 30-day daily &amp; 12-month history ledger</li>
          <li>&#10003; Long-form vs. Shorts format &amp; RPM breakdown</li>
          <li>&#10003; Up to 100 audits/day &amp; 5 tracked channels</li>
        </ul>
      </div>
    </div>

    <!-- MAX PLAN -->
    <div class="rounded-3xl bg-slate-900/90 border-2 border-amber-400/70 p-6 sm:p-8 flex flex-col justify-between space-y-6 shadow-2xl">
      <div class="space-y-4">
        <div class="flex items-center justify-between gap-2">
          <span class="px-3 py-0.5 rounded-full text-[11px] font-bold bg-amber-400 text-slate-950">&#9889; Most Powerful</span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <h2 class="text-2xl font-extrabold text-white">MAX</h2>
          <div class="text-right">
            <span id="max-price-display" class="text-2xl font-black text-white">₹1,799</span>
            <span class="text-xs text-slate-400">/mo</span>
          </div>
        </div>
        <p class="text-xs sm:text-sm text-slate-400">More credits, higher daily limits &amp; full data exports.</p>

        <!-- Selectable MAX Credit Tiers -->
        <div class="grid grid-cols-3 gap-2 pt-1">
          <?php foreach ($catalog['max']['credit_tiers'] as $idx => $cTier): ?>
            <button type="button"
                    data-plan="max"
                    data-credits="<?= (int)$cTier ?>"
                    class="dg-tier-btn py-2 px-2 rounded-xl text-xs font-bold border cursor-pointer transition <?= $idx === 0 ? 'bg-amber-400/20 border-amber-400 text-white' : 'bg-slate-950/70 border-slate-800 text-slate-300 hover:border-slate-600' ?>">
              <?= number_format((int)$cTier) ?> Credits
            </button>
          <?php endforeach; ?>
        </div>

        <button type="button" id="dg-subscribe-max" class="w-full py-3 px-4 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 text-sm font-extrabold transition shadow cursor-pointer">
          Subscribe to MAX
        </button>
        <p id="max-billing-note" class="text-[11px] text-center text-slate-400">Billed ₹21,588 per year. Auto-resets credits monthly.</p>

        <ul class="space-y-2.5 pt-2 text-xs sm:text-sm text-slate-300 border-t border-slate-800/80">
          <li>&#10003; <span id="max-feature-credits">6,000</span> AI Credits monthly</li>
          <li>&#10003; Everything in Boost included</li>
          <li>&#10003; Bulk CSV export &amp; up to 25 tracked channels</li>
          <li>&#10003; Up to 500 audits/day priority processing</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var state = {
    cycle: 'yearly',
    currency: 'INR',
    selected: {
      boost: 2000,
      max: 6000
    }
  };

  var baseRates = {
    boost: { inr_yearly: 399, inr_monthly: 599, usd_yearly: 9, usd_monthly: 15, tiers: [2000, 2500, 3000] },
    max:   { inr_yearly: 1799, inr_monthly: 2499, usd_yearly: 39, usd_monthly: 59, tiers: [6000, 8000, 10000] }
  };

  function sym() { return state.currency === 'USD' ? '$' : '₹'; }

  function calcPlan(planKey) {
    var r = baseRates[planKey];
    var tierVal = state.selected[planKey];
    var idx = Math.max(0, r.tiers.indexOf(tierVal));
    var mult = 1 + (idx * 0.18);
    var baseMo = (state.cycle === 'yearly')
      ? (state.currency === 'USD' ? r.usd_yearly : r.inr_yearly)
      : (state.currency === 'USD' ? r.usd_monthly : r.inr_monthly);
    var moPrice = Math.round(baseMo * mult);
    var total = (state.cycle === 'yearly') ? (moPrice * 12) : moPrice;
    return { moPrice: moPrice, total: total, credits: tierVal };
  }

  function refreshPricingUi() {
    document.querySelectorAll('[data-free-price]').forEach(function (el) {
      el.textContent = sym() + '0';
    });

    ['boost', 'max'].forEach(function (planKey) {
      var info = calcPlan(planKey);
      var priceEl = document.getElementById(planKey + '-price-display');
      var noteEl  = document.getElementById(planKey + '-billing-note');
      var featEl  = document.getElementById(planKey + '-feature-credits');

      if (priceEl) priceEl.textContent = sym() + info.moPrice.toLocaleString('en-US');
      if (featEl)  featEl.textContent  = info.credits.toLocaleString('en-US');
      if (noteEl) {
        noteEl.textContent = (state.cycle === 'yearly')
          ? ('Billed ' + sym() + info.total.toLocaleString('en-US') + ' per year. Auto-resets credits monthly.')
          : ('Billed ' + sym() + info.total.toLocaleString('en-US') + ' per month. Cancel anytime.');
      }
    });

    var btnYearly  = document.getElementById('dg-cycle-yearly');
    var btnMonthly = document.getElementById('dg-cycle-monthly');
    if (btnYearly && btnMonthly) {
      btnYearly.className  = state.cycle === 'yearly'
        ? 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-indigo-600 text-white cursor-pointer'
        : 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-400 hover:text-white cursor-pointer';
      btnMonthly.className = state.cycle === 'monthly'
        ? 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-bold bg-indigo-600 text-white cursor-pointer'
        : 'px-4 py-1.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-400 hover:text-white cursor-pointer';
    }

    var btnInr = document.getElementById('dg-curr-inr');
    var btnUsd = document.getElementById('dg-curr-usd');
    if (btnInr && btnUsd) {
      btnInr.className = state.currency === 'INR'
        ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white cursor-pointer'
        : 'px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white cursor-pointer';
      btnUsd.className = state.currency === 'USD'
        ? 'px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white cursor-pointer'
        : 'px-3 py-1.5 rounded-lg text-xs font-semibold text-slate-400 hover:text-white cursor-pointer';
    }

    document.querySelectorAll('.dg-tier-btn').forEach(function (b) {
      var p = b.getAttribute('data-plan');
      var c = Number(b.getAttribute('data-credits'));
      var active = (state.selected[p] === c);
      if (p === 'boost') {
        b.className = active
          ? 'dg-tier-btn py-2 px-2 rounded-xl text-xs font-bold border bg-indigo-600/20 border-indigo-500 text-white cursor-pointer transition'
          : 'dg-tier-btn py-2 px-2 rounded-xl text-xs font-bold border bg-slate-950/70 border-slate-800 text-slate-300 hover:border-slate-600 cursor-pointer transition';
      } else {
        b.className = active
          ? 'dg-tier-btn py-2 px-2 rounded-xl text-xs font-bold border bg-amber-400/20 border-amber-400 text-white cursor-pointer transition'
          : 'dg-tier-btn py-2 px-2 rounded-xl text-xs font-bold border bg-slate-950/70 border-slate-800 text-slate-300 hover:border-slate-600 cursor-pointer transition';
      }
    });
  }

  document.getElementById('dg-cycle-yearly').addEventListener('click', function () { state.cycle = 'yearly'; refreshPricingUi(); });
  document.getElementById('dg-cycle-monthly').addEventListener('click', function () { state.cycle = 'monthly'; refreshPricingUi(); });
  document.getElementById('dg-curr-inr').addEventListener('click', function () { state.currency = 'INR'; refreshPricingUi(); });
  document.getElementById('dg-curr-usd').addEventListener('click', function () { state.currency = 'USD'; refreshPricingUi(); });

  document.querySelectorAll('.dg-tier-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var p = btn.getAttribute('data-plan');
      var c = Number(btn.getAttribute('data-credits'));
      state.selected[p] = c;
      refreshPricingUi();
    });
  });

  function startCheckout(planKey) {
    var info = calcPlan(planKey);
    alert('Selected ' + planKey.toUpperCase() + ' (' + info.credits.toLocaleString() + ' credits, ' + state.cycle + ', ' + sym() + info.total.toLocaleString() + ' total). Connect /create-order.php with Razorpay/Stripe keys to open live checkout.');
  }

  document.getElementById('dg-subscribe-boost').addEventListener('click', function () { startCheckout('boost'); });
  document.getElementById('dg-subscribe-max').addEventListener('click', function () { startCheckout('max'); });

  refreshPricingUi();
})();
</script>

<?php
if (file_exists(__DIR__ . '/footer.php')) {
    require_once __DIR__ . '/footer.php';
}
