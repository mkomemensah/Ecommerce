#!/bin/zsh
# Builds (or rebuilds) the separate TEST database `pookies_test` from database/pookies.sql + database/seed_data.sql,
# and writes tests/test.env pointing at it. Your real database (pookies_ecommerce) is never touched:
# every reference is renamed before import, and the script refuses to continue if any reference remains.
set -e
cd "$(dirname "$0")/.."
ENVFILE=".env"; [ -f "../pookies.env" ] && ENVFILE="../pookies.env"
MYSQL="${MYSQL:-/Applications/XAMPP/xamppfiles/bin/mysql}"; [ -x "$MYSQL" ] || MYSQL="mysql"

getv() { grep -E "^$1=" "$ENVFILE" | head -1 | cut -d= -f2-; }
DB_HOST=$(getv DB_HOST); DB_PORT=$(getv DB_PORT); DB_USER=$(getv DB_USER); DB_PASS=$(getv DB_PASS); DB_SOCKET=$(getv DB_SOCKET)
LIVE=$(getv DB_NAME); LIVE=${LIVE:-pookies_ecommerce}; TEST=pookies_test
[ "$LIVE" = "$TEST" ] && { echo "Refusing: your live DB_NAME is already '$TEST'."; exit 1; }

# test settings: same server login, test database, payments simulated
cat > tests/test.env <<EOT
APP_NAME=POOKIES
APP_ENV=testing
APP_DEBUG=false
APP_URL=http://localhost/pookies
APP_TIMEZONE=Africa/Accra
APP_CURRENCY=GHS
DB_HOST=${DB_HOST:-127.0.0.1}
DB_PORT=${DB_PORT:-3306}
DB_NAME=$TEST
DB_USER=${DB_USER:-root}
DB_PASS=$DB_PASS
DB_SOCKET=$DB_SOCKET
PAYMENT_SIMULATION=true
EOT

ARGS=(-u "${DB_USER:-root}" -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}")
[ -n "$DB_PASS" ] && ARGS+=(-p"$DB_PASS")
[ -n "$DB_SOCKET" ] && ARGS+=(-S "$DB_SOCKET")

TMP=$(mktemp)
cat database/pookies.sql database/seed_data.sql | sed "s/\`$LIVE\`/\`$TEST\`/g; s/$LIVE/$TEST/g" > "$TMP"
if grep -q "$LIVE" "$TMP"; then echo "Refusing: the SQL still mentions $LIVE."; rm -f "$TMP"; exit 1; fi
"$MYSQL" "${ARGS[@]}" --default-character-set=utf8mb4 --init-command="SET collation_connection = utf8mb4_unicode_ci" < "$TMP"   # same collation as the app connection, so views match
rm -f "$TMP"
echo "Test database '$TEST' is ready (tests/test.env written)."
