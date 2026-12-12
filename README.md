# Absensi Karyawan

Aplikasi absensi karyawan: PWA untuk karyawan (absen GPS + geofence + selfie) dan panel admin web (Filament) untuk HR.

- Laravel 13, Filament 5, PHP 8.3, MySQL (produksi) / SQLite (lokal).
- Karyawan: `/masuk` → `/app`. Admin & atasan: `/admin`.
- Berkas server ada di folder `deploy/` (Nginx, contoh `.env` produksi, skrip update).

## Menjalankan di komputer lokal

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite && php artisan migrate --seed   # data demo, password: password
php artisan serve
```

Akun demo: `admin@contoh.test` (HR Admin), `rina@contoh.test` (atasan), `budi@contoh.test` (karyawan).
Jangan jalankan seeder di server produksi; buat admin dengan `php artisan absensi:admin --super`.

## Tes

```bash
php artisan test
```
