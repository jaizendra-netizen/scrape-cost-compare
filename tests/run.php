<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/Cli.php';

$fail = 0; $n = 0;
function check(string $name, bool $ok): void {
    global $fail, $n; $n++;
    if (!$ok) { $fail++; echo "FAIL $name\n"; }
}
function near(float $a, float $b): bool { return abs($a - $b) < 0.005; }

// Bright Data Scraper API: $1.50 per 1,000 pay as you go; $499 for 384,000 records, then $1.30 per 1,000.
check('payg 200,000 records = $300', near(Pricing::brightDataRecords(200000)['payg'], 300.00));
check('plan 200,000 records = $499', near(Pricing::brightDataRecords(200000)['plan'], 499.00));
check('payg wins below the plan size', Pricing::brightDataRecords(200000)['best_is'] === 'pay as you go');
check('plan wins at 384,000 records', Pricing::brightDataRecords(384000)['best_is'] === '$499 plan');
check('plan above 384,000 adds $1.30 per 1,000', near(Pricing::brightDataRecords(484000)['plan'], 499 + 130.00));
check('1,000 records = $1.50', near(Pricing::brightDataRecords(1000)['payg'], 1.50));
check('requests plan covers about 380,000', near(Pricing::brightDataRequests(380000)['plan'], 499.00));

// Apify SERP $2.50 per 1,000 on Free and Starter, $1.70 on Business; Scale is not stated.
check('apify serp starter 50,000 = $125', near(Pricing::apifySerp(50000, 'starter') ?? -1, 125.00));
check('apify serp business 50,000 = $85', near(Pricing::apifySerp(50000, 'business') ?? -1, 85.00));
check('apify serp scale is not stated', Pricing::apifySerp(50000, 'scale') === null);
check('apify unblocker starter 10,000 = $15', near(Pricing::apifyUnblocker(10000, 'starter') ?? -1, 15.00));
check('apify unblocker business 10,000 = $10', near(Pricing::apifyUnblocker(10000, 'business') ?? -1, 10.00));

// Compute units: $0.20 Free/Starter, $0.16 Scale, $0.13 Business.
check('cu starter', near(Pricing::apifyCompute(100, 'starter') ?? -1, 20.00));
check('cu scale', near(Pricing::apifyCompute(100, 'scale') ?? -1, 16.00));
check('cu business', near(Pricing::apifyCompute(100, 'business') ?? -1, 13.00));
check('cu unknown plan', Pricing::apifyCompute(1, 'enterprise') === null);

// Residential: $8 per GB on both; Bright Data $499 for 141 GB; Apify Business $7.
$r = Pricing::residential(100);
check('residential payg 100 GB = $800', near($r['brightdata_payg'], 800.00));
check('residential plan covers 100 GB at $499', $r['brightdata_plan'] === 499.0);
check('apify business 100 GB = $700', near($r['apify_business'], 700.00));
check('above 141 GB no plan rate stated', Pricing::residential(200)['brightdata_plan'] === null);

// CLI
[$c, $o] = Cli::run(['records', '--count', '200000']);
check('cli records ok', $c === 0 && str_contains($o, '$300.00') && str_contains($o, '$499.00'));
[$c, $o] = Cli::run(['serp', '--requests', '50000', '--plan', 'scale']);
check('cli says rate not stated', $c === 0 && str_contains($o, 'rate not stated'));
[$c, $o] = Cli::run(['proxy', '--gb', '200']);
check('cli proxy above plan', $c === 0 && str_contains($o, 'above 141 GB'));
[$c, $o] = Cli::run(['compute', '--units', '400']);
check('cli compute', $c === 0 && str_contains($o, '$80.00'));
check('cli rejects zero', Cli::run(['records', '--count', '0'])[0] === 1);
check('cli rejects bad plan', Cli::run(['compute', '--units', '5', '--plan', 'x'])[0] === 1);
check('cli rejects bad options', Cli::run(['records', 'count'])[0] === 1);
check('cli unknown command', Cli::run(['nope'])[0] === 1);

echo $fail === 0 ? "ok: $n checks passed\n" : "$fail of $n checks failed\n";
exit($fail === 0 ? 0 : 1);
