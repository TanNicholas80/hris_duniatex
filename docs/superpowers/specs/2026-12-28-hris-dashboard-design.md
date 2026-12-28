# Design Document — HRIS Dashboard (Pendataan Karyawan) & MD Context / Skills Pack

**Tanggal:** 2026-12-28  
**Proyek:** `hris_dashboard` (`c:\Percodingan\hris_dashboard`)  
**Stack:** Laravel 13.49 · PHP 8.3 · MySQL (`hris_db`) · Blade + Alpine.js · Tailwind CSS v4 · Vite 8  
**Status:** Draft (menunggu builder check & persetujuan user)

---

## 1. Intent & Latar Belakang

Tahap awal proyek **HRIS Dashboard** bertujuan menggantikan formulir pendataan karyawan berbasis Excel (`Data Karyawan`) menjadi aplikasi web internal yang rapi, aman, dan terpusat.

Bersamaan dengan pembangunan aplikasinya, proyek ini juga menyiapkan **paket dokumentasi MD Context & Agent Skills** lengkap mengikuti *Laravel Best Practices* sehingga setiap iterasi lanjutan—baik oleh developer maupun AI agent—memiliki sumber kebenaran (*single source of truth*) yang konsisten.

---

## 2. Goals, Non-Goals, dan Anti-Goals

### Goals
1. **Paket Dokumentasi Context & Skills Lengkap**: Menyediakan `docs/INDEX.md`, `PRD.md`, `FEATURES.md`, `ARCHITECTURE.md`, `DATABASE.md`, `DESIGN_SYSTEM.md`, `LARAVEL_BEST_PRACTICES.md`, `TESTING.md`, `CICD_GUIDE.md`, plus ekosistem Skills (`laravel/boost` + open-source skills + custom skills di `.agents/skills/`).
2. **Autentikasi & RBAC Ketat (2 Role)**: Halaman Login bertema **Merah–Putih** dengan 2 role (`admin`, `karyawan`). Akun dibuat oleh Admin melalui User Management (tanpa halaman self-register publik).
3. **Pendataan Profil Lengkap Sesuai Excel (6 Section)**: Menu **My Profile** mencakup 6 section sesuai template Excel terbaru: (1) Identitas Diri + kompresi Foto & KTP ≤ 2MB, (2) Susunan Keluarga, (3) Pendidikan & Ketrampilan/Kursus/Bahasa, (4) Riwayat Pekerjaan, (5) Kegiatan Lain (Organisasi), dan (6) Keterangan Lain (Kesehatan & Berat Badan), dengan kemudahan simpan bertahap per section.
4. **Kontrol Penuh Admin**: Admin dapat mengelola akun user, melihat detail, mengedit, dan mengekspor (**Excel `.xlsx` & PDF**) data profil karyawan dari menu **User Management**, serta mengelola **Master Data Karyawan** (Jenis Kelamin, Agama, Kewarganegaraan + Negara WNA, Suku Bangsa, Status, Pendidikan).
5. **Kualitas Kode & Pengujian**: Mengikuti best practice Laravel 13, terformat Laravel Pint, serta dilengkapi PHPUnit Feature & Unit Tests untuk seluruh alur kritis.

### Non-Goals (Di Luar Tahap Awal)
- Struktur organisasi perusahaan (Departemen, Divisi, Jabatan, Cabang).
- Modul HR lanjutan: Absensi, Payroll, Pengajuan Cuti, Performance Review, Recruitment.
- Approval workflow (persetujuan perubahan data profil oleh HR/Admin).
- Self-registration publik, SSO/OAuth, atau integrasi notifikasi email/WhatsApp.
- Multi-tenancy / multi-perusahaan.

### Anti-Goals (Kegagalan Meski Secara Teknis Berjalan)
- **Kebocoran PII (Foto/Scan KTP):** File KTP atau Foto ditaruh di `public/storage` sehingga bisa ditebak/diakses langsung tanpa login & otorisasi.
- **Form Raksasa Tanpa Simpan Bertahap:** Karyawan kehilangan seluruh isian jika belum melengkapi keempat section sekaligus.
- **Fat Controllers & Duplikasi Form:** Logika bisnis menumpuk di Controller atau form *My Profile* diduplikasi terpisah antara Karyawan dan Admin.
- **Dokumentasi Basi:** File MD di `docs/` atau `.agents/skills/` tidak sesuai dengan skema tabel, route, atau arsitektur aplikasi yang benar-benar dibangun.

---

## 3. Constraints & Lingkungan Eksisting

- **Runtime:** PHP 8.3.16 (ekstensi `gd`, `pdo_mysql`, `zip` terverifikasi aktif), Composer 2.8.9.
- **Framework:** Laravel 13.49 (`laravel/laravel v13.11.0`), Tailwind CSS v4 (`@tailwindcss/vite`), Vite 8, PHPUnit 12.5, Laravel Pint 1.33.
- **Database:** MySQL lokal (`DB_DATABASE=hris_db`, `127.0.0.1:3306`, user `root` sesuai `.env`).
- **Git:** Repositori Git belum diinisialisasi di folder proyek; perlu `git init` agar CI/CD & history rapi.
- **Upload & Kompresi:** Foto Profil & Scan KTP wajib otomatis dikompresi di server hingga ukuran hasil simpan **≤ 2 MB** (menerima file input hingga 10 MB agar foto kamera modern tidak langsung ditolak sebelum dikompresi).
- **Kompatibilitas Laravel 13:** Package pihak ketiga dipilih yang ringan dan mendukung PHP 8.3 / Laravel 13:
  - Kompresi gambar: `intervention/image` v3 (driver `gd`, framework-agnostic).
  - Ekspor Excel (`.xlsx`): `openspout/openspout` (ringan, hemat memori, framework-agnostic).
  - Ekspor PDF: `barryvdh/laravel-dompdf` (atau `dompdf/dompdf` langsung jika constraint Laravel 13 belum dirilis).
  - Agent Guidelines: `laravel/boost` (`--dev`, sesuai `AGENTS.md` bawaan Laravel 13).

---

## 4. Approaches Considered

| Opsi | Ringkasan | Trade-off |
|---|---|---|
| **Opsi A: Blade Components + Alpine.js + Tailwind v4 *(Dipilih)*** | Laravel 13 monolith standar (`Controller → FormRequest → Action/Service → Policy → Model`), Blade components reusable untuk UI Merah–Putih, Alpine.js untuk tab/baris dinamis/modal. | Paling ringan, 100% kompatibel Laravel 13, sangat cocok dengan best practice Laravel & PHPUnit standar. Trade-off: navigasi antar menu full-page reload. |
| **Opsi B: Livewire + Tailwind v4** | Komponen reactive full-stack PHP tanpa tulis JS manual. | Form dinamis & filter sangat mulus, tetapi menambah abstraksi lifecycle, risiko kompatibilitas versi pada Laravel 13, dan testing lebih berat. |
| **Opsi C: Inertia.js + React/Vue + Tailwind v4** | Backend Laravel dengan frontend SPA React/Vue. | UX paling interaktif untuk aplikasi sangat besar, tetapi overhead setup, dual-ecosystem, dan maintenance terlalu berat untuk tahap awal. |

**Keputusan User:** **Opsi A (Blade + Alpine.js + Tailwind v4)**.

---

## 5. Arsitektur Deliverable 1 — MD Context & Skills Pack

### 5.1 Struktur Dokumentasi (`docs/`)
Seluruh dokumen proyek ditempatkan di `docs/` dengan `docs/INDEX.md` sebagai pintu masuk utama:

| File | Isi Utama |
|---|---|
| `docs/INDEX.md` | Peta navigasi dokumentasi, urutan baca wajib bagi developer/AI agent, ringkasan stack, dan konvensi proyek. |
| `docs/PRD.md` | Visi produk, target user (Admin & Karyawan), ruang lingkup tahap awal, user flows, non-functional requirements, dan acceptance criteria. |
| `docs/FEATURES.md` | Spesifikasi rinci tiap fitur: Login, Dashboard Layout, My Profile (6 section lengkap per field Excel + kompresi 2MB + conditional fields), User Management (CRUD + View/Edit/Export Excel & PDF), dan Master Data Management (6 master utama + Negara WNA). |
| `docs/ARCHITECTURE.md` | Pola layer (`Route → Middleware → Controller → FormRequest → Policy → Action/Service → Model`), struktur direktori, strategi private file storage untuk Foto & KTP, strategi ekspor Excel & PDF. |
| `docs/DATABASE.md` | ERD Mermaid, definisi tabel MySQL lengkap (kolom, tipe, nullable, index, foreign key cascade/restrict), daftar PHP Enums, dan data Seeder awal. |
| `docs/DESIGN_SYSTEM.md` | Tema **Merah–Putih**, token Tailwind CSS v4 (`@theme`), palet warna (Primary Red, Surface White, Neutral Slate, Semantic Success/Warning/Danger), tipografi, spacing, spesifikasi komponen Blade (`x-ui.*`), dan wireframe teks Login & Dashboard. |
| `docs/LARAVEL_BEST_PRACTICES.md` | Panduan Laravel 13: strict types, FormRequest, Policy/RBAC, pencegahan IDOR & N+1 (`Model::shouldBeStrict()`), keamanan upload file & MIME sniffing, Pint formatting, transaksi DB. |
| `docs/TESTING.md` | Strategi testing PHPUnit 12: matriks uji RBAC Admin vs Karyawan, uji simpan tiap section My Profile, uji kompresi gambar ≤ 2MB, uji proteksi private file, uji ekspor Excel/PDF, dan perintah eksekusi. |
| `docs/CICD_GUIDE.md` | Pipeline GitHub Actions (`.github/workflows/ci.yml`: Composer validate, Laravel Pint check, PHPUnit test, Vite build) serta checklist deployment ke server produksi. |

### 5.2 Strategi Skills (Open-Source + Custom)
Mengikuti struktur discovery Antigravity (`.agents/skills/<skill-name>/SKILL.md`) dan `AGENTS.md`:

1. **Open-Source Skills & Guidelines:**
   - **`laravel/boost`** (`composer require laravel/boost --dev && php artisan boost:install`) — memperbarui `AGENTS.md` dengan panduan resmi Laravel 13 yang sinkron dengan package terpasang.
   - **`frontend-design`** (dari `anthropics/skills`, dipasang ke `.agents/skills/frontend-design/`) — standar estetika UI modern agar dashboard Merah–Putih bersih, tajam, dan tidak generik.
   - **`tailwind-design-system`** (dari `wshobson/agents`, dipasang ke `.agents/skills/tailwind-design-system/`) — best practice Tailwind CSS v4 (`@theme`, semantic tokens, aksesibilitas, component variants).
2. **Custom Project Skills (`.agents/skills/`):**
   - `hris-domain/SKILL.md` — peta domain HRIS, relasi 4 section `My Profile`, pemisahan Master Data dinamis vs PHP Enum baku, dan aturan integritas data.
   - `hris-merah-putih-ui/SKILL.md` — panduan implementasi Blade components & Alpine.js sesuai `docs/DESIGN_SYSTEM.md`.
   - `hris-file-compression/SKILL.md` — prosedur standar validasi upload Foto & KTP, kompresi otomatis ≤ 2MB via GD/Intervention, dan penyajian file privat ber-Policy.
   - `hris-rbac-testing/SKILL.md` — checklist wajib penulisan PHPUnit Feature Tests untuk RBAC (`admin` vs `karyawan`), IDOR check, dan verifikasi Pint sebelum selesai.

---

## 6. Arsitektur Deliverable 2 — Aplikasi HRIS Dashboard

### 6.1 Autentikasi, Role & Akses Menu
- **Halaman Login (`/login`)**:
  - Layout split-screen (desktop) / centered card (mobile) bertema Merah–Putih: panel branding Merah Crimson dengan aksen halus + form login bersih di permukaan Putih.
  - Field: Email, Password (dengan toggle show/hide), Remember Me.
  - Rate limiting login (5 percobaan/menit per email+IP).
  - User dengan `is_active = false` ditolak login dengan pesan jelas dan otomatis di-logout jika dinonaktifkan saat sesi masih berjalan (via middleware `EnsureUserIsActive`).
  - Tidak ada route `/register` publik.
- **Role (`App\Enums\UserRole`)**: `admin` dan `karyawan`.
- **Sidebar Navigasi**:
  - **Karyawan**: `My Profile`
  - **Admin**: `My Profile`, `User Management`, `Master Data Management`
  - Header atas menampilkan nama user, badge role, avatar foto profil (jika ada), dan tombol Logout.
- **Redirect Pasca-Login:**
  - `karyawan` → `/profile` (*My Profile*)
  - `admin` → `/users` (*User Management*, dilengkapi kartu ringkasan statistik: Total User, Profil Lengkap, Profil Belum Lengkap, Akun Nonaktif)
- **Ubah Password Mandiri *(Keputusan Builder)*:**
  - Karena akun dibuat Admin dengan password awal, setiap user yang login (`admin` maupun `karyawan`) memiliki menu/modal **"Ubah Password"** (verifikasi `current_password` + `password` baru min 8 karakter + konfirmasi). Tidak memaksa ganti password saat login pertama agar alur v1 tetap ringan.

### 6.2 Fitur 1 — My Profile (Shared antara Karyawan & Admin)
Form *My Profile* memakai komponen Blade & Action yang sama untuk `/profile` (milik sendiri) maupun `/users/{user}/profile/edit` (Admin mengedit karyawan), dilindungi oleh `EmployeeProfilePolicy`.

Navigasi form menggunakan **6 Tab/Section** (disimpan per section agar karyawan tidak perlu mengisi semuanya sekaligus, dengan indikator status terisi per tab):

1. **Section 1: Identitas Diri** (`employee_profiles` — relasi `1:1` dengan `users`)
   - `photo_path`: Upload Foto (JPG/PNG/WEBP, input max 10MB → dikompresi server ke **≤ 2MB**, max lebar 1200px, disimpan di disk `local` pada `private/employees/{user_id}/photo.jpg`).
   - `full_name` (text, required) — disinkronkan juga ke `users.name` saat disimpan agar tampilan header & tabel konsisten.
   - `ktp_number` (string 16 digit numerik, unique nullable saat draft, required saat simpan Identitas Diri).
   - `ktp_path`: Upload Scan/Foto KTP (JPG/PNG/WEBP, input max 10MB → dikompresi server ke **≤ 2MB**, max lebar 1600px, disimpan di disk `local` pada `private/employees/{user_id}/ktp.jpg`).
   - `birth_place` (text), `birth_date` (date).
   - `domicile_address` (textarea).
   - `phone_number` (string digit telepon, bukan integer agar angka `0` di depan tidak hilang!), `home_phone` (string digit telepon, nullable).
   - **Kontak Darurat (Keluarga):** `emergency_contact_name` (text), `emergency_contact_phone` (string digit telepon), `emergency_contact_relation` (text).
   - `gender_id` (select — FK `master_genders`: Laki-Laki, Perempuan).
   - `religion_id` (select — FK `master_religions`: Islam, Kristen, Katholik, Hindu, Buddha, Konghucu, Lainnya) + **Kondisional:** jika memilih *Lainnya* (`requires_custom_text = true`), tampilkan input free text `religion_other` (wajib diisi saat opsi Lainnya dipilih).
   - `nationality_id` (select — FK `master_nationalities`: WNI, WNA) + **Kondisional:** jika memilih *WNA* (`requires_country = true`), tampilkan dropdown pencarian **Negara Asal** (`country_id` FK → `master_countries`, 240 negara sesuai Sheet `Master Karyawan`, wajib dipilih saat WNA).
   - `ethnicity_id` (select searchable — FK `master_ethnicities`, ~75 suku bangsa Indonesia sesuai Sheet `Master Karyawan`).
   - `child_order` (unsigned tiny integer, "Anak Nomor").
   - `marital_status_id` (select — FK `master_marital_statuses`: Belum Menikah, Menikah, Cerai Hidup, Cerai Mati).
   - `marriage_date` (date, nullable — sesuai Excel `Tahun Menikah: date`; selalu aktif sebagai field opsional dengan teks bantu *"Opsional — isi jika sudah/pernah menikah"*).
   - **Aturan Simpan Section 1 *(Keputusan Builder)*:** Seluruh kolom profil di DB bersifat `nullable` sehingga akun bisa dibuat Admin terlebih dahulu. Saat menyimpan Section 1, data teks identitas inti wajib valid, sedangkan unggah Foto & Scan KTP boleh menyusul (tidak memblokir simpan teks agar user tidak kehilangan isian), namun status **"Profil Lengkap"** baru aktif jika Foto & KTP sudah terunggah.

2. **Section 2: Susunan Keluarga** (`employee_family_members` — relasi `1:N` dengan `users`)
   - Dikelompokkan di UI menjadi 2 sub-bagian sesuai Excel:
     - **Keluarga Asal:** Ayah, Ibu, Saudara 1..N (tombol "+ Tambah Saudara").
     - **Keluarga Inti:** Istri/Suami, Anak 1..N (tombol "+ Tambah Anak").
   - Field per baris:
     - `family_group` (`asal`/`inti`), `relation` (`ayah`, `ibu`, `saudara`, `pasangan`, `anak`), `sequence` (urutan)
     - `name`: **free text, auto CAPS LOCK** (otomatis huruf besar di input UI via CSS/Alpine + dinormalisasi `mb_strtoupper()` di server)
     - `gender_id`: select FK → `master_genders` (Master Jenis Kelamin)
     - `age`: unsigned tinyint (number)
     - `education_level_id`: select FK → `master_education_levels` (Master Pendidikan)
     - `occupation`: text (Pekerjaan)
     - `marital_status`: `Enum: M / BM` (Menikah / Belum Menikah)
   - Penyimpanan memakai transaksi DB (*replace-sync* daftar anggota keluarga karyawan) sehingga tambah/ubah/hapus baris bersih dan atomik.

3. **Section 3: Pendidikan & Ketrampilan** (3 sub-tabel `1:N` dengan `users`)
   - **3A. Pendidikan Formal (`employee_educations`)**:
     - Preset baris jenjang sesuai Excel (`SD`, `SMP`, `SLTA`, `AKADEMI`, `UNIVERSITAS`, `PASCA SARJANA` — `Enum: EducationLevel`) dan fleksibel jika ada entri kosong (baris dengan nama sekolah kosong tidak wajib disimpan).
     - Field: `level` (Enum), `school_name`, `major` (nullable untuk SD/SMP), `gpa` (decimal 4,2 / string nilai nullable), `start_year` (smallint), `end_year` (smallint).
   - **3B. Kursus / Penataran (`employee_courses`)** — dynamic rows:
     - Field: `course_name` (Jenis Kursus/Penataran), `year` (smallint), `duration` (Lama Kursus, text mis. "3 Bulan"), `certificate_status` (`Enum: berijazah / tidak`), `funded_by` (Dibiayai Oleh, text).
   - **3C. Bahasa yang Dikuasai (`employee_languages`)** — dynamic rows, dikelompokkan 2 sub-bagian (`daerah` & `asing`):
     - Field: `type` (`Enum: daerah / asing`), `language_name`, `proficiency` (`Enum: aktif / pasif`).

4. **Section 4: Riwayat Pekerjaan / Pengalaman** (`employee_work_histories` — relasi `1:N` dengan `users`)
   - Dynamic card blocks (tidak dibatasi hanya 4 seperti Excel; tombol "+ Tambah Pengalaman Kerja"):
     - Field: `start_year` (smallint / tahun dari), `end_year` (smallint nullable / tahun sampai — kosong berarti "Sekarang"), `company_name_address` (textarea, Nama & Alamat Perusahaan), `position` (Jabatan), `salary_and_benefits` (text, Gaji & Tunjangan yang Diterima), `reason_for_leaving` (textarea, Alasan Berhenti).

5. **Section 5: Kegiatan Lain (Organisasi)** (`employee_organizations` — relasi `1:N` dengan `users`)
   - Subjudul sesuai Excel: *Organisasi Politik – Sosial – Olah Raga – Kesenian – Kerohanian yang Diikuti*.
   - Dynamic rows (tombol "+ Tambah Organisasi"):
     - Field: `organization_name` (Nama Organisasi, text), `type` (Jenis Organisasi — opsi saran/select atau text: Politik, Sosial, Olah Raga, Kesenian, Kerohanian, Lainnya), `year` (Tahun, smallint), `position` (Jabatan, text), `is_active` (Masih Aktif / Tidak — boolean / radio).

6. **Section 6: Keterangan Lain** (disimpan pada `employee_profiles` — relasi `1:1` dengan `users`)
   - `weight_kg`: Berat Badan (KG) — decimal/numeric (5,1), nullable.
   - `is_smoker`: Apakah Anda merokok? — radio `Tidak` / `Iya` (boolean nullable).
   - `has_vision_impairment`: Apakah Anda memiliki gangguan penglihatan? — radio `Tidak` / `Iya` (boolean nullable) + **Kondisional:** jika `Iya`, tampilkan input `vision_impairment_detail` (text, placeholder *"Contoh: Minus kiri 1.5, silinder kanan 0.5 / Plus / Lainnya..."*, wajib diisi jika `Iya`).
   - `has_severe_illness`: Pernahkah Anda menderita sakit berat sampai dirawat di rumah sakit / menderita sakit yang lama sembuh? — radio `Tidak` / `Iya` (boolean nullable) + **Kondisional:** jika `Iya`, tampilkan textarea `severe_illness_detail` (keterangan jenis penyakit & tahun/lama perawatan, wajib diisi jika `Iya`).

> **Aturan & Persistensi Kelengkapan Profil *(Keputusan Builder)*:**  
> Disimpan sebagai kolom terhitung pada `employee_profiles` (`profile_completion_percentage` `unsignedTinyInteger` 0–100 dan `is_profile_complete` `boolean`), diperbarui otomatis di dalam setiap Action penyimpanan profil agar filter & kartu KPI di `/users` cepat dan akurat:
> - **Identitas Diri lengkap** (field inti terisi + conditional `religion_other`/`country_id` jika relevan + `photo_path` + `ktp_path` terunggah): **55%**
> - **Susunan Keluarga** (minimal 1 anggota keluarga tercatat): **15%**
> - **Pendidikan Formal** (minimal 1 jenjang pendidikan tercatat): **15%**
> - **Keterangan Lain** (Berat Badan & 3 pertanyaan kesehatan terisi): **15%**
> - **Kursus, Bahasa, Keluarga Inti, Riwayat Pekerjaan (Section 4), dan Kegiatan Lain/Organisasi (Section 5)** bersifat **opsional** untuk status *Profil Lengkap* (tidak menghukum *fresh graduate* atau karyawan yang belum pernah ikut organisasi).
> - `is_profile_complete = true` apabila skor kelengkapan mencapai **100%**.

### 6.3 Fitur 2 — User Management (Admin Only)
- **Daftar User (`/users`)**:
  - Ringkasan 4 KPI cards mencakup **seluruh user terdaftar** (`admin` + `karyawan`, karena Admin juga memiliki profil karyawan di *My Profile*): **Total User**, **Profil Lengkap**, **Belum Lengkap**, **Akun Nonaktif**.
  - Filter & pencarian: search nama/email/No KTP, filter Role (`admin`/`karyawan`), filter Status Aktif, filter Kelengkapan Profil.
  - Aksi per baris: **Detail Profil**, **Edit Profil**, **Edit Akun**, **Ekspor PDF**, **Ekspor Excel (Individu)**, **Toggle Aktif/Nonaktif**, **Hapus**.
  - **Semantik Nonaktif vs Hapus *(Keputusan Builder)*:**
    - **Toggle Aktif/Nonaktif (`is_active`)** digunakan untuk karyawan resign/nonaktif sehingga data historis & file tetap tersimpan aman namun user tidak bisa login.
    - **Hapus** melakukan **Hard Delete** dengan modal konfirmasi eksplisit (menghapus baris relasi via `cascadeOnDelete` serta menghapus direktori file privat `storage/app/private/employees/{user_id}/`), cocok untuk membersihkan akun salah input tanpa masalah bentrok `UNIQUE` pada email/KTP. Sistem mencegah Admin menghapus/menonaktifkan dirinya sendiri atau menghapus satu-satunya Admin aktif.
  - Tombol header: **+ Tambah User** dan **Ekspor Excel (Rekap)** yang **mengikuti filter aktif** pada tabel `/users` (default tanpa filter = mengekspor seluruh user; jika difilter Role = Karyawan atau Profil Lengkap, maka mengekspor irisan tersebut).
- **CRUD Akun**:
  - Tambah User: Nama, Email (unique), Password (min 8 karakter + konfirmasi), Role (`admin`/`karyawan`), Status Aktif.
  - Edit Akun: Nama, Email, Role, Status Aktif, serta opsional Reset Password (kosongkan jika tidak diubah).
- **Lihat Detail Profil (`/users/{user}/profile`)**:
  - Tampilan read-only rapi dalam 6 section card, preview Foto Profil, preview/modal Scan KTP (melalui route privat terotorisasi), tombol **Edit Profil**, **Unduh PDF**, dan **Unduh Excel**.
- **Edit Profil Karyawan (`/users/{user}/profile/edit`)**:
  - Menggunakan view/partial & Action yang sama dengan *My Profile*.
- **Ekspor Data**:
  - **PDF per Karyawan (`/users/{user}/export/pdf`)**: Dokumen CV/Biodata HRIS formal 6 section dengan header Merah–Putih, menampilkan foto profil (base64 embed dari private storage agar DomPDF aman tanpa ekspos URL publik), Identitas Diri (termasuk Agama Lainnya / Negara WNA jika ada), tabel Susunan Keluarga, Pendidikan/Kursus/Bahasa, Riwayat Pekerjaan, Kegiatan Lain (Organisasi), dan Keterangan Lain.
  - **Excel Individu (`/users/{user}/export/excel`)**: File `.xlsx` multi-sheet rapi (`Identitas & Keterangan`, `Susunan Keluarga`, `Pendidikan`, `Kursus`, `Bahasa`, `Riwayat Pekerjaan`, `Kegiatan Lain`).
  - **Excel Rekap Semua Karyawan (`/users/export/excel`)**: File `.xlsx` multi-sheet berisi seluruh user sesuai filter aktif (Sheet 1 `Identitas & Keterangan` dengan 1 baris per karyawan, diikuti sheet relasional `Susunan Keluarga`, `Pendidikan`, `Kursus`, `Bahasa`, `Riwayat Pekerjaan`, `Kegiatan Lain` yang merujuk ke Nama & No KTP karyawan).

### 6.4 Fitur 3 — Master Data Management (Admin Only)
Satu halaman/modul terpadu `/master-data/{type}` dengan tab navigasi untuk **6 Master Data Karyawan utama** (plus tab **Negara WNA** sebagai referensi kondisional Kewarganegaraan):
1. `genders` → **Jenis Kelamin** (`master_genders`) — seeder: `Laki-Laki`, `Perempuan`.
2. `religions` → **Agama** (`master_religions`) — seeder: `Islam`, `Kristen`, `Katholik`, `Hindu`, `Buddha`, `Konghucu`, `Lainnya` *(ditandai `requires_custom_text = true` sehingga otomatis memunculkan input free text di form)*.
3. `nationalities` → **Kewarganegaraan** (`master_nationalities`) — seeder: `WNI`, `WNA` *(ditandai `requires_country = true` sehingga otomatis memunculkan dropdown Negara Asal di form)*.
4. `countries` → **Negara (WNA)** (`master_countries`) — seeder: 240 negara (`Afghanistan` s.d. `Zimbabwe`) sesuai Sheet `Master Karyawan`.
5. `ethnicities` → **Suku Bangsa** (`master_ethnicities`) — seeder: 75 suku bangsa Indonesia unik dari Sheet `Master Karyawan` (dideduplikasi dari duplikat `Bali` & `Sumbawa` pada Excel).
6. `marital-statuses` → **Status** (`master_marital_statuses`) — seeder: `Belum Menikah`, `Menikah`, `Cerai Hidup`, `Cerai Mati`.
7. `education-levels` → **Pendidikan** (`master_education_levels`) — seeder: 10 jenjang resmi dari Sheet `Master Karyawan` (`Tidak / belum sekolah` s.d. `Strata III`).

Skema dasar seragam per tabel master: `id`, `name` (unique), `is_active` (boolean default `true`), `sort_order` (unsigned smallint default `0`), `timestamps` (ditambah flag opsional `requires_custom_text` pada `master_religions` dan `requires_country` pada `master_nationalities` untuk mendukung logika kondisional tanpa hardcode string).
- Aksi: Search, Pagination (penting untuk Negara 240 baris & Suku Bangsa 75 baris!), Tambah, Edit, Toggle Aktif/Nonaktif, Hapus.
- **Proteksi Integritas:**
  - Data master yang sudah direferensikan oleh `employee_profiles` atau `employee_family_members` **tidak bisa dihapus** (FK `restrictOnDelete` + pengecekan di Service yang mengembalikan flash error informatif; Admin disarankan menonaktifkan saja).
  - Pada form dropdown *My Profile*, hanya item `is_active = true` yang muncul sebagai pilihan baru, namun jika data lama karyawan memakai item yang kini nonaktif, item tersebut tetap ditampilkan agar tidak merusak data historis.

### 6.5 Proteksi File Privat (Foto & Scan KTP)
- Semua upload Foto & KTP disimpan di disk **`local`** (`storage/app/private/employees/{user_id}/...`), **bukan** `public`.
- Diakses melalui route terotorisasi: `GET /employees/{user}/files/{type}` (`type` ∈ `photo`, `ktp`) yang dicek lewat `EmployeeProfilePolicy::viewDocument(User $actor, User $target)`: hanya diizinkan untuk pemilik profil sendiri (`$actor->id === $target->id`) atau `admin`.
- **Kompresi Otomatis (`ImageCompressionService`)**:
  - Memvalidasi MIME aktual (JPEG/PNG/WEBP).
  - Mengubah orientasi EXIF otomatis, resize proporsional (Foto max 1200px, KTP max 1600px), lalu encode JPEG secara iteratif (kualitas mulai 85 turun bertahap hingga ukuran byte hasil ≤ 2.097.152 bytes / 2MB).
  - Menghapus file lama ketika user mengunggah file baru agar storage tidak membengkak.

---

## 7. Design System — Tema Merah & Putih (Ringkasan)

- **Identitas Visual:** Korporat modern Indonesia — tegas, bersih, berwibawa, mudah dibaca untuk form data yang panjang.
- **Palet Warna Utama (Tailwind v4 `@theme`):**
  - Primary Crimson Red: `#C81E1E` (hover `#9B1C1C`, active `#771D1D`)
  - Soft Red Tint (active nav / subtle badge): `#FEF2F2` / `#FEE2E2`
  - Pure White Surface: `#FFFFFF` (cards, forms, inputs)
  - App Background Neutral: `#F8FAFC` (agar card putih & border `#E2E8F0` kontras halus)
  - Primary Text: `#0F172A`, Secondary Text: `#475569`
  - Semantic: Success `#15803D`, Warning `#B45309`, Danger `#B91C1C`
- **Tipografi:** `Plus Jakarta Sans` (heading & UI) / fallback system sans-serif; angka tabular (`tabular-nums`) untuk No KTP, telepon, tahun, dan IPK.
- **Layout Dashboard:** Sidebar kiri fixed (desktop) / slide-over drawer (mobile) berwarna Putih dengan aksen strip & active item Merah Crimson (atau header branding Merah + menu bersih), topbar putih dengan breadcrumb & menu profil.

---

## 8. Keputusan Builder (Ditandai untuk Konfirmasi User)

Hal-hal berikut saya putuskan dengan standar terbaik agar desain siap diimplementasikan — silakan koreksi jika ada yang ingin diubah:
1. **Tanpa Self-Register Publik:** Akun karyawan hanya dibuat oleh Admin di *User Management*.
2. **Tipe Kolom Telepon & No KTP:** Disimpan sebagai `VARCHAR` (divalidasi angka via regex `digits` / `numeric`) agar angka `0` di depan No HP/Telp Rumah dan 16 digit KTP tidak rusak.
3. **Susunan Keluarga & Riwayat Pekerjaan Dinamis:** Menggunakan baris dinamis (Alpine.js) sehingga tidak terbatas kaku pada 6 saudara / 4 anak / 4 riwayat kerja seperti template Excel, namun tetap dikelompokkan persis mengikuti Excel.
4. **Private Storage untuk Foto & KTP:** File disimpan di `storage/app/private` dan diakses via controller ber-Policy demi keamanan data pribadi karyawan.
5. **Master Data vs PHP Enum:** 6 entitas Master Karyawan (`Jenis Kelamin`, `Agama`, `Kewarganegaraan`, `Suku Bangsa`, `Status`, `Pendidikan`) + `Negara (WNA)` memakai tabel Master Data yang dapat dikelola Admin & dilengkapi seeder lengkap dari Excel; pilihan biner/tetap di dalam sub-form (`Jenjang Pendidikan Formal SD–Pasca Sarjana`, `Status Ijazah Berijazah/Tidak`, `Penguasaan Bahasa Aktif/Pasif`, `M/BM Susunan Keluarga`, `Role Admin/Karyawan`) memakai PHP Enum.
6. **Ekspor Excel Rekap Multi-Sheet:** Ekspor semua karyawan menghasilkan workbook `.xlsx` multi-sheet (7 sheet) agar seluruh data 1:N (keluarga, pendidikan, kursus, bahasa, riwayat kerja, organisasi) ikut terekspor utuh.
7. **Bahasa UI:** Label form, navigasi, dan pesan validasi menggunakan **Bahasa Indonesia** (menyesuaikan Excel dan kebutuhan pendataan karyawan), sedangkan nama kode/tabel/dokumentasi teknis mengikuti standar Bahasa Inggris (kecuali dokumen bisnis/PRD yang berbahasa Indonesia).
8. **Rumus Profil Lengkap & Simpan Section 1:** Skor kelengkapan dipersistensikan di `employee_profiles` (Identitas Diri + Foto + KTP = 55%, ≥1 Susunan Keluarga = 15%, ≥1 Pendidikan Formal = 15%, Keterangan Lain = 15%; Riwayat Pekerjaan/Kursus/Bahasa/Kegiatan Lain opsional agar *fresh graduate* tidak terjebak "Belum Lengkap"). Foto & KTP boleh menyusul saat simpan draf teks Section 1.
9. **Cakupan KPI & Ekspor Excel Rekap:** KPI mencakup seluruh user (`admin` + `karyawan`); tombol Ekspor Excel Rekap mengikuti filter aktif di `/users` (default = semua user).
10. **Semantik Hapus User:** Gunakan *Nonaktifkan* (`is_active = false`) untuk karyawan resign agar data historis terjaga; gunakan *Hapus* untuk **hard delete** permanen (termasuk hapus file privat Foto & KTP) bagi akun salah buat, dengan guard tidak boleh hapus diri sendiri / admin terakhir.
11. **Ubah Password Mandiri:** User yang login dapat mengganti password sendiri (dengan verifikasi password lama), tanpa paksaan ganti password di login pertama.
12. **Field Tahun Menikah (`marriage_date`) & Kondisional:** `marriage_date` selalu aktif sebagai field tanggal opsional; sedangkan Agama = `Lainnya` (`requires_custom_text`) dan Kewarganegaraan = `WNA` (`requires_country`) memakai flag boolean di DB agar tidak rapuh jika Admin mengubah ejaan nama master data.

---

## 9. Yang Diserahkan ke Tahap Perencanaan & Implementasi

- Penentuan rincian urutan migrasi, factory, dan seeder.
- Detail nama route, controller, FormRequest, Action, dan Policy.
- Implementasi paket `docs/*.md`, instalasi `laravel/boost` + open-source skills + custom skills `.agents/skills/`.
- Pemilihan akhir package PDF (`barryvdh/laravel-dompdf` vs `dompdf/dompdf` sesuai resolusi Composer di Laravel 13).
- Rincian skenario PHPUnit Feature & Unit Tests serta workflow GitHub Actions.
