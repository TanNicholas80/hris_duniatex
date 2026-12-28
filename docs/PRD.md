# Product Requirements Document (PRD) — HRIS Dashboard

**Versi:** 1.0 (Tahap Awal — Pendataan Karyawan)  
**Tanggal:** 2026-12-28  
**Referensi Desain:** `docs/superpowers/specs/2026-12-28-hris-dashboard-design.md`

---

## 1. Ringkasan Eksekutif

**HRIS Dashboard** tahap awal dibangun untuk mendigitalkan proses pendataan karyawan yang sebelumnya dilakukan menggunakan formulir Excel manual (`Data Karyawan` & `Master Karyawan`). Sistem menyediakan portal berbasis web bertema korporat **Merah–Putih** yang memudahkan karyawan mengisi biodata lengkap secara bertahap dan memungkinkan Admin HR mengelola akun, memantau kelengkapan data, meninjau/memperbarui profil karyawan, serta mengekspor data ke format **PDF** dan **Excel (`.xlsx`)**.

---

## 2. Tujuan Produk (Objectives)

1. **Sentralisasi Data Karyawan:** Seluruh 6 bagian data karyawan (Identitas Diri, Susunan Keluarga, Pendidikan & Ketrampilan, Riwayat Pekerjaan, Kegiatan Lain, Keterangan Lain) tersimpan terstruktur di MySQL.
2. **Keamanan Data Pribadi (PII):** Foto profil dan scan KTP tersimpan terkompresi (≤ 2MB) di penyimpanan privat dan hanya dapat diakses oleh pemilik akun atau Admin.
3. **Kemudahan Pengisian Bertahap:** Karyawan dapat menyimpan tiap bagian formulir secara terpisah tanpa kehilangan progres.
4. **Efisiensi Operasional HR:** Admin memiliki kendali penuh atas akun user, referensi Master Data, pemantauan persentase kelengkapan profil, serta ekspor PDF biodata dan Excel rekap multi-sheet.

---

## 3. Persona & Hak Akses (Roles)

### 3.1 Karyawan (`role = karyawan`)
- **Kebutuhan:** Login dengan akun yang diberikan Admin, melengkapi dan memperbarui data profil pribadi (termasuk unggah Foto & Scan KTP), serta mengganti password sendiri.
- **Menu Tersedia:** `My Profile` (+ modal Ubah Password & Logout).
- **Batasan:** Tidak dapat mengakses `/users`, `/master-data/*`, profil karyawan lain, atau file dokumen milik karyawan lain (`403 Forbidden`).

### 3.2 Admin (`role = admin`)
- **Kebutuhan:** Mengelola akun user (tambah/edit/reset password/nonaktifkan/hapus), memantau KPI kelengkapan data, melihat detail/mengedit profil seluruh karyawan, mengekspor PDF & Excel, mengelola Master Data Karyawan, serta mengisi profil pribadinya sendiri.
- **Menu Tersedia:** `My Profile`, `User Management`, `Master Data Management` (+ modal Ubah Password & Logout).

---

## 4. Ruang Lingkup (Scope)

### 4.1 In-Scope (Tahap Awal)
- Halaman Login bertema Merah–Putih (tanpa registrasi publik, dilengkapi rate-limiting).
- Ubah Password mandiri bagi user yang sedang login.
- Modul **My Profile** 6 section penuh sesuai Excel `Data Karyawan`:
  1. Identitas Diri (termasuk upload & kompresi server Foto + KTP ≤ 2MB, serta field kondisional Agama *Lainnya* & Kewarganegaraan *WNA → Negara*).
  2. Susunan Keluarga (Keluarga Asal & Keluarga Inti, nama otomatis CAPS LOCK, dropdown Jenis Kelamin & Pendidikan dari Master Data).
  3. Pendidikan & Ketrampilan (Pendidikan Formal, Kursus/Penataran, Bahasa Daerah & Bahasa Asing).
  4. Riwayat Pekerjaan / Pengalaman.
  5. Kegiatan Lain (Organisasi Politik/Sosial/Olah Raga/Kesenian/Kerohanian).
  6. Keterangan Lain (Berat Badan, Merokok, Gangguan Penglihatan + detail, Riwayat Sakit Berat/Dirawat RS + detail).
- Modul **User Management** (Admin): KPI ringkasan, pencarian & filter, CRUD akun, lihat detail 6 section, edit profil karyawan, ekspor PDF per karyawan, ekspor Excel individu & rekap terfilter (7 sheet).
- Modul **Master Data Management** (Admin): CRUD + aktif/nonaktif + proteksi hapus untuk 6 master utama (**Jenis Kelamin, Agama, Kewarganegaraan, Suku Bangsa, Status, Pendidikan**) + **Negara (WNA)**.

### 4.2 Out-of-Scope (Non-Goals Tahap Awal)
- Struktur organisasi (Departemen, Divisi, Jabatan struktural, Cabang).
- Absensi, cuti, payroll, reimbursement, performance review, rekrutmen.
- Workflow persetujuan (approval) perubahan data profil.
- Self-registration publik, SSO/OAuth, notifikasi email/WhatsApp.

---

## 5. Alur Pengguna Utama (User Flows)

### Flow A — Onboarding & Pengisian Profil Karyawan
1. Admin membuat akun karyawan baru di `User Management` (Nama, Email, Password awal, Role = `karyawan`).
2. Karyawan membuka `/login`, masuk dengan email & password dari Admin, dan otomatis diarahkan ke `/profile`.
3. Karyawan mengisi Section 1 s.d. Section 6 secara bertahap (tiap section dapat disimpan terpisah).
4. Progress bar kelengkapan profil meningkat otomatis hingga `100% (Lengkap)`.
5. Karyawan dapat mengganti password awalnya melalui menu Ubah Password.

### Flow B — Pengelolaan & Ekspor Data oleh Admin
1. Admin login dan otomatis diarahkan ke `/users` (*User Management*).
2. Admin melihat 4 KPI Cards (Total User, Profil Lengkap, Belum Lengkap, Akun Nonaktif).
3. Admin memfilter daftar karyawan (mis. Role = `Karyawan`, Kelengkapan = `Belum Lengkap`).
4. Admin membuka **Detail Profil** karyawan, meninjau Foto & Scan KTP, mengedit jika perlu, atau menekan **Unduh PDF** / **Unduh Excel**.
5. Admin menekan **Ekspor Excel (Rekap)** untuk mengunduh workbook `.xlsx` multi-sheet sesuai filter yang aktif.

### Flow C — Pemeliharaan Master Data oleh Admin
1. Admin membuka `Master Data Management` dan memilih salah satu tab (Jenis Kelamin, Agama, Kewarganegaraan, Negara WNA, Suku Bangsa, Status, Pendidikan).
2. Admin menambah, mengubah, mencari, atau menonaktifkan opsi.
3. Jika Admin mencoba menghapus opsi yang sudah dipakai karyawan, sistem menolak dengan pesan informatif dan menyarankan menonaktifkan opsi tersebut.

---

## 6. Kriteria Penerimaan (Acceptance Criteria)

- [ ] User dengan role `karyawan` hanya melihat menu `My Profile` dan mendapat `403` saat mengakses URL Admin atau file dokumen karyawan lain.
- [ ] Akun nonaktif (`is_active = false`) tidak dapat login dan langsung dikeluarkan jika dinonaktifkan saat sesi berjalan.
- [ ] Unggahan Foto & Scan KTP hingga 10MB otomatis terkompresi di server menjadi ≤ 2MB di private disk `local`.
- [ ] Memilih Agama `Lainnya` mewajibkan input `religion_other`; memilih `WNA` mewajibkan pemilihan `country_id` dari 240 negara.
- [ ] Nama anggota keluarga otomatis tersimpan dalam HURUF KAPITAL penuh (`CAPS LOCK`).
- [ ] Admin dapat melihat, mengedit, dan mengekspor profil karyawan ke PDF valid & Excel `.xlsx` 7 sheet.
- [ ] Seluruh PHPUnit Feature & Unit Tests lulus 100% dan kode lolos `./vendor/bin/pint --test`.
