#!/bin/bash

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"

echo "Installing vendors ..."
docker exec -it -u www-data nrdb-dev bash -c "composer install"

echo "Initializing the database and importing the card data ..."
docker exec -it -u www-data nrdb-dev bash -c "php bin/console doctrine:schema:update --force; php bin/console doctrine:migrations:version --add --all --no-interaction; php bin/console app:import:std -f cards"

echo "Seeding local dev OAuth client ..."
docker exec -u www-data nrdb-dev php bin/console doctrine:query:sql "$(cat "${SCRIPT_DIR}/seed-dev-oauth-client.sql")"

echo "TODO: import card images"

echo "All done!"
