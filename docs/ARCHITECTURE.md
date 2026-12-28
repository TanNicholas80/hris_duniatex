# Arsitektur Sistem — HRIS Dashboard

Dokumen ini menjelaskan arsitektur aplikasi **Laravel 13 Monolith** (Opsi A: Blade Components + Alpine.js + Tailwind CSS v4) yang diterapkan pada `hris_dashboard`.

---

## 1. Aliran Request (Layered Architecture)

Setiap fitur mengikuti pemisahan tanggung jawab yang ketat agar Controller tetap tipis (*Thin Controllers*) dan logika bisnis mudah diuji:

```mermaid
flowchart LR
    Req["HTTP Request"] --> MW["Middleware\n(auth, active, admin)"]
    MW --> Ctrl["Controller\n(Thin Orchestrator)"]
    Ctrl --> FR["FormRequest\n(Validation & Authorization)"]
    Ctrl --> Pol["Policy\n(RBAC & IDOR Check)"]
    Ctrl --> Act["Action / Service\n(Business Logic & DB Transaction)"]
    Act --> Mod["Eloquent Models\n(Strict Mode + Scopes)"]
    Mod --> DB[("MySQL hris_db")]
    Act --> Disk[("Private Local Disk\nstorage/app/private")]
    Ctrl --> View["Blade Views + Alpine.js\n/ PDF / Excel Response"]
```

---

## 2. Struktur Direktori Utama

```text
app/
├── Actions/
│   ├── Profile/
│   │   ├── UpdateIdentityAction.php         # Simpan Identitas + kompres Foto/KTP + sync users.name
│   │   ├── SyncFamilyMembersAction.php      # Replace-sync keluarga + auto CAPS LOCK nama
│   │   ├── SyncEducationSkillsAction.php    # Replace-sync pendidikan formal, kursus, bahasa
│   │   ├── SyncWorkHistoriesAction.php      # Replace-sync riwayat pekerjaan
│   │   ├── SyncOrganizationsAction.php      # Replace-sync kegiatan/organisasi
│   │   └── UpdateAdditionalInfoAction.php   # Simpan keterangan lain + bersihkan detail kondisional
│   └── Users/
│       └── DeleteUserAction.php             # Guard admin + hard delete + hapus file privat
├── Enums/                                   # PHP 8.3 Backed Enums
│   ├── UserRole.php
│   ├── FamilyGroup.php
│   ├── FamilyRelation.php
│   ├── FamilyMaritalStatus.php
│   ├── EducationLevel.php
│   ├── CertificateStatus.php
│   ├── LanguageType.php
│   └── LanguageProficiency.php
├── Http/
│   ├── Controllers/
│   │   ├── Auth/
│   │   │   ├── AuthenticatedSessionController.php
│   │   │   └── PasswordController.php
│   │   ├── Admin/
│   │   │   ├── UserController.php
│   │   │   ├── AdminEmployeeProfileController.php
│   │   │   ├── EmployeeExportController.php
│   │   │   └── MasterDataController.php
│   │   ├── ProfileController.php
│   │   └── EmployeeDocumentController.php
│   ├── Middleware/
│   │   ├── EnsureUserIsActive.php           # Alias: active
│   │   └── EnsureUserIsAdmin.php            # Alias: admin
│   └── Requests/
│       ├── Auth/                            # LoginRequest, UpdatePasswordRequest
│       ├── Admin/                           # Store/Update User & MasterData Requests
│       └── Profile/                         # 6 FormRequest untuk 6 section My Profile
├── Models/                                  # User + 7 Master* + 7 Employee* models
├── Policies/
│   └── UserPolicy.php                       # RBAC, profile/document IDOR checks & admin guards
├── Queries/
│   └── UserFilterQuery.php                  # Query filter tunggal untuk /users & Bulk Excel
├── Services/
│   ├── ImageCompressionService.php          # Intervention Image v4 (GD) → ≤ 2MB JPEG
│   ├── ProfileCompletenessService.php       # Kalkulasi & persistensi skor 0–100%
│   ├── ProfileFormDataService.php           # Loader opsi master aktif + historis untuk editor
│   ├── MasterDataService.php                # CRUD + proteksi hapus saat direferensikan
│   └── Exports/
│       ├── EmployeePdfExportService.php     # DomPDF + base64 private photo
│       └── EmployeeExcelExportService.php   # OpenSpout v5 .xlsx 7 sheet (individu & rekap)
└── Support/
    └── MasterDataRegistry.php               # Registrasi 7 tipe Master Data & metadata
```

---

## 3. Desain Keamanan File Privat (Foto & Scan KTP)

Foto profil dan scan KTP adalah data pribadi sensitif (*Personally Identifiable Information / PII*) dan **tidak pernah** disimpan di `storage/app/public`.

1. **Penyimpanan:** Disk `local` (root default Laravel 13: `storage/app/private`), path `employees/{user_id}/photo-{uuid}.jpg` dan `employees/{user_id}/ktp-{uuid}.jpg`.
2. **Kompresi Server (`ImageCompressionService`):**
   - Validasi ekstensi & MIME aktual (hanya JPEG/PNG/WEBP).
   - Auto-orient EXIF (`orient()`), resize proporsional (`scaleDown`: lebar maks `1200px` untuk Foto, `1600px` untuk KTP).
   - Encode ke JPEG dengan penurunan kualitas iteratif (`85 → 75 → 65 → 55 → 45 → 35`) dan penyesuaian dimensi bila perlu hingga ukuran hasil **≤ 2.097.152 bytes (2MB)**.
   - Menghapus file lama secara otomatis saat user mengganti file.
3. **Penyajian Terotorisasi (`EmployeeDocumentController`):**
   - Route: `GET /employees/{user}/files/{type}` (`type` = `photo` | `ktp`).
   - Memanggil `Gate::authorize('viewDocument', $user)` (`UserPolicy`).
   - Hanya mengizinkan `$actor->id === $target->id` atau `$actor->isAdmin()`.
   - Mengembalikan respons file dengan header `Cache-Control: private, no-store`.

---

## 4. Strategi Ekspor Data

### 4.1 PDF per Karyawan (`EmployeePdfExportService`)
- Menggunakan `dompdf/dompdf` merender Blade view `exports.employee-profile-pdf`.
- Foto profil dibaca langsung dari disk privat lalu disisipkan sebagai `data:image/jpeg;base64,...` (tanpa mengekspos URL publik atau membuka `isRemoteEnabled`).
- Menampilkan seluruh 6 section dengan gaya header korporat Merah–Putih.

### 4.2 Excel `.xlsx` (`EmployeeExcelExportService`)
- Menggunakan `openspout/openspout` v5 untuk penulisan streaming yang ringan memori.
- Menghasilkan workbook 7 sheet:
  1. `Identitas & Keterangan`
  2. `Susunan Keluarga`
  3. `Pendidikan Formal`
  4. `Kursus & Penataran`
  5. `Bahasa`
  6. `Riwayat Pekerjaan`
  7. `Kegiatan Lain`
- **Single Export** memakai koleksi 1 user; **Bulk Export** memakai `UserFilterQuery` yang sama persis dengan halaman `/users` agar hasil unduhan konsisten dengan filter Admin.

---

## 5. Pola Berbagi Komponen (DRY)

- Form 6 section *My Profile* tidak diduplikasi antara Karyawan dan Admin.
- Keduanya merender partial tunggal `resources/views/profiles/partials/_editor.blade.php` dengan parameter:
  - `$targetUser` (user yang profilnya sedang diedit)
  - `$routes` (array 6 named routes endpoint PUT sesuai konteks `/profile/...` atau `/users/{user}/profile/...`)
  - `$masters` (daftar opsi Master Data aktif + nilai historis milik `$targetUser` jika sudah dinonaktifkan)
  - `$activeTab` (tab aktif dari query string / session flash).
