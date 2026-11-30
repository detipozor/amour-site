#!/bin/sh
# A second local copy of the site as guests will see it on the live site (WP_ENVIRONMENT_TYPE production):
# empty fields show nothing, placeholder reviews stay hidden, without an engine the booking leads to the contacts
# page, search engines may index the pages. tests/e2e/live.spec.js checks it. Port 8889 (WP_ENV_PORT changes it).
# The fill command never runs on production, so the copy is filled as a test copy first and switched after.
set -e
cd "$(dirname "$0")/.."
npx wp-env start --config=.wp-env.live.json
npx wp-env run --config=.wp-env.live.json cli wp config set WP_ENVIRONMENT_TYPE staging
npx wp-env run --config=.wp-env.live.json cli wp amour seed --media=/var/www/html/amour-assets/images
npx wp-env run --config=.wp-env.live.json cli wp config set WP_ENVIRONMENT_TYPE production
