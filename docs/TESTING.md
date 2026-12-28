# Panduan Pengujian (Testing Guide) — HRIS Dashboard

Proyek menggunakan **PHPUnit 12.5** dengan konfigurasi database in-memory SQLite (`phpunit.xml`) agar seluruh test suite berjalan cepat, terisolasi, dan deterministik.

---

## 1. Perintah Menjalankan Test

```powershell
# Jalankan seluruh test suite
php artisan test

# Jalankan test file tertentu
php artisan test tests/Feature/Profile/MyProfileTest.php

# Jalankan satu test method tertentu
php artisan test --filter=test_karyawan_cannot_access_other_employee_ktp

# Jalankan cek gaya kode + seluruh test
./vendor/bin/pint --test; php artisan test
```

---

## 2. Piramida & Cakupan Pengujian

### 2.1 Unit Tests (`tests/Unit/`)
- **`Services/ImageCompressionServiceTest.php`**:
  - Gambar resolusi besar / >2MB berhasil dikompresi menjadi **≤ 2.097.152 bytes** dan tersimpan pada disk privat `local`.
  - Penggantian file menghapus file lama di disk (tidak meninggalkan orphan file).

### 2.2 Feature Tests (`tests/Feature/`)
1. **`DatabaseSchemaAndSeederTest.php`**:
   - Memverifikasi `MasterDataSeeder` idempoten dan menghasilkan jumlah tepat: 2 Jenis Kelamin, 7 Agama (`Lainnya` memiliki `requires_custom_text = true`), 2 Kewarganegaraan (`WNA` memiliki `requires_country = true`), 240 Negara, 75 Suku Bangsa unik, 4 Status, 10 Pendidikan.
   - Memverifikasi relasi `User` & eager loading aman terhadap strict mode (`Model::shouldBeStrict()`).
2. **`Auth/AuthenticationTest.php` & `Auth/PasswordUpdateTest.php`**:
   - Login sukses `admin` → `/users`, `karyawan` → `/profile`.
   - Route `/register` mengembalikan `404`.
   - User nonaktif (`is_active = false`) ditolak saat login; user yang dinonaktifkan saat sesi berjalan otomatis logout pada request berikutnya.
   - Rate limiter login memblokir percobaan berlebih.
   - Ubah password mandiri sukses dengan `current_password` benar dan gagal jika salah.
3. **`Admin/MasterDataManagementTest.php`**:
   - RBAC: `karyawan` menerima `403` pada seluruh rute `/master-data/*`.
   - CRUD + search + toggle aktif/nonaktif untuk 7 tipe Master Data.
   - Validasi duplikat `name`.
   - Proteksi integritas: penghapusan item yang dipakai di `employee_profiles` atau `employee_family_members` ditolak ramah (tanpa error 500).
4. **`Profile/MyProfileTest.php` & `Profile/EmployeeDocumentSecurityTest.php`**:
   - Penyimpanan terpisah untuk seluruh 6 section (*Identitas Diri*, *Susunan Keluarga*, *Pendidikan/Kursus/Bahasa*, *Riwayat Pekerjaan*, *Kegiatan Lain*, *Keterangan Lain*).
   - Validasi & pembersihan field kondisional: Agama `Lainnya` (`religion_other`), Kewarganegaraan `WNA` (`country_id`), Gangguan Penglihatan (`vision_impairment_detail`), Riwayat Sakit Berat (`severe_illness_detail`).
   - Normalisasi **CAPS LOCK** pada nama anggota keluarga.
   - Transisi skor kelengkapan profil (`0% → 55% → 70% → 85% → 100%`) tanpa memaksa Riwayat Pekerjaan/Kegiatan Lain.
   - Opsi master yang sudah dinonaktifkan tetap muncul untuk nilai historis karyawan.
   - **IDOR Security:** Pemilik & Admin mendapat `200` saat mengakses Foto/KTP privat; karyawan lain mendapat `403`; file non-gambar yang disamarkan sebagai `.jpg` ditolak validasi.
5. **`Admin/UserManagementTest.php` & `Admin/EmployeeExportTest.php`**:
   - RBAC: `karyawan` menerima `403` pada seluruh rute `/users*`.
   - KPI cards, filter (search nama/email/KTP, role, status, kelengkapan), CRUD akun, dan penghapusan folder file privat saat hard delete.
   - Guard proteksi: Admin tidak dapat hapus/nonaktifkan/demote diri sendiri atau satu-satunya Admin aktif.
   - Admin dapat melihat detail read-only 6 section dan mengedit profil karyawan.
   - Ekspor PDF mengembalikan `200`, `Content-Type: application/pdf`, dan diawali `%PDF`.
   - Ekspor Excel individu & rekap terfilter mengembalikan `.xlsx` valid yang dapat dibaca kembali oleh OpenSpout dengan 7 sheet dan jumlah baris sesuai filter.

---

## 3. Aturan Penulisan Test (TDD)

- Gunakan `RefreshDatabase` pada setiap Feature Test.
- Gunakan `Storage::fake('local')` pada setiap test upload & kompresi file agar tidak mengotori storage proyek.
- Selalu uji skenario **happy path**, **validation failure**, dan **authorization failure (403/302)**.
