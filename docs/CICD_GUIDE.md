# Panduan CI/CD & Docker Deployment (AWS Lightsail VPS) — HRIS Dashboard

Dokumen ini menjelaskan arsitektur **Docker Build Best Practices** (single HTTP container tanpa container Nginx terpisah) dan alur **GitHub Actions CI/CD 2 Environment (`dev` & `main`)** ke **AWS Lightsail Instance (VPS/Linux)** yang menggunakan **Nginx host**.

---

## 1. Arsitektur Deployment di AWS Lightsail VPS

```mermaid
flowchart LR
    Client["Browser HTTPS"] --> Nginx["Nginx Host (AWS Lightsail VPS)\nTLS Termination + client_max_body_size 15M"]
    Nginx -- "dev domain → 127.0.0.1:8008" --> DevApp["Docker Container: hris-dashboard-dev\n(compose.yaml · Port 8080 · non-root www-data)"]
    Nginx -- "prod domain → 127.0.0.1:8009" --> ProdApp["Docker Container: hris-dashboard-prod\n(compose.prod.yaml · Port 8080 · non-root www-data)"]
    DevApp --> DevVol["Bind Mount ./storage\n(Foto, KTP, KK Privat)"]
    DevApp --> DevDB["PostgreSQL 16 Container\n(hris-dashboard-dev-db · Volume dev_pgdata)"]
    ProdApp --> ProdVol["Docker Volume: prod_storage\n(Foto, KTP, KK Privat Persisten)"]
    ProdApp --> ProdDB["PostgreSQL 16 Container\n(hris-dashboard-prod-db · Volume prod_pgdata)"]
```

| Environment | Branch Git | GitHub Environment | Direktori VPS Default (`vars.DEPLOY_PATH`) | Compose File | Port Loopback | Penyimpanan Upload (`storage/`) |
|---|---|---|---|---|---|---|
| **Development** | `dev` | `dev` | `/var/www/hris-dashboard-dev` | `compose.yaml` | `127.0.0.1:8008` | Bind mount `./storage` |
| **Production** | `main` | `production` | `/var/www/hris-dashboard-prod` | `compose.prod.yaml` | `127.0.0.1:8009` | Docker named volume `prod_storage` |

> **Catatan Keamanan Port:** Kedua container di-bind khusus ke `127.0.0.1` sehingga tidak terekspos langsung ke internet — seluruh trafik publik wajib lewat Nginx host (HTTPS).

---

## 2. Penerapan Docker Build Best Practices

Merujuk pada [Docker Official Build Best Practices](https://docs.docker.com/build/building/best-practices/):

1. **Multi-Stage Build ([Dockerfile](../Dockerfile)):**
   - Stage 1 (`composer_deps`, `composer:2.8`): install dependensi PHP `--no-dev` + authoritative autoloader dengan BuildKit cache mount.
   - Stage 2 (`frontend_build`, `node:22-alpine`): kompilasi aset produksi Vite 8 + Tailwind CSS v4 + Alpine.js (`npm ci && npm run build`).
   - Stage 3 (`runtime`, `php:8.3-apache-bookworm`): hanya menyalin aplikasi, `vendor/`, dan `public/build/`. Tidak ada Composer, Node.js, `dev` packages, atau compiler headers (`*-dev`) di final image.
2. **`.dockerignore` Ketat ([.dockerignore](../.dockerignore)):** Mengecualikan `.env`, `.git`, `vendor/`, `node_modules/`, `tests/`, `docs/`, `.agents/`, dan file storage lokal agar build context kecil dan tidak pernah membocorkan secret ke layer image.
3. **Layer Caching Optimal:** `composer.json`/`composer.lock` dan `package.json`/`package-lock.json` disalin lebih dulu sebelum source code.
4. **Non-Root Container & Unprivileged Port:** Container berjalan sebagai user `www-data` pada port `8080` (tanpa root port 80) dengan `security_opt: [no-new-privileges:true]` dan `init: true`.
5. **Upload & Kompresi Foto/KTP Aman:** [docker/php/hris.ini](../docker/php/hris.ini) menyetel `upload_max_filesize = 12M`, `post_max_size = 24M`, `memory_limit = 256M`, `expose_php = Off`, dan OPcache tuning.
6. **Healthcheck & Graceful Shutdown:** `HEALTHCHECK` memantau endpoint Laravel `/up`; [docker/entrypoint.sh](../docker/entrypoint.sh) menyiapkan struktur subdirektori `storage/` untuk volume baru lalu menjalankan `exec apache2-foreground`.
7. **Reverse Proxy Trust:** `bootstrap/app.php` mengaktifkan `$middleware->trustProxies(at: '*')` agar header `X-Forwarded-Proto: https` dari Nginx host dikenali Laravel.

---

## 3. GitHub Actions Workflows

### 3.1 Continuous Integration ([.github/workflows/ci.yml](../.github/workflows/ci.yml))
Berjalan otomatis pada `push` dan `pull_request` ke branch `dev` dan `main`:
1. `laravel-tests`: `composer validate --strict`, `./vendor/bin/pint --test`, `php artisan test`, dan `npm ci && npm run build`.
2. `docker-build-check`: memverifikasi multi-stage `Dockerfile` dapat di-build tanpa error menggunakan Docker Buildx + GHA cache (`push: false`).

### 3.2 Continuous Deployment ([.github/workflows/cd.yml](../.github/workflows/cd.yml))
Berjalan otomatis saat `push` ke `dev` (deploy ke `dev`) atau `main` (deploy ke `production`), serta mendukung `workflow_dispatch` manual:
1. Menjalankan job `verify` (Pint + PHPUnit) terlebih dahulu.
2. Melakukan SSH ke VPS Lightsail (tanpa GHCR / Docker Registry):
   - `git fetch` & `git pull --ff-only` pada branch target.
   - `DOCKER_BUILDKIT=1 COMPOSE_DOCKER_CLI_BUILD=1 docker compose -f <compose-file> up -d --build --remove-orphans`.
   - `php artisan migrate --force` & `php artisan db:seed --class=MasterDataSeeder --force` (dan `php artisan optimize` di production).
   - Verifikasi `curl -fsS http://127.0.0.1:<port>/up` hingga sehat, lalu `docker image prune -f`.

### 3.3 Konfigurasi GitHub Environments (`dev` & `production`)
Di GitHub Repository → **Settings → Environments**, buat 2 environment: `dev` dan `production` (disarankan aktifkan *Required reviewers* pada `production`).

| Jenis | Nama | Wajib | Contoh Nilai |
|---|---|---|---|
| **Secret** | `VPS_HOST` | Ya | IP publik / hostname AWS Lightsail |
| **Secret** | `VPS_USER` | Ya | `ubuntu` |
| **Secret** | `VPS_SSH_KEY` | Ya | Private SSH key untuk deploy |
| **Secret** | `VPS_PORT` | Opsional | `22` |
| **Variable** | `DEPLOY_PATH` | Opsional | `/var/www/hris-dashboard-dev` (dev) / `/var/www/hris-dashboard-prod` (prod) |
| **Variable** | `APP_PORT` | Opsional | `8008` (dev) / `8009` (prod) |

---

## 4. Setup Awal VPS AWS Lightsail

### 4.1 Clone & Siapkan `.env` per Environment
```bash
# Development
sudo mkdir -p /var/www/hris-dashboard-dev && sudo chown $USER:$USER /var/www/hris-dashboard-dev
git clone -b dev <REPO_URL> /var/www/hris-dashboard-dev
cp /var/www/hris-dashboard-dev/.env.example /var/www/hris-dashboard-dev/.env
# Pastikan bind mount ./storage dapat ditulisi user www-data (UID 33) di dalam container
sudo chown -R 33:33 /var/www/hris-dashboard-dev/storage
# Sesuaikan DB_HOST (pakai host.docker.internal jika MySQL di host VPS), APP_URL, APP_KEY

# Production
sudo mkdir -p /var/www/hris-dashboard-prod && sudo chown $USER:$USER /var/www/hris-dashboard-prod
git clone -b main <REPO_URL> /var/www/hris-dashboard-prod
cp /var/www/hris-dashboard-prod/.env.example /var/www/hris-dashboard-prod/.env
```

> **Tip Database PostgreSQL:** Kedua file compose sudah menyertakan container `db` (`postgres:16-alpine`) dengan healthcheck `pg_isready` dan volume persisten (`dev_pgdata` / `prod_pgdata`). Cukup set `DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env` — tidak perlu instalasi MySQL/PostgreSQL di host VPS.

### 4.2 Contoh Konfigurasi Nginx Host (AWS Lightsail)
Buat server block terpisah di `/etc/nginx/sites-available/` untuk domain dev (`8008`) dan prod (`8009`):

```nginx
server {
    listen 80;
    server_name hris-dev.perusahaan-anda.com; # ganti untuk prod: hris.perusahaan-anda.com

    # Wajib >= 12M agar upload Foto & Scan KTP (max 10MB sebelum kompresi server) tidak ditolak Nginx (413)
    client_max_body_size 15M;

    location / {
        proxy_pass http://127.0.0.1:8008; # ganti ke 8009 untuk production
        proxy_http_version 1.1;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_read_timeout 60s;
    }
}
```
Aktifkan SSL HTTPS menggunakan Certbot (`sudo certbot --nginx -d hris.perusahaan-anda.com`).

---

## 5. Backup Storage Persisten Produksi (`prod_storage`)

Seluruh Foto Profil & Scan KTP karyawan tersimpan di volume Docker `hris_dashboard_prod_storage` (`/var/www/html/storage/app/private`). Backup rutin dapat dijadwalkan via cron di VPS:

```bash
docker run --rm \
  -v hris_dashboard_prod_storage:/source:ro \
  -v /var/backups/hris:/backup \
  alpine tar czf /backup/hris-storage-$(date +%F).tar.gz -C /source app/private
```
