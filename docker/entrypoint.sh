#!/usr/bin/env bash

set -e

echo "=========================================="
echo "🚀 Démarrage ACOGEMA API"
echo "=========================================="

cd /var/www/html

# =========================================================
# PORT RENDER
# =========================================================

PORT="${PORT:-80}"

echo "🌐 Port Apache : ${PORT}"

sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" \
    /etc/apache2/ports.conf

sed -ri "s/<VirtualHost \*:([0-9]+)>/<VirtualHost *:${PORT}>/" \
    /etc/apache2/sites-available/000-default.conf

# =========================================================
# PHP
# =========================================================

echo ""
echo "🐘 PHP"
php -v

echo ""
echo "🔌 Extensions PostgreSQL"

php -m | grep -E "pdo_pgsql|pgsql" || {
    echo "❌ Extension PostgreSQL manquante"
    exit 1
}

# =========================================================
# LARAVEL FILES
# =========================================================

echo ""
echo "📁 Vérification Laravel"

test -f /var/www/html/artisan || {
    echo "❌ artisan introuvable"
    exit 1
}

test -f /var/www/html/public/index.php || {
    echo "❌ public/index.php introuvable"
    exit 1
}

test -f /var/www/html/public/.htaccess || {
    echo "❌ public/.htaccess introuvable"
    exit 1
}

echo "✅ Laravel détecté"
echo "✅ public/index.php détecté"
echo "✅ public/.htaccess détecté"

# =========================================================
# APP KEY
# =========================================================

echo ""

if [ -z "${APP_KEY:-}" ]; then

    echo "⚠️ APP_KEY absente"

    echo "→ Génération de APP_KEY..."

    php artisan key:generate --force --no-interaction

else

    echo "✅ APP_KEY présente"

fi

# =========================================================
# DATABASE
# =========================================================

echo ""
echo "=========================================="
echo "🗄️ Base de données"
echo "=========================================="

echo "DB_CONNECTION=${DB_CONNECTION:-non défini}"
echo "DB_HOST=${DB_HOST:-non défini}"
echo "DB_PORT=${DB_PORT:-non défini}"
echo "DB_DATABASE=${DB_DATABASE:-non défini}"

# =========================================================
# MIGRATIONS
# =========================================================

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then

    echo ""
    echo "=========================================="
    echo "🔄 Migrations"
    echo "=========================================="

    php artisan migrate \
        --force \
        --no-interaction

else

    echo ""
    echo "ℹ️ Migrations désactivées"

fi

# =========================================================
# SEED
# =========================================================

if [ "${RUN_SEED:-false}" = "true" ]; then

    echo ""
    echo "🌱 Exécution des seeders..."

    php artisan db:seed \
        --force \
        --no-interaction

fi

# =========================================================
# STORAGE
# =========================================================

echo ""
echo "🔗 Storage link"

php artisan storage:link --force || true

# =========================================================
# CLEAR CACHE
# =========================================================

echo ""
echo "🧹 Nettoyage des caches"

php artisan optimize:clear

# =========================================================
# CACHE PRODUCTION
# =========================================================

echo ""
echo "⚡ Cache Laravel"

php artisan config:cache
php artisan route:cache
php artisan view:cache

# =========================================================
# ROUTES
# =========================================================

echo ""
echo "=========================================="
echo "🛣️ ROUTES API"
echo "=========================================="

php artisan route:list --path=api

# =========================================================
# APACHE
# =========================================================

echo ""
echo "=========================================="
echo "🌐 Apache"
echo "=========================================="

echo "DocumentRoot :"

apache2ctl -S || true

echo ""
echo "Configuration Apache OK"

# =========================================================
# START
# =========================================================

echo ""
echo "=========================================="
echo "✅ ACOGEMA prêt"
echo "=========================================="

exec "$@"