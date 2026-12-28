# HRIS Dashboard — MD Context Index

Selamat datang di pusat dokumentasi (**Single Source of Truth**) proyek **HRIS Dashboard (`hris_dashboard`)**.  
Dokumen ini menjadi peta navigasi wajib bagi developer maupun AI coding agent sebelum mengubah kode, skema database, tampilan UI, atau pengujian.

---

## Ringkasan Proyek

| Atribut | Detail |
|---|---|
| **Nama Proyek** | HRIS Dashboard — Pendataan Karyawan (Tahap Awal) |
| **Stack Utama** | Laravel 13.49 · PHP 8.3 · MySQL (`hris_db`) · Blade + Alpine.js · Tailwind CSS v4 · Vite 8 |
| **Tema Visual** | Merah–Putih (`#C81E1E` Crimson Red · `#FFFFFF` Surface White · `#F8FAFC` Neutral Canvas) |
| **Role Pengguna** | `admin` (My Profile, User Management, Master Data Management) & `karyawan` (My Profile) |
| **Package Pendukung** | `intervention/image` (kompresi ≤ 2MB), `openspout/openspout` (Excel `.xlsx`), `dompdf/dompdf` (PDF), `laravel/boost` (AI guidelines) |

---

## Urutan Baca Wajib (Context Map)

Baca dokumen berikut sesuai kebutuhan tugas Anda:

1. **[PRD.md](./PRD.md)** — Visi produk, persona, ruang lingkup tahap awal, *non-goals*, *user flows*, dan *acceptance criteria*.
2. **[FEATURES.md](./FEATURES.md)** — Spesifikasi rinci seluruh fitur (Login, *My Profile* 6 section sesuai Excel, *User Management* + ekspor PDF/Excel, *Master Data Management* 7 tab).
3. **[ARCHITECTURE.md](./ARCHITECTURE.md)** — Pola arsitektur Laravel 13 (`Route → Middleware → Controller → FormRequest → Policy → Action/Service → Model`), struktur direktori, proteksi file privat, dan layanan ekspor.
4. **[DATABASE.md](./DATABASE.md)** — ERD Mermaid, skema 14 tabel MySQL, PHP Enums, aturan relasi (`cascade` vs `restrict`), dan daftar Seeder Master Karyawan.
5. **[DESIGN_SYSTEM.md](./DESIGN_SYSTEM.md)** — Palet Merah–Putih Tailwind CSS v4 (`@theme`), tipografi, katalog Blade UI Components (`x-ui.*`), dan panduan layout Login & Dashboard.
6. **[LARAVEL_BEST_PRACTICES.md](./LARAVEL_BEST_PRACTICES.md)** — Standar pengkodean Laravel 13, keamanan (RBAC, IDOR prevention, private uploads, MIME validation), pencegahan N+1, transaksi DB, dan Pint.
7. **[TESTING.md](./TESTING.md)** — Strategi PHPUnit 12, matriks uji RBAC, pengujian kompresi gambar, ekspor Excel/PDF, dan perintah eksekusi test.
8. **[CICD_GUIDE.md](./CICD_GUIDE.md)** — Pipeline GitHub Actions (`.github/workflows/ci.yml`), quality gates, dan checklist deployment ke produksi.

---

## Ekosistem Agent Skills & Rules

Proyek ini menggunakan pendekatan **progressive disclosure** agar AI agent selalu mengikuti standar proyek tanpa memenuhi jendela konteks:

- **`AGENTS.md`** (root) — Panduan resmi Laravel 13 yang disinkronkan oleh `laravel/boost`.
- **`.agents/skills/`** (Workspace Skills):
  - **Custom HRIS Skills:**
    - `hris-domain` — Peta domain HRIS 6 section profil, 7 master data, aturan kondisional & kelengkapan profil.
    - `hris-merah-putih-ui` — Panduan komponen Blade, Alpine.js, dan token desain Merah–Putih.
    - `hris-file-compression` — Standar kompresi upload Foto/KTP ≤ 2MB & penyimpanan privat ber-Policy.
    - `hris-rbac-testing` — Checklist wajib pengujian PHPUnit RBAC, IDOR, dan Laravel Pint.
  - **Open-Source Skills:**
    - **Laravel Boost Official Skills:** `laravel-best-practices`, `tailwindcss-development`, `testing-best-practices`, `infer-conventions`, `deploying-to-cloud`.
    - `frontend-design` (`anthropics/skills`) — Prinsip desain antarmuka modern dan terarah.
    - `tailwind-design-system` (`wshobson/agents`) — Best practice Tailwind CSS v4 `@theme` & token desain.

---

## Konvensi Singkat

- **Bahasa UI & Validasi:** Bahasa Indonesia (menyesuaikan template Excel `Data Karyawan` & `Master Karyawan`).
- **Bahasa Kode & Skema DB:** Bahasa Inggris (`snake_case` tabel/kolom, `PascalCase` class, `camelCase` method/variable), dengan `declare(strict_types=1);` pada setiap file PHP baru.
- **Perintah Verifikasi Sebelum Commit:**
  ```powershell
  ./vendor/bin/pint --test
  php artisan test
  npm run build
  ```
