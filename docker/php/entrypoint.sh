#!/bin/sh
set -e

# 1. .env
if [ ! -f /var/www/html/.env ]; then
  cp /var/www/html/.env.example /var/www/html/.env
fi

# 2. APP_KEY
if ! grep -q "^APP_KEY=base64:" /var/www/html/.env; then
  php artisan key:generate --force
fi

# 2.5. Директории и права для публичного хранилища (volume product_images)
mkdir -p /var/www/html/storage/app/public/products /var/www/html/storage/app/public/cars
chown -R www-data:www-data /var/www/html/storage/app/public
chmod -R u+rwX,g+rwX,o+rX /var/www/html/storage/app/public
if [ ! -L /var/www/html/public/storage ]; then
  php artisan storage:link || true
fi

# 3. Ожидание базы (через PDO, как это делает Laravel)
echo "Waiting for database..."
until php -r '
try {
    new PDO(
        "mysql:host=" . getenv("DB_HOST") . ";port=" . (getenv("DB_PORT") ?: 3306),
        getenv("DB_USERNAME"),
        getenv("DB_PASSWORD")
    );
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}'; do
  sleep 2
done
echo "Database is ready."


# 4. Миграции
php artisan migrate --force

# 5. Сидеры только по флагу
if [ "${RUN_SEEDERS:-false}" = "true" ]; then
  echo "Running seeders..."
  php artisan db:seed --force
fi

# 5. Запуск php-fpm
exec "$@"