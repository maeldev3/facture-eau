#!/usr/bin/env bash
set -e

# --- Render fournit le port d'écoute via la variable $PORT (souvent 10000) ---
PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html

# --- Génère la clé d'application si elle n'existe pas encore (première mise en ligne) ---
if [ -z "$APP_KEY" ]; then
    echo "⚠️  APP_KEY manquante : définissez-la dans les variables d'environnement Render."
fi

# --- Migrations automatiques au démarrage (désactivable avec RUN_MIGRATIONS=false) ---
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "→ Exécution des migrations..."
    php artisan migrate --force

    if [ "${RUN_SEED:-false}" = "true" ]; then
        echo "→ Exécution des seeders..."
        php artisan db:seed --force
    fi
fi

php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
