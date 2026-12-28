---
name: hris-rbac-testing
description: >-
  Checklist dan prosedur pengujian PHPUnit 12 untuk RBAC (Admin vs Karyawan),
  pencegahan IDOR pada profil & dokumen privat, validasi kondisional, ekspor
  PDF/Excel, dan verifikasi Laravel Pint. Gunakan setiap kali menulis test atau
  memverifikasi perubahan fitur HRIS.
---

# HRIS RBAC & Verification Workflow

Referensi lengkap: [TESTING.md](../../docs/TESTING.md).

## 1. Matriks Uji Keamanan Wajib

Setiap endpoint baru atau yang diubah wajib memiliki Feature Test untuk minimal 3 peran aktor:
1. **Guest (belum login):** diarahkan ke `/login` (`302`).
2. **Karyawan aktif:**
   - Boleh akses & ubah `/profile` miliknya sendiri serta `/employees/{self}/files/*`.
   - **WAJIB `403`** pada `/users*`, `/master-data*`, dan `/employees/{other}/files/*` (pencegahan IDOR).
3. **Admin aktif:**
   - Boleh akses `/profile`, `/users*`, `/master-data*`, `/employees/{any}/files/*`, serta ekspor PDF/Excel.
   - Diblokir saat mencoba menghapus/menonaktifkan/menurunkan role dirinya sendiri atau satu-satunya Admin aktif.
4. **User nonaktif (`is_active = false`):**
   - Ditolak saat login dan otomatis di-logout oleh middleware `active` jika sesi masih terbuka.

## 2. Aturan Test Bersih

- Gunakan `RefreshDatabase` di setiap Feature Test.
- Gunakan `Storage::fake('local')` untuk seluruh test upload Foto/KTP dan hapus user.
- Pastikan `Model::shouldBeStrict()` aktif di environment testing sehingga N+1 / lazy-loading langsung terdeteksi sebagai kegagalan test.

## 3. Gerbang Verifikasi Sebelum Selesai

Jalankan berurutan dan pastikan seluruhnya hijau (exit code 0):
```powershell
./vendor/bin/pint --test
php artisan test
npm run build
```
