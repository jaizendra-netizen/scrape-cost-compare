#!/bin/sh
# Made-up example questions. Counts are illustrative, not measurements.
set -e
php bin/scrape-cost-compare records --count 200000
php bin/scrape-cost-compare serp --requests 50000 --plan starter
php bin/scrape-cost-compare proxy --gb 100
php bin/scrape-cost-compare compute --units 400 --plan scale
