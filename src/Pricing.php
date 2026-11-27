<?php
declare(strict_types=1);

/**
 * Prices and rules from the page "Apify vs Bright Data: Scraping APIs, Pricing and MCP",
 * read 25 Oct 2026 (USD). Where the page states no number for a plan, the function returns
 * null and the CLI says so; nothing here is guessed.
 */
final class Pricing
{
    public const BD_PAYG_PER_1000 = 1.50;       // Scraper API records, Web Unlocker and SERP API requests, pay as you go
    public const BD_PLAN_PRICE = 499.0;         // monthly Scale plan, per product
    public const BD_PLAN_RECORDS = 384000;      // records included in the Scraper API plan
    public const BD_PLAN_REQUESTS = 380000;     // "about" 380,000 Web Unlocker / SERP requests
    public const BD_OVERAGE_PER_1000 = 1.30;    // per 1,000 above the plan
    public const BD_PLAN_RESIDENTIAL_GB = 141;  // residential GB in the $499 plan
    public const RESIDENTIAL_PER_GB = 8.0;      // both vendors list $8 per GB (Apify Free and Starter)
    public const APIFY_BUSINESS_RESIDENTIAL_PER_GB = 7.0;

    /** Apify compute unit price by plan. */
    public const APIFY_CU = ['free' => 0.20, 'starter' => 0.20, 'scale' => 0.16, 'business' => 0.13];
    /** Apify Google SERP proxy per 1,000 (Scale is not stated on the page). */
    public const APIFY_SERP_PER_1000 = ['free' => 2.50, 'starter' => 2.50, 'business' => 1.70];
    /** Apify unblocker per 1,000 requests (Scale is not stated on the page). */
    public const APIFY_UNBLOCKER_PER_1000 = ['free' => 1.50, 'starter' => 1.50, 'business' => 1.00];
    public const APIFY_PLANS = ['starter' => 19, 'scale' => 199, 'business' => 999];

    public static function round2(float $v): float
    {
        return round($v, 2);
    }

    /** Bright Data cost for $count units priced $1.50 per 1,000 pay as you go or the $499 plan, whichever is cheaper. */
    public static function brightDataUnits(int $count, int $planUnits): array
    {
        $payg = self::round2($count / 1000 * self::BD_PAYG_PER_1000);
        $over = max(0, $count - $planUnits);
        $plan = self::round2(self::BD_PLAN_PRICE + $over / 1000 * self::BD_OVERAGE_PER_1000);
        return ['payg' => $payg, 'plan' => $plan, 'best' => min($payg, $plan), 'best_is' => $payg <= $plan ? 'pay as you go' : '$499 plan'];
    }

    public static function brightDataRecords(int $records): array
    {
        return self::brightDataUnits($records, self::BD_PLAN_RECORDS);
    }

    public static function brightDataRequests(int $requests): array
    {
        return self::brightDataUnits($requests, self::BD_PLAN_REQUESTS);
    }

    /** Apify cost of $requests SERP requests on a plan, or null when the page states no rate for it. */
    public static function apifySerp(int $requests, string $plan): ?float
    {
        $rate = self::APIFY_SERP_PER_1000[$plan] ?? null;
        return $rate === null ? null : self::round2($requests / 1000 * $rate);
    }

    public static function apifyUnblocker(int $requests, string $plan): ?float
    {
        $rate = self::APIFY_UNBLOCKER_PER_1000[$plan] ?? null;
        return $rate === null ? null : self::round2($requests / 1000 * $rate);
    }

    public static function apifyCompute(float $units, string $plan): ?float
    {
        $rate = self::APIFY_CU[$plan] ?? null;
        return $rate === null ? null : self::round2($units * $rate);
    }

    /** Residential proxy cost for $gb. Bright Data's $499 plan covers 141 GB; above that the page states no rate. */
    public static function residential(float $gb): array
    {
        $payg = self::round2($gb * self::RESIDENTIAL_PER_GB);
        $plan = $gb <= self::BD_PLAN_RESIDENTIAL_GB ? self::BD_PLAN_PRICE : null;
        return [
            'brightdata_payg' => $payg,
            'brightdata_plan' => $plan,
            'apify_free_starter' => $payg,
            'apify_business' => self::round2($gb * self::APIFY_BUSINESS_RESIDENTIAL_PER_GB),
        ];
    }
}
