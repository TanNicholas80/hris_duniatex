# Panduan CI/CD & Deployment — HRIS Dashboard

Dokumen ini menjelaskan alur Continuous Integration (CI) otomatis via **GitHub Actions** serta checklist deployment ke server produksi.

---

## 1. Continuous Integration (`.github/workflows/ci.yml`)

Setiap `push` ke `main` dan setiap `pull_request` menjalankan 4 gerbang kualitas (*Quality Gates*):

1. **Composer Validation & Install:** Memastikan `composer.json` & `composer.lock` valid pada PHP 8.3 dengan ekstensi `gd`, `zip`, `pdo_mysql`, `pdo_sqlite`.
2. **Code Style Gate (Laravel Pint):** Menjalankan `./vendor/bin/pint --test`. Pipeline gagal jika ada berkas PHP yang belum terformat rapi.
3. **Automated Test Suite (PHPUnit):** Menjalankan `php artisan test` menggunakan SQLite `:memory:` untuk seluruh Unit & Feature Tests (termasuk RBAC, kompresi gambar, dan ekspor PDF/Excel).
4. **Frontend Build Gate (Vite + Tailwind CSS v4):** Menjalankan `npm ci` dan `npm run build` pada Node.js 22 untuk memastikan bundle CSS/JS produksi sukses terkompilasi tanpa error.

---

## 2. Alur Branch & Commit

- Gunakan *Conventional Commits*: `feat:`, `fix:`, `docs:`, `test:`, `refactor:`, `chore:`.
- Sebelum membuka PR atau push ke `main`, jalankan verifikasi lokal:
  ```powershell
  ./vendor/bin/pint --test
  php artisan test
  npm run build
  ```

---

## 3. Checklist Deployment Produksi (CD)

### 3.1 Persiapan Server
- PHP **8.3+** dengan ekstensi aktif: `bcmath`, `ctype`, `fileinfo`, `gd`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- MySQL **8.0+** (atau MariaDB 10.6+) dengan database `hris_db` ber-charset `utf8mb4_unicode_ci`.
- Konfigurasi `php.ini` untuk mendukung upload foto kamera sebelum dikompresi server:
  ```ini
  upload_max_filesize = 12M
  post_max_size = 24M
  memory_limit = 256M
  ```

### 3.2 Variabel Lingkungan Produksi (`.env`)
```dotenv
APP_NAME="HRIS Dashboard"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://hris.perusahaan-anda.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hris_db
DB_USERNAME=hris_user
DB_PASSWORD=STRONG_SECRET_PASSWORD

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
FILESYSTEM_DISK=local
```

### 3.3 Langkah Deploy (Zero-Surprise Release)
```bash
git pull origin main
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
# Jalankan seeder master data (idempoten, aman dijalankan ulang)
php artisan db:seed --class=MasterDataSeeder --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 3.4 Keamanan & Backup Produksi
- Pastikan direktori `storage/app/private/` **tidak** berada di dalam document root (`public/`) dan memiliki backup terenkripsi harian (berisi Foto & Scan KTP karyawan).
- Ganti password akun Admin default hasil `AdminUserSeeder` segera setelah login pertama di produksi.
- Gunakan HTTPS wajib (TLS) di depan web server (Nginx / Apache / Caddy).
