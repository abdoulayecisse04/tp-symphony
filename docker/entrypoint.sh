#!/bin/sh
set -e
cd /var/www/html

# Première exécution : installer les dépendances
if [ ! -f vendor/autoload.php ]; then
    echo ">> composer install"
    composer install --no-interaction --prefer-dist
fi

# Appliquer les migrations (on réessaie tant que MySQL n'est pas prêt)
echo ">> migrations"
i=0
until php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration; do
    i=$((i+1))
    if [ "$i" -ge 30 ]; then
        echo "!! Base de données injoignable, on démarre quand même Apache"
        break
    fi
    echo "   base pas prête, nouvelle tentative dans 3s ($i/30)"
    sleep 3
done

mkdir -p var
chown -R www-data:www-data var 2>/dev/null || true
chmod -R 777 var 2>/dev/null || true

exec apache2-foreground
