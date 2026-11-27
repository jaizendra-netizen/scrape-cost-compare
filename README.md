# scrape-cost-compare

A small PHP command-line calculator for the question behind the comparison
[Apify vs Bright Data: Scraping APIs, Pricing and MCP](https://www.onegtmlab.dev/tool-directory/compare/apify-vs-brightdata):
what would my scraping volume cost on each platform at the published rates?

It uses only the rates that page states, **read 25 Oct 2026 (USD)**. Vendors change prices, so check their own pricing before
you buy. PHP 8.1 or later, no dependencies.

## What it does

From the page:

- Bright Data Scraper API: $1.50 per 1,000 records pay as you go, or $499 a month for 384,000 records and then $1.30 per
  1,000. Web Unlocker and SERP API: $1.50 per 1,000 requests, or $499 for about 380,000 and then $1.30 per 1,000.
- Apify: price is set per Actor; compute units cost $0.20 on Free and Starter, $0.16 on Scale and $0.13 on Business. SERP
  proxy is $2.50 per 1,000 on Free and Starter and $1.70 on Business; unblocker is $1.50 per 1,000 on Free and Starter and
  $1 on Business. The page states no SERP or unblocker rate for Scale, so the tool says so instead of guessing.
- Residential proxy: $8 per GB on both (Apify Business $7); Bright Data's $499 plan covers 141 GB, and above that the page
  states no plan rate.

```bash
php bin/scrape-cost-compare records --count 200000
php bin/scrape-cost-compare serp --requests 50000 --plan starter
php bin/scrape-cost-compare proxy --gb 100
php bin/scrape-cost-compare compute --units 400 --plan scale
```

Apify plan fees and the usage they include are not modelled; compare them on the page.

## Test

```bash
php tests/run.php
```

The tests check every rate above (for example 200,000 records: $300 pay as you go against $499 on the plan; 100 compute
units: $20, $16 and $13 on Starter, Scale and Business). All volumes in `examples/` are made up. Price is one input among
several; free tiers, rate limits, webhooks and MCP servers are covered on the page. MIT licensed.
