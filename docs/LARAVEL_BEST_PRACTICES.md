# Laravel 13 Best Practices Guide — HRIS Dashboard

Panduan ini menetapkan standar pengkodean wajib pada proyek `hris_dashboard` agar bersih, aman, cepat, dan mudah dipelihara. Selalu baca berdampingan dengan `AGENTS.md` (hasil `laravel/boost`).

---

## 1. Standar PHP 8.3 & Konvensi Laravel 13

- **Strict Types:** Setiap file PHP baru di `app/`, `database/`, dan `tests/` wajib diawali `declare(strict_types=1);`.
- **Type Hints & Return Types:** Gunakan explicit parameter types, return types, dan constructor property promotion.
- **PHP 8.3 Backed Enums:** Gunakan Enum (`app/Enums/`) alih-alih magic strings (`'admin'`, `'karyawan'`, `'aktif'`, `'berijazah'`).
- **Eloquent Strict Mode:** Aktifkan `Model::shouldBeStrict(! app()->isProduction());` di `AppServiceProvider::boot()` untuk mencegah lazy-loading (N+1), silent mass-assignment drop, dan akses atribut yang tidak ada saat development & testing.
- **Code Style:** Format seluruh kode menggunakan **Laravel Pint** (`./vendor/bin/pint`). Tidak ada PR/commit yang boleh melanggar `./vendor/bin/pint --test`.

---

## 2. Arsitektur Bersih (Thin Controllers)

- **Controller** hanya bertugas: otorisasi (`Gate::authorize`), memanggil `Action`/`Service`/`Query`, dan mengembalikan `View` / `RedirectResponse` / `StreamedResponse`.
- **Validasi** wajib menggunakan class `FormRequest` khusus dengan pesan validasi Bahasa Indonesia.
- **Logika Tulis / Multi-Tabel** wajib dibungkus `DB::transaction()` di dalam `Action` atau `Service` (terutama saat replace-sync Susunan Keluarga, Pendidikan/Kursus/Bahasa, Riwayat Pekerjaan, dan Organisasi).
- **Query Berulang** (seperti filter `/users` yang dipakai bersama oleh Index dan Bulk Excel Export) wajib dipisahkan ke class `app/Queries/UserFilterQuery.php`.

---

## 3. Keamanan Wajib (Security Baseline)

1. **Defense in Depth (RBAC):**
   - Lindungi route Admin dengan middleware `['auth', 'active', 'admin']`.
   - Lindungi aksi pada objek spesifik (profil, dokumen, user) dengan **Policy** (`EmployeeProfilePolicy`, `UserPolicy`) untuk mencegah **IDOR** (*Insecure Direct Object Reference*).
2. **Privasi Dokumen (Foto & Scan KTP):**
   - Simpan file HANYA di disk `local` (`storage/app/private`), **jangan pernah** di `public`.
   - Validasi MIME aktual (`image`, `mimes:jpg,jpeg,png,webp`) dan proses ulang gambar melalui `Intervention\Image` (re-encoding menghilangkan payload berbahaya yang disisipkan pada metadata/trailing bytes).
   - Gunakan nama file acak berbasis UUID (`photo-{uuid}.jpg`), jangan pernah memakai `getClientOriginalName()`.
3. **Proteksi Mass Assignment:**
   - Gunakan `$fillable` eksplisit pada seluruh Model. Jangan pernah mem-pass `$request->all()` ke `create()`/`update()`; selalu pakai `$request->validated()`.
4. **Proteksi Lockout Admin:**
   - Validasi di Policy/Action agar Admin tidak dapat menghapus, menonaktifkan, atau mencabut role dirinya sendiri, dan tidak dapat menghapus/menonaktifkan satu-satunya Admin aktif tersisa.
5. **XSS & CSRF:**
   - Gunakan Blade escaping `{{ $value }}` secara default; hindari `{!! ... !!}`.
   - Setiap form mutasi wajib menyertakan `@csrf` dan `@method('PUT'|'PATCH'|'DELETE')`.

---

## 4. Performa & Database

- Selalu lakukan **eager loading** (`with(['profile.gender', 'profile.religion', ...])`) sebelum merender daftar user, detail profil, PDF, maupun Excel.
- Persistensikan kolom terhitung `profile_completion_percentage` & `is_profile_complete` pada `employee_profiles` agar filter & KPI di `/users` dieksekusi langsung di SQL tanpa menghitung di PHP per baris.
- Gunakan `restrictOnDelete()` pada foreign key yang menunjuk ke tabel `master_*` dan `cascadeOnDelete()` pada foreign key anak yang menunjuk ke `users.id`.
- Gunakan pagination pada seluruh daftar tabel (terutama `users`, `master_countries` 240 baris, dan `master_ethnicities` 75 baris).
