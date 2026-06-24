#!/bin/sh
set -e

echo "==> Menunggu database siap..."
until php -r "
try {
    new PDO(
        sprintf('mysql:host=%s;port=%s', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306'),
        getenv('DB_USERNAME'),
        getenv('DB_PASSWORD')
    );
    exit(0);
} catch (Exception \$e) {
    exit(1);
}
" 2>/dev/null; do
    echo "   DB belum siap, retry in 2s..."
    sleep 2
done

echo "==> Caching config, routes, views..."
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Uncomment untuk auto-migrate saat deploy.
# Pastikan hanya 1 instance berjalan saat pertama deploy.
# php artisan migrate --force

echo "==> Starting services (nginx + php-fpm + queue:work)..."
exec /usr/bin/supervisord -n -c /etc/supervisor/conf.d/supervisord.conf
