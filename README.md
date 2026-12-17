# Aplikasi Katalog Peralatan Kantor

**Aplikasi katalog peralatan kantor sederhana untuk tes Laravel DDMS**

Aplikasi web Laravel sederhana untuk melihat dan mengelola katalog peralatan kantor. Admin dapat melakukan CRUD equipment, sedangkan Viewer hanya dapat melihat daftar. Halaman katalog mengambil data dari JSON API yang dilindungi autentikasi.

## Prasyarat

- PHP 8.3 atau lebih baru dengan ekstensi PDO MySQL, OpenSSL, Mbstring, dan Ctype.
- Composer.
- Node.js dan npm.
- MariaDB/MySQL. Untuk Windows, Laragon dapat menjalankan web server dan database lokal.
- REST Client VS Code (opsional, untuk mencoba API melalui file `.http`).

## Instalasi

Jalankan perintah berikut dari folder proyek:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm.cmd install
```

Jika menggunakan Command Prompt, salin `.env.example` sebagai `.env` lewat File Explorer atau gunakan `copy .env.example .env`.

## Menyiapkan Database

1. Pastikan MariaDB/MySQL berjalan di Laragon.
2. Buat database kosong, misalnya melalui HeidiSQL atau phpMyAdmin:

```sql
CREATE DATABASE office_equipment_catalog
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

3. Sesuaikan koneksi database dan pengaturan lokal berikut di `.env`. Isi `DB_USERNAME` dan `DB_PASSWORD` sesuai konfigurasi Laragon Anda.

```dotenv
APP_NAME="Office Equipment Catalog"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://office-equipment-catalog.test

DB_CONNECTION=mariadb
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=office_equipment_catalog
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file
CACHE_STORE=database
CACHE_LIMITER=file
```

`SESSION_DRIVER=file` menghindari kebutuhan tabel session tambahan. `CACHE_LIMITER=file` memakai fallback lokal sehingga Redis dan ekstensi PHP Redis tidak diperlukan untuk development. Jangan gunakan konfigurasi debug atau kredensial database lokal ini di production.

4. Atur kredensial admin awal di `.env` sebelum menjalankan seeder:

```dotenv
ADMIN_NAME=admin
ADMIN_EMAIL=admin@test.com
ADMIN_PASSWORD=ganti-dengan-password-lokal-anda
```

Gunakan password lokal yang Anda pilih. Jangan commit `.env` atau membagikan kredensialnya. `AdminUserSeeder` membuat akun menggunakan nilai ini dan tidak mengganti password akun yang sudah ada saat seeder dijalankan ulang.

5. Bersihkan cache konfigurasi jika aplikasi pernah dijalankan dengan konfigurasi lain:

```powershell
php artisan config:clear
```

## Migrasi dan Seeder

Jalankan migrasi terhadap database yang sudah dibuat:

```powershell
php artisan migrate
```

> **Perhatian:** perintah ini memakai koneksi yang aktif di `.env`. Pastikan database yang dipilih benar. Hindari `migrate:fresh` pada database yang berisi data karena perintah itu menghapus tabel.

Jalankan seluruh seeder dalam urutan yang sudah diatur oleh `DatabaseSeeder`:

```powershell
php artisan db:seed
```

Seeder menyiapkan kategori, akun admin, akun viewer demo pada environment `local`/`testing`, dan contoh equipment. Seeder dapat dijalankan ulang tanpa menggandakan record dengan kode/email yang sama. Untuk menjalankan hanya seeder tertentu:

```powershell
php artisan db:seed --class=CategorySeeder
php artisan db:seed --class=AdminUserSeeder
php artisan db:seed --class=ViewerUserSeeder
php artisan db:seed --class=EquipmentSeeder
```

`EquipmentSeeder` memerlukan kategori yang sudah tersedia. Migrasi equipment mengubah `status` menjadi boolean opsional: `true` aktif, `false` tidak aktif, dan `null` belum ditentukan.

## Menjalankan Aplikasi

Di Laragon, start web server dan MariaDB, lalu buka:

```text
http://office-equipment-catalog.test
```

Pastikan virtual host Laragon mengarah ke folder proyek. Alternatif tanpa virtual host, jalankan server Laravel:

```powershell
php artisan serve
```

Kemudian buka `http://127.0.0.1:8000` dan sesuaikan `APP_URL` di `.env` bila diperlukan. Untuk membangun aset frontend produksi/lokal:

```powershell
npm.cmd run build
```

Untuk hot reload frontend saat development, jalankan `npm.cmd run dev` di terminal terpisah.

## Akun Uji

| Peran | Email | Password |
|---|---|---|
| Admin | Nilai `ADMIN_EMAIL` di `.env` (contoh lokal: `admin@test.com`) | Nilai `ADMIN_PASSWORD` yang Anda set di `.env` |
| Viewer | `viewer@test.com` | `ViewerDemo!2026-Local` |

Akun Viewer dan password tersebut hanya untuk demo lokal/testing. `ViewerUserSeeder` tidak berjalan pada environment selain `local` dan `testing`. Jangan gunakan kredensial demo di production. Seeder memakai `firstOrCreate`, jadi menjalankannya ulang tidak mereset password akun yang sudah ada.

## Mencoba API

API menggunakan cookie HttpOnly untuk access/refresh JWT dan perlindungan CSRF pada request yang mengubah data. Anda dapat memakai REST Client VS Code dengan file [`api-test.http`](api-test.http). Pastikan `rest-client.rememberCookiesForSubsequentRequests` aktif agar cookie disimpan antarpemintaan.

Urutan dasar request:

1. `GET /api/auth/csrf-cookie` untuk memperoleh cookie CSRF.
2. `POST /api/auth/login` dengan `X-XSRF-TOKEN`, email, dan password admin. REST Client harus mengirim cookie dari langkah sebelumnya.
3. `GET /api/equipments` untuk membaca daftar.
4. `POST /api/equipments` untuk membuat record; kirim `code`, `name`, `category_id`, dan opsional `status`.
5. `PUT /api/equipments/{id}` untuk mengubah record.
6. `DELETE /api/equipments/{id}` untuk menghapus record.
7. `POST /api/auth/logout` untuk mengakhiri sesi; jalankan terakhir karena cookie autentikasi akan dihapus.

Gunakan ID kategori yang memang ada. Request POST/PUT/DELETE dan logout membutuhkan header `X-XSRF-TOKEN` dari cookie CSRF dalam sesi REST Client yang sama. Jangan menaruh password atau token sesi tetap di file `.http` yang akan dibagikan atau di-commit.

Respons umum: login `200`, daftar `200`, create `201`, update `200`, delete `204`; validasi `422`, belum terautentikasi `401`, dan Viewer yang mencoba operasi tulis `403`.

## Menjalankan Tes Otomatis

Tes memakai PHPUnit dan database SQLite in-memory sesuai konfigurasi `phpunit.xml`; tes tidak memakai database MariaDB lokal:

```powershell
php artisan test
```

Atau melalui script Composer:

```powershell
composer test
```

Tes mencakup CRUD admin, larangan tulis untuk Viewer, kode equipment duplikat, update dengan kode yang sama, autentikasi, rotasi/replay refresh token, validasi status, API JSON, serta migrasi status equipment.

## Fitur dan Batasan

- Role yang didukung: `admin` dan `viewer`.
- Tidak ada registrasi publik, pencarian/filter, manajemen kategori, inventaris stok, atau halaman detail equipment.
- Daftar equipment memuat data melalui request HTTP ke `GET /api/equipments`.
- Redis opsional; konfigurasi lokal di atas menggunakan file untuk rate limiter.