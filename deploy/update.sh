#!/usr/bin/env bash
# Perbarui aplikasi di server ke versi terbaru dari GitHub.
# Jalankan sebagai user deploy:  bash /var/www/absensi/deploy/update.sh
set -euo pipefail
cd /var/www/absensi

php artisan down --retry=30 || true
git pull --ff-only origin main
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize
php artisan up
sudo systemctl reload php8.3-fpm
echo "Selesai: $(git log -1 --format='%h %s')"
