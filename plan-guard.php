<?php
// plan-guard.php — Subscription Plans, Credit Tiers, Monthly Reset & Entitlement Enforcement

function dgPlanCatalog(): array
{
    return [
        'free' => [
            'name'          => 'Free',
            'tagline'       => 'Test drive core channel intelligence tools',
            'badge'         => '',
            'default_credits' => 150,
            'credit_tiers'  => [150],
            'inr_monthly'   => 0,
            'inr_yearly_mo' => 0,
            'usd_monthly'   => 0,
            'usd_yearly_mo' => 0,
            'features' => [
                'full_history_ledger' => false,
                'bulk_csv_export'     => false,
                'competitor_slots'    => 1,
                'daily_audit_cap'     => 5,
            ],
        ],
        'boost' => [
            'name'          => 'Boost',
            'tagline'       => 'Create smarter, grow faster with deeper analytics',
            'badge'         => 'Most Popular',
            'default_credits' => 2000,
            'credit_tiers'  => [2000, 2500, 3000],
            'inr_monthly'   => 599,
            'inr_yearly_mo' => 399,
            'usd_monthly'   => 15,
            'usd_yearly_mo' => 9,
            'features' => [
                'full_history_ledger' => true,
                'bulk_csv_export'     => false,
                'competitor_slots'    => 5,
                'daily_audit_cap'     => 100,
            ],
        ],
        'max' => [
            'name'          => 'MAX',
            'tagline'       => 'Maximum scale, higher credit caps & full exports',
            'badge'         => 'Most Powerful',
            'default_credits' => 6000,
            'credit_tiers'  => [6000, 8000, 10000],
            'inr_monthly'   => 2499,
            'inr_yearly_mo' => 1799,
            'usd_monthly'   => 59,
            'usd_yearly_mo' => 39,
            'features' => [
                'full_history_ledger' => true,
                'bulk_csv_export'     => true,
                'competitor_slots'    => 25,
                'daily_audit_cap'     => 500,
            ],
        ],
    ];
}

function dgComputeTierPrice(string $planCode, string $billingCycle, int $creditsTier, string $currency = 'INR'): array
{
    $catalog = dgPlanCatalog();
    $planCode = in_array($planCode, ['boost', 'max'], true) ? $planCode : 'free';
    $billingCycle = ($billingCycle === 'yearly') ? 'yearly' : 'monthly';
    $currency = strtoupper($currency) === 'USD' ? 'USD' : 'INR';

    $plan = $catalog[$planCode];
    $tiers = $plan['credit_tiers'];
    $defaultTier = (int)$plan['default_credits'];
    if (!in_array($creditsTier, $tiers, true)) {
        $creditsTier = $defaultTier;
    }

    // Scale price proportionally for higher credit tiers (+18% per step)
    $tierIndex = array_search($creditsTier, $tiers, true);
    $tierMultiplier = 1.0 + (max(0, (int)$tierIndex) * 0.18);

    if ($planCode === 'free') {
        return [
            'plan_code'     => 'free',
            'billing_cycle' => 'monthly',
            'credits_tier'  => 150,
            'currency'      => $currency,
            'monthly_equiv' => 0,
            'total_amount'  => 0,
            'amount_minor'  => 0,
        ];
    }

    $baseMo = ($billingCycle === 'yearly')
        ? ($currency === 'USD' ? $plan['usd_yearly_mo'] : $plan['inr_yearly_mo'])
        : ($currency === 'USD' ? $plan['usd_monthly'] : $plan['inr_monthly']);

    $monthlyEquiv = (int)round($baseMo * $tierMultiplier);
    $totalAmount  = ($billingCycle === 'yearly') ? ($monthlyEquiv * 12) : $monthlyEquiv;
    $amountMinor  = $totalAmount * 100; // paise for INR, cents for USD

    return [
        'plan_code'     => $planCode,
        'billing_cycle' => $billingCycle,
        'credits_tier'  => $creditsTier,
        'currency'      => $currency,
        'monthly_equiv' => $monthlyEquiv,
        'total_amount'  => $totalAmount,
        'amount_minor'  => $amountMinor,
    ];
}

function dgGetEntitlements(?PDO $pdo, ?int $userId): array
{
    $catalog = dgPlanCatalog();
    if (!$pdo || !$userId) {
        return [
            'authenticated'     => false,
            'plan_code'         => 'free',
            'plan_name'         => 'Free',
            'billing_cycle'     => 'monthly',
            'credits_limit'     => 150,
            'credits_used'      => 0,
            'credits_remaining' => 150,
            'features'          => $catalog['free']['features'],
        ];
    }

    $stmt = $pdo->prepare("
        SELECT id, plan_code, billing_cycle, credits_limit, credits_used, credits_reset_at, subscription_status, subscription_expires_at
        FROM users
        WHERE id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return dgGetEntitlements(null, null);
    }

    $planCode = in_array((string)($user['plan_code'] ?? 'free'), ['free', 'boost', 'max'], true)
        ? (string)$user['plan_code']
        : 'free';
    $now = time();

    if ($planCode !== 'free' && !empty($user['subscription_expires_at']) && strtotime((string)$user['subscription_expires_at']) < $now) {
        $planCode = 'free';
        $freeLimit = (int)$catalog['free']['default_credits'];
        $pdo->prepare("
            UPDATE users
            SET plan_code = 'free',
                billing_cycle = 'monthly',
                credits_limit = :cl,
                credits_used = 0,
                credits_reset_at = NOW(),
                subscription_status = 'cancelled'
            WHERE id = :id
        ")->execute([':cl' => $freeLimit, ':id' => $userId]);
        $user['billing_cycle'] = 'monthly';
        $user['credits_limit'] = $freeLimit;
        $user['credits_used'] = 0;
    }

    $resetTs = strtotime((string)($user['credits_reset_at'] ?? 'now'));
    if ($resetTs !== false && ($now - $resetTs) >= (30 * 86400)) {
        $pdo->prepare("UPDATE users SET credits_used = 0, credits_reset_at = NOW() WHERE id = :id")
            ->execute([':id' => $userId]);
        $user['credits_used'] = 0;
    }

    $limit = max(0, (int)($user['credits_limit'] ?? 150));
    $used  = max(0, (int)($user['credits_used'] ?? 0));

    return [
        'authenticated'     => true,
        'plan_code'         => $planCode,
        'plan_name'         => $catalog[$planCode]['name'],
        'billing_cycle'     => (string)($user['billing_cycle'] ?? 'monthly'),
        'credits_limit'     => $limit,
        'credits_used'      => $used,
        'credits_remaining' => max(0, $limit - $used),
        'features'          => $catalog[$planCode]['features'],
    ];
}

function dgConsumeCredits(?PDO $pdo, ?int $userId, int $cost): array
{
    $ent = dgGetEntitlements($pdo, $userId);
    if ($cost <= 0) {
        return ['ok' => true, 'entitlements' => $ent];
    }
    if (!$pdo || !$userId) {
        return ['ok' => true, 'entitlements' => $ent];
    }
    if ($ent['credits_remaining'] < $cost) {
        return [
            'ok'    => false,
            'error' => 'Not enough AI Credits remaining (' . $ent['credits_remaining'] . ' left). Upgrade to Boost or MAX to continue.',
        ];
    }

    $stmt = $pdo->prepare("
        UPDATE users
        SET credits_used = credits_used + :cost
        WHERE id = :id AND (credits_limit - credits_used) >= :cost
    ");
    $stmt->execute([':cost' => $cost, ':id' => $userId]);

    if ($stmt->rowCount() === 0) {
        return ['ok' => false, 'error' => 'Monthly AI Credit limit reached for your current plan.'];
    }

    $ent['credits_used'] += $cost;
    $ent['credits_remaining'] = max(0, $ent['credits_limit'] - $ent['credits_used']);
    return ['ok' => true, 'entitlements' => $ent];
}
