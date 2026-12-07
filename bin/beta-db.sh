#!/usr/bin/env bash
# The database for the test copy https://beta.amourrelaxhotel.com (docs/test-copy.md, step 5): a clean fill of the
# local site with the address of the test copy and its own administrator, for a one-time import in the hosting panel.
# The deploy (.github/workflows/deploy-staging.yml) brings the photos, plugins and languages from the same fill, so
# run this on the staging branch, with the same code as the last deploy:
#
#   bin/beta-db.sh          tables named wp_… (as $table_prefix in wp-config.php on the test copy)
#   bin/beta-db.sh abc_     another table prefix, when wp-config.php on the test copy has one
#
# Writes private/beta/ (never in Git): amour-beta.sql.gz for the import and admin.txt with the administrator login.
# The local site is filled anew on the way and gets its usual login (admin / password) back at the end.
set -euo pipefail
cd "$(dirname "$0")/.."
export PATH="$HOME/.docker/bin:$PATH"

url="https://beta.amourrelaxhotel.com"
prefix="${1:-wp_}"
login="amour-admin"
out="private/beta"
case "$prefix" in
	*[!A-Za-z0-9_]* | "") echo "The table prefix takes letters, digits and _ only." >&2; exit 1 ;;
esac

wp() { npx wp-env run cli wp "$@" 2> /dev/null; }
trap 'echo "Stopped with an error. To get the local site back: npm run wp:reset" >&2' ERR

echo "1/5 A clean fill of the local site"
npm run wp:reset > /dev/null 2>&1 || { echo "npm run wp:reset failed: is Docker running?" >&2; exit 1; }

echo "2/5 Address, administrator and search engines for the test copy"
wp db export /var/www/html/.amour-local.sql > /dev/null
pass=$(openssl rand -hex 16)
wp db query "UPDATE wp_users SET user_login = '$login', user_nicename = '$login', display_name = 'Amour' WHERE ID = 1"
wp user update 1 --user_pass="$pass" --skip-email > /dev/null
wp option update blog_public 0 > /dev/null
wp transient delete --all > /dev/null
wp search-replace 'http://localhost:8888' "$url" --all-tables --quiet
wp search-replace 'http:\/\/localhost:8888' "${url//\//\\/}" --all-tables --quiet
wp search-replace 'localhost:8888' "${url#https://}" --all-tables --quiet
if [ "$prefix" != "wp_" ]; then
	for table in $(wp db tables --all-tables-with-prefix --format=csv | tr ',' ' '); do
		wp db query "RENAME TABLE \`$table\` TO \`$prefix${table#wp_}\`"
	done
	wp db query "UPDATE \`${prefix}options\` SET option_name = '${prefix}user_roles' WHERE option_name = 'wp_user_roles'"
	wp db query "UPDATE \`${prefix}usermeta\` SET meta_key = CONCAT('$prefix', SUBSTRING(meta_key, 4)) WHERE meta_key LIKE 'wp\\_%'"
fi

echo "3/5 Export"
mkdir -p "$out"
chmod 700 "$out"
wp db export - --add-drop-table > "$out/amour-beta.sql"
# The first line of a MariaDB dump stops the import into MySQL and older MariaDB: it is a comment, so it goes.
perl -i -ne 'print unless $. == 1 && /sandbox mode/' "$out/amour-beta.sql"
if grep -q 'localhost:8888' "$out/amour-beta.sql"; then
	echo "The dump still has local addresses: not for the test copy." >&2
	exit 1
fi
tables=$(grep -c '^CREATE TABLE' "$out/amour-beta.sql")

echo "4/5 The local site back"
wp db reset --yes > /dev/null
wp db import /var/www/html/.amour-local.sql > /dev/null
npx wp-env run cli rm -f /var/www/html/.amour-local.sql 2> /dev/null

echo "5/5 Files for the import"
gzip -9 -f "$out/amour-beta.sql"
umask 077
cat > "$out/admin.txt" << EOF
Test copy: $url/wp-admin/
Login: $login
Password: $pass

First comes the password of the folder (from the hosting panel), then this one.
Change it after the first login: Users → Profile → Set New Password.
EOF

echo
echo "Done: $out/amour-beta.sql.gz ($tables tables, prefix $prefix, $(du -h "$out/amour-beta.sql.gz" | cut -f1)) and $out/admin.txt."
