#!/bin/sh
# Start-up container: siapkan storage, migrasi database, jalankan queue worker + web server.
set -e
cd /app

# Volume Railway dipasang di /app/storage/app; buat ulang foldernya bila volume masih kosong
mkdir -p storage/app/public storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs
php artisan storage:link --force >/dev/null 2>&1 || true

php artisan migrate --force

# Seeder (role, izin, Super Admin, pengaturan, jenis kendaraan). Aman diulang; aktifkan dengan RUN_SEEDERS=true
if [ "${RUN_SEEDERS:-false}" = "true" ]; then
  php artisan db:seed --force
fi

php artisan optimize:clear >/dev/null
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

# Queue worker (impor Excel diproses di latar belakang). Di-restart otomatis bila berhenti.
(
  while true; do
    php artisan queue:work --sleep=3 --tries=3 --timeout=3600 --max-time=3600 --memory=512 || true
    sleep 2
  done
) &

exec frankenphp php-server --root /app/public --listen ":${PORT:-8080}"
