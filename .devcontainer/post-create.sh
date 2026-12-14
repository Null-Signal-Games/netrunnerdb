#!/usr/bin/env bash
# .devcontainer/post-create.sh
# Runs once inside the app container after VS Code first creates the devcontainer.
# Mirrors the steps from docker/docker-first-run.sh adapted for the devcontainer layout.

set -euo pipefail

NRDB=/var/www/html/nrdb

echo "──────────────────────────────────────────────"
echo "  NetrunnerDB devcontainer post-create setup"
echo "──────────────────────────────────────────────"

# ── 1. Composer install ────────────────────────────────────────────────────────
echo "→ Running composer install ..."
cd "${NRDB}"
APP_ENV=dev composer install --no-interaction --prefer-dist

# ── 2. mod_rewrite is already enabled in the Dockerfile (a2enmod rewrite) ─────
# Do NOT restart Apache here — in a container apache2-foreground is PID 1 and
# a restart sends SIGTERM, killing the container mid-script.
echo "→ mod_rewrite already enabled at build time, skipping restart."

# ── 3. Doctrine schema ────────────────────────────────────────────────────────
echo "→ Waiting for MySQL to be ready ..."
until php bin/console doctrine:query:sql "SELECT 1" &>/dev/null; do
    echo "   ... still waiting for DB"
    sleep 2
done

echo "→ Running doctrine:schema:update --force ..."
php bin/console doctrine:schema:update --force

echo "→ Marking baseline Doctrine migrations as executed ..."
php bin/console doctrine:migrations:version --add --all --no-interaction

# -- 4. Create default local dev v2.0 API oauth client.
echo "→ Creating local dev oauth client ..."
php bin/console doctrine:query:sql "$(cat "${NRDB}/docker/seed-dev-oauth-client.sql")"

# ── 5. Import card data (from the sibling netrunner-cards-json repo) ──────────
CARDS_DIR="/var/www/html/netrunner-cards-json"
if [ -d "${CARDS_DIR}" ]; then
    echo "→ Importing card data from ${CARDS_DIR} ..."
    php bin/console app:import:std -f "${CARDS_DIR}"
else
    echo "  Skipping card import – netrunner-cards-json not found at ${CARDS_DIR}."
    echo "  Make sure the netrunner-cards-json repo is cloned as a sibling directory:"
    echo "    ../netrunner-cards-json   (next to netrunnerdb on your host)"
    echo "  Then rebuild the container or run manually:"
    echo "    php bin/console app:import:std -f ${CARDS_DIR}"
fi

# ── 6. Fix permissions ────────────────────────────────────────────────────────
echo "→ Fixing permissions on var/ ..."
chown -R www-data:www-data "${NRDB}/var" || true

echo ""
echo "✅ Setup complete!"
echo "   Open http://localhost:8080 in your browser."
