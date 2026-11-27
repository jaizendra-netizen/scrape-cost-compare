<?php
declare(strict_types=1);

require_once __DIR__ . '/Pricing.php';

final class Cli
{
    private const USAGE = <<<TXT
scrape-cost-compare: Apify and Bright Data costs from the published rates.

Rates come from https://www.onegtmlab.dev/tool-directory/compare/apify-vs-brightdata
(read 25 Oct 2026, USD). Vendors change prices; check their pricing before you buy.

  scrape-cost-compare records  --count 200000
  scrape-cost-compare serp     --requests 50000 [--plan starter|free|business]
  scrape-cost-compare unblock  --requests 50000 [--plan starter|free|business]
  scrape-cost-compare proxy    --gb 100
  scrape-cost-compare compute  --units 400 [--plan starter|free|scale|business]
TXT;

    /** @param string[] $argv without the program name */
    public static function run(array $argv): array
    {
        $cmd = $argv[0] ?? null;
        $opts = self::opts(array_slice($argv, 1));
        if ($opts === null) {
            return [1, "error: options look like --name value\n"];
        }
        $plan = $opts['plan'] ?? 'starter';
        switch ($cmd) {
            case 'records':
                $n = self::int($opts, 'count');
                if ($n === null) return [1, "error: --count must be a whole number above 0\n"];
                $r = Pricing::brightDataRecords($n);
                return [0, sprintf("Bright Data Scraper API, %d records\n  pay as you go: %s\n  \$499 plan (384,000 included, then \$1.30 per 1,000): %s\n  cheaper: %s\nApify: price is set per Actor (per result, per event or compute); use `compute` for compute-priced ones.\n",
                    $n, self::usd($r['payg']), self::usd($r['plan']), $r['best_is'])];
            case 'serp':
            case 'unblock':
                $n = self::int($opts, 'requests');
                if ($n === null) return [1, "error: --requests must be a whole number above 0\n"];
                $bd = Pricing::brightDataRequests($n);
                $ap = $cmd === 'serp' ? Pricing::apifySerp($n, $plan) : Pricing::apifyUnblocker($n, $plan);
                $label = $cmd === 'serp' ? 'SERP' : 'unblocker';
                return [0, sprintf("%d %s requests\n  Bright Data pay as you go: %s\n  Bright Data \$499 plan (about 380,000 included, then \$1.30 per 1,000): %s\n  Apify %s: %s\n",
                    $n, $label, self::usd($bd['payg']), self::usd($bd['plan']), $plan, $ap === null ? 'rate not stated on the page' : self::usd($ap))];
            case 'proxy':
                $gb = isset($opts['gb']) && is_numeric($opts['gb']) && (float)$opts['gb'] > 0 ? (float)$opts['gb'] : null;
                if ($gb === null) return [1, "error: --gb must be a number above 0\n"];
                $r = Pricing::residential($gb);
                return [0, sprintf("Residential proxy, %s GB\n  Bright Data pay as you go: %s\n  Bright Data \$499 plan (141 GB included): %s\n  Apify Free/Starter: %s\n  Apify Business: %s\n",
                    rtrim(rtrim(number_format($gb, 2, '.', ''), '0'), '.'), self::usd($r['brightdata_payg']),
                    $r['brightdata_plan'] === null ? 'above 141 GB the page states no rate' : self::usd($r['brightdata_plan']),
                    self::usd($r['apify_free_starter']), self::usd($r['apify_business']))];
            case 'compute':
                $u = isset($opts['units']) && is_numeric($opts['units']) && (float)$opts['units'] > 0 ? (float)$opts['units'] : null;
                if ($u === null) return [1, "error: --units must be a number above 0\n"];
                $c = Pricing::apifyCompute($u, $plan);
                if ($c === null) return [1, "error: plan must be free, starter, scale or business\n"];
                return [0, sprintf("Apify compute, %s units on %s: %s\n", rtrim(rtrim(number_format($u, 2, '.', ''), '0'), '.'), $plan, self::usd($c))];
            default:
                return [$cmd === null ? 0 : 1, self::USAGE . "\n"];
        }
    }

    /** @return array<string,string>|null */
    private static function opts(array $args): ?array
    {
        $out = [];
        for ($i = 0; $i < count($args); $i += 2) {
            if (!str_starts_with($args[$i], '--') || !isset($args[$i + 1])) return null;
            $out[substr($args[$i], 2)] = $args[$i + 1];
        }
        return $out;
    }

    private static function int(array $opts, string $k): ?int
    {
        $v = $opts[$k] ?? null;
        return $v !== null && ctype_digit($v) && (int)$v > 0 ? (int)$v : null;
    }

    private static function usd(float $v): string
    {
        return '$' . number_format($v, 2, '.', ',');
    }
}
