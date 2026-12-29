# Rincian Fitur (Feature Specifications) — HRIS Dashboard

Dokumen ini merinci setiap modul, rute, field input, aturan validasi, dan perilaku antarmuka yang dibangun pada tahap awal.

---

## Fitur 1: Autentikasi, Sesi & Ubah Password

### 1.1 Halaman Login (`GET /login`, `POST /login`)
- **Tampilan:** Layout split-screen Merah–Putih (desktop) / card terpusat (mobile). Tidak ada tautan Daftar/Register.
- **Field:**
  - `nik` (required, string, 9 digit ID Karyawan `employee_code` atau 16 digit No KTP `ktp_number`)
  - `password` (required, string; dilengkapi toggle tampilkan/sembunyikan)
  - `remember` (optional, boolean)
- **Aturan Bisnis:**
  - Rate limit: maksimal 5 kali gagal login per menit per kombinasi `nik + IP`.
  - Cek `is_active`: jika `false`, login ditolak dengan pesan *"Akun Anda telah dinonaktifkan. Hubungi Admin HR."*
  - Redirect sukses: role berhak akses Admin (`super_admin`, `it_division`, `hr_manager`, `personalia`, `admin_personalia`) → `/users`, role lainnya → `/profile`.
- **Middleware `active`:** Setiap request terautentikasi memverifikasi `auth()->user()->is_active`. Jika dinonaktifkan saat sesi masih hidup, sesi langsung di-invalidate dan diarahkan ke `/login`.

### 1.2 Logout (`POST /logout`)
- Menghapus sesi, meregenerasi CSRF token, dan mengarahkan kembali ke `/login`.

### 1.3 Ubah Password Mandiri (`PUT /password`)
- Tersedia untuk `admin` dan `karyawan` melalui modal di topbar.
- Validasi: `current_password` (required, `current_password`), `password` (required, confirmed, min:8).

---

## Fitur 2: My Profile (8 Section & Matriks Hak Akses Role)

Rute Karyawan/Diri Sendiri: `/profile` (GET + 8 endpoint PUT per section).  
Rute Admin Edit Karyawan: `/users/{user}/profile/edit` (GET + 8 endpoint PUT per section).  
Keduanya memakai Blade partial, FormRequest, dan Action yang sama, serta mematuhi matriks izin per role & section (`App\Support\RolePermissionMatrix`, mengacu pada Sheet Excel `User ID` — mengabaikan izin `Delete`, menegakkan `Upload`, `Create`, `Read`, dan `Update`):

- **Tab terlihat sesuai izin `Read`**, mode *Hanya Baca* (`<fieldset disabled>`) tampil bila `Create`/`Update` = `false`, upload Foto/Scan KTP/Scan KK tersembunyi & ditolak `403` bila `upload` = `false`, dan penambahan baris keluarga baru ditolak `403` bila `family.create` = `false`.
- **Matriks Izin Ringkas (`Upload` / `Create` / `Read` / `Update`):**
  - `Super Admin`: Penuh pada semua 9 section (1–9).
  - `IT Division`: Penuh pada Identitas (`upload` + CRUD), Keluarga, Pendidikan, Pekerjaan, Organisasi, Keterangan Lain, dan Status Karyawan; `Kontrak Kerja` & `Penggajian` tidak diizinkan (`false`).
  - `HR Manager`: Identitas (`read` & `update` teks tanpa `upload`/`create`), Keluarga (`read` & `update` baris ada tanpa `create`), `Kontrak Kerja` & `Status Karyawan` penuh (`true`); Pendidikan, Pekerjaan, Organisasi, Keterangan Lain, `Penggajian` = `false`.
  - `Personalia` & `Admin Personalia`: Identitas (`upload` + CRUD), Keluarga (`true`), `Kontrak Kerja` (`true`), `Status Karyawan` (`true`); Pendidikan, Pekerjaan, Organisasi, Keterangan Lain, `Penggajian` = `false`.
  - `Payroll`: Identitas & Keluarga hanya `read` (`Mode Hanya Baca`); `Penggajian` penuh (`true`); section lainnya = `false`.
  - `Owner`, `Direktur`, `Koordinator Akunting`, `VP SCM`, `VP Quality`, `Factory Manager`: Identitas & Keluarga hanya `read` (`Mode Hanya Baca`); section lainnya = `false`.
  - `Karyawan`: Identitas (`read` & `update` teks tanpa `upload`/`create`), Keluarga penuh (`true`); section 3–9 = `false`.

### Progress Kelengkapan Profil
Dihitung otomatis dan disimpan di `employee_profiles` (`profile_completion_percentage` & `is_profile_complete`):
- **Identitas Diri Lengkap** (field inti terisi + kondisional valid + Foto + KTP terunggah) = **55%**
- **Susunan Keluarga** (≥ 1 anggota tercatat) = **15%**
- **Pendidikan Formal** (≥ 1 jenjang tercatat) = **15%**
- **Keterangan Lain** (Berat Badan & 3 pertanyaan kesehatan terisi) = **15%**
- **Opsional** (tidak memblokir 100%): Kursus, Bahasa, Keluarga Inti, Riwayat Pekerjaan, Kegiatan Lain.

### Section 1: Identitas Diri (`PUT .../identity`)
| Field | Tipe Input | Validasi & Aturan |
|---|---|---|
| Foto | File Upload (`photo`) | Optional saat update; `image`, MIME `jpg,jpeg,png,webp`, max input `10240` KB → dikompresi server ke **≤ 2MB** (`max-width: 1200px`, JPEG), disimpan privat. |
| Nama | Text (`full_name`) | Required, string, max:255. Disinkronkan ke `users.name`. |
| No KTP | Text numerik (`ktp_number`) | Required, `digits:16`, unique pada `employee_profiles` (abaikan user target). |
| Scan/Foto KTP | File Upload (`ktp_file`) | Optional saat update; `image`, MIME `jpg,jpeg,png,webp`, max input `10240` KB → dikompresi server ke **≤ 2MB** (`max-width: 1600px`, JPEG), disimpan privat. |
| No KK | Text numerik (`kk_number`) | Nullable, `digits:16`. |
| Scan/Foto KK | File Upload (`kk_file`) | Optional saat update; `image`, MIME `jpg,jpeg,png,webp`, max input `10240` KB → dikompresi server ke **≤ 2MB** (`max-width: 1600px`, JPEG), disimpan privat. |
| No BPJS Kesehatan | Text numerik (`bpjs_kesehatan_number`) | Nullable, regex `^[0-9]{8,20}$`. |
| No BPJS Tenaga Kerja | Text numerik (`bpjs_ketenagakerjaan_number`) | Nullable, regex `^[0-9]{8,20}$`. |
| Tempat Lahir | Text (`birth_place`) | Required, max:120. |
| Tanggal Lahir | Date (`birth_date`) | Required, date, before:today. |
| Alamat Domisili | Textarea (`domicile_address`) | Required, max:1000. |
| No HP | Tel/Numeric (`phone_number`) | Required, regex `^[0-9+\-\s]{8,20}$`. |
| Telp Rumah | Tel/Numeric (`home_phone`) | Nullable, regex `^[0-9+\-\s]{6,20}$`. |
| Kontak Darurat — Nama | Text (`emergency_contact_name`) | Required, max:255. |
| Kontak Darurat — Telp | Tel/Numeric (`emergency_contact_phone`) | Required, regex `^[0-9+\-\s]{8,20}$`. |
| Kontak Darurat — Hubungan | Text (`emergency_contact_relation`) | Required, max:100. |
| Jenis Kelamin | Select (`gender_id`) | Required, exists `master_genders`. |
| Agama | Select (`religion_id`) | Required, exists `master_religions`. |
| Agama Lainnya *(Kondisional)* | Text (`religion_other`) | **Wajib diisi** jika `religion.requires_custom_text === true`; otomatis di-set `null` jika memilih agama lain. |
| Kewarganegaraan | Select (`nationality_id`) | Required, exists `master_nationalities`. |
| Negara Asal *(Kondisional)* | Searchable Select (`country_id`) | **Wajib diisi** (exists `master_countries`) jika `nationality.requires_country === true` (WNA); otomatis di-set `null` jika WNI. |
| Suku Bangsa | Searchable Select (`ethnicity_id`) | Required, exists `master_ethnicities`. |
| Anak Nomor | Number (`child_order`) | Nullable/Required integer min:1 max:30. |
| Status | Select (`marital_status_id`) | Required, exists `master_marital_statuses`. |
| Tahun Menikah | Date (`marriage_date`) | Nullable, date (selalu aktif sebagai field opsional). |

### Section 2: Susunan Keluarga (`PUT .../family`)
Dikelompokkan menjadi **Keluarga Asal** (`ayah`, `ibu`, `saudara` dinamis) dan **Keluarga Inti** (`pasangan`, `anak` dinamis):
- `name`: **Auto CAPS LOCK** (`uppercase` di CSS/Alpine + `mb_strtoupper()` di server).
- `gender_id`: Select dari Master Jenis Kelamin (`master_genders`).
- `age`: Integer (0–120), nullable.
- `education_level_id`: Select dari Master Pendidikan (`master_education_levels`), nullable.
- `occupation_id`: Select dari Master Pekerjaan (`master_occupations`, 108 jenis pekerjaan), nullable.
- `occupation_other` *(Kondisional)*: **Wajib diisi** jika pekerjaan yang dipilih memiliki `requires_custom_text === true` (`Lainnya`); otomatis di-set `null` jika memilih pekerjaan lain.
- `marital_status`: Select `M` (Menikah) / `BM` (Belum Menikah), nullable.

### Section 3: Pendidikan & Ketrampilan (`PUT .../education-skills`)
1. **Pendidikan Formal (`educations[]`):** Baris jenjang `SD`, `SMP`, `SLTA`, `AKADEMI`, `UNIVERSITAS`, `PASCA SARJANA` (`school_name`, `major`, `gpa`, `start_year`, `end_year`). Baris yang nama sekolahnya kosong otomatis diabaikan saat simpan.
2. **Kursus / Penataran (`courses[]`):** Baris dinamis (`course_name`, `year`, `duration`, `certificate_status` = `berijazah|tidak`, `funded_by`).
3. **Bahasa Daerah & Bahasa Asing (`languages[]`):** Baris dinamis per tipe (`daerah` / `asing`) berisi `language_name` & `proficiency` (`aktif` / `pasif`).

### Section 4: Riwayat Pekerjaan / Pengalaman (`PUT .../work-histories`)
Blok dinamis tidak terbatas (default siap tambah):
- `start_year` (Tahun Dari, required integer 1950–tahun sekarang+1)
- `end_year` (Tahun Sampai, nullable integer ≥ `start_year`; kosong = masih bekerja)
- `company_name_address` (Nama & Alamat Perusahaan, required)
- `position` (Jabatan, required)
- `salary_and_benefits` (Gaji & Tunjangan yang Diterima, nullable)
- `reason_for_leaving` (Alasan Berhenti, nullable)

### Section 5: Kegiatan Lain / Organisasi (`PUT .../organizations`)
Subjudul: *Organisasi Politik – Sosial – Olah Raga – Kesenian – Kerohanian yang Diikuti*.
Baris dinamis:
- `organization_name` (Nama Organisasi, required)
- `type` (Jenis: Politik, Sosial, Olah Raga, Kesenian, Kerohanian, atau lainnya)
- `year` (Tahun, nullable integer)
- `position` (Jabatan, nullable)
- `is_active` (Masih Aktif / Tidak, boolean)

### Section 6: Keterangan Lain (`PUT .../additional`)
- `weight_kg`: Berat Badan (KG) — required numeric `20`–`300`.
- `is_smoker`: Apakah Anda merokok? — required boolean (`Tidak` / `Iya`).
- `has_vision_impairment`: Apakah Anda memiliki gangguan penglihatan? — required boolean (`Tidak` / `Iya`).
  - `vision_impairment_detail`: **Wajib diisi** jika `Iya` (`Minus / Plus / Silinder / Lainnya`); otomatis di-set `null` jika `Tidak`.
- `has_severe_illness`: Pernahkah Anda menderita sakit berat sampai dirawat di rumah sakit / menderita sakit yang lama sembuh? — required boolean (`Tidak` / `Pernah`).
  - `severe_illness_year` (Tahun?), `severe_illness_duration` (Berapa Lama?), `severe_illness_type` (Jenis Sakit?): **Wajib diisi** jika `Pernah`; otomatis di-set `null` jika `Tidak`.
- `has_traffic_accident`: Pernahkah Anda mengalami kecelakaan lalu lintas / yang lainnya? (`Tidak` / `Pernah`).
  - `traffic_accident_year` (Tahun?), `traffic_accident_type` (Kecelakaan Apa?), `traffic_accident_impact` (Akibat Kecelakaan?): **Wajib diisi** jika `Pernah`.
- `has_psychotest`: Pernahkah Anda mengikuti psikotest? (`Tidak` / `Pernah`).
  - `psychotest_year` (Tahun?), `psychotest_location` (Dimana?), `psychotest_purpose` (Keperluan?): **Wajib diisi** jika `Pernah`.
- `has_psychological_treatment`: Pernahkah Anda mendapatkan perawatan psikologi? (`Tidak` / `Pernah`).
- `has_military_training`: Pernahkah Anda mengikuti pelatihan militer / menwa? (`Tidak` / `Pernah`).
- `has_manipulated_data`: Pernahkah Anda memanipulasi data? (`Tidak` / `Pernah`).
- `has_misused_funds`: Pernahkah Anda menggunakan uang perusahaan / pelanggan? (`Tidak` / `Pernah`).
- `has_police_record`: Pernahkah Anda berurusan dengan polisi? (`Tidak` / `Pernah`) + `police_record_detail` (`apa?`, wajib jika `Pernah`).
- `has_drug_involvement`: Pernahkah Anda terlibat dengan obat-obatan terlarang? (`Tidak` / `Pernah`) + `drug_involvement_detail` (`apa?`, wajib jika `Pernah`).
- `likes_reading`: Apakah Anda senang membaca? (`Tidak` / `Iya`) + `favorite_reading` (`Bacaan yang disukai?`, wajib jika `Iya`).
- `work_principles_order`: Urutkan prinsip dasar Anda dalam bekerja (array 8 item berurutan 1–8: `Keahlian`, `Kedisiplinan`, `Kejujuran`, `Tanggung Jawab`, `Religiusitas`, `Sopan Santun`, `Komunikasi`, `Kerja Sama`).

### Section 7: Kontrak Kerja (`PUT .../contract`)
Menyesuaikan status kewarganegaraan karyawan pada Identitas Diri (`WNI` vs `WNA`), dengan kontrol akses level-field antara tanggal/fasilitas kontrak (`contract`) dan data penggajian (`payroll`):
- **Field Kontrak Umum (WNI & WNA — hak akses `contract`):** `contract_start_date` (Tanggal Masuk), `contract_end_date` (Tanggal Akhir, opsional untuk PKWTT).
- **Field Kontrak Khusus WNA (hak akses `contract`):** `leave_entitlement` (Cuti), `accommodation_allowance` (Nominal untuk bayar tiket pesawat), `facility_house` (Fasilitas Rumah), `facility_car` (Fasilitas Mobil) — otomatis dibersihkan ke `null`/`false` jika karyawan berstatus `WNI`.
- **Field Penggajian dalam Kontrak Kerja (hak akses `payroll` — `Super Admin` & `Payroll`):** `salary` (Gaji), `bank_name` (Nama Bank), `bank_account_number` (Nomor Rekening).

### Section 8: Status Karyawan (`PUT .../employment-status`)
- `employee_code`: ID Karyawan — **wajib tepat 9 digit angka** (`digits:9`, unique).
- `join_date`: Tanggal Masuk Bekerja (`date`).
- `resign_date`: Tanggal Berhenti Bekerja (`date`, nullable).
- `mpp_id`: Select dari Master MPP (`master_mpps` — 4 opsi: `Produksi`, `Engineering`, `Inspector QC`, `Lain-Lain` dengan flag `requires_custom_text`).
- `mpp_other` *(Kondisional)*: Teks bebas (`max:150`) — **wajib diisi** jika MPP yang dipilih memiliki `requires_custom_text === true` (`Lain-Lain`); otomatis di-set `null` bila memilih opsi lain.
- `job_title_id`: Select dari Master Jabatan (`master_job_titles` — 17 jabatan dari `Operator` s.d. `Admin`).
- `payroll_plant_id`: Cabang Penggajian — Select dari Master Plant (`master_plants`).
- `work_plant_id`: Lokasi Kerja — Select dari Master Plant (`master_plants`).
- `unit_plant_id`: Unit — Select dari Master Plant (`master_plants`: `DMST 1`, `DMST 2`, `DMST 3`).
- `is_blacklisted`: Black List — checklist (`boolean`, default `false`).

---

## Fitur 3: User Management (Admin Only)

- **Daftar User (`GET /users`):**
  - Header teks bergaris merah kiri dengan ringkasan total user, profil lengkap, belum lengkap, dan nonaktif.
  - Pencarian & Filter Kolom: Searchbar cepat (`q` ke nama, email, No KTP) serta multi-column sorting dengan siklus 3 kondisi (`Ascending` → `Descending` → Hapus urutan) + filter popover per kolom di `<th>` (`User/Karyawan`, `No KTP`, `Role`, `Status` dengan operator `string`; `Kelengkapan` dengan operator `number`; `Terdaftar` dengan operator `date`).
  - Tombol header: **Upload Excel**, **Ekspor Excel (Rekap)** (mengikuti parameter pencarian, filter kolom, dan sorting aktif), dan **+ Tambah User**.
- **CRUD Akun & Upload Excel HR (`create`, `store`, `import`, `edit`, `update`, `toggle-status`, `destroy`):**
  - Form **Tambah User (`GET /users/create`)** menggabungkan Informasi Akun Login + seluruh field sheet `Upload Data (HR)` (Identitas Dasar, Kontrak Kerja dinamis WNI/WNA, dan Status Karyawan termasuk `Unit`).
  - **Upload User via Excel (`GET /users/import`, `GET /users/import/template`, `POST /users/import`, `GET /users/import/errors/{token}`):** Mendukung *Partial Import* (baris valid langsung disimpan dengan auto-generate email `{ID KARYAWAN}@hris.local` jika kolom opsional `EMAIL` kosong, password default = `ID KARYAWAN`, dan kolom `ROLE` wajib diisi dari referensi **Master Role Pengguna** berdasarkan `UserRole`), serta menghasilkan file **Excel Error** (sel bermasalah ditandai warna merah + kolom `KETERANGAN ERROR`, terlindungi per akun pengekspor/anti-IDOR) yang bisa langsung diperbaiki dan di-upload ulang.
  - Proteksi: Admin dilarang menghapus, menonaktifkan, atau menurunkan role dirinya sendiri; juga dilarang menghapus/menonaktifkan satu-satunya Admin aktif tersisa.
  - Hard Delete (`destroy`) menghapus data profil + seluruh relasi + direktori file privat `storage/app/private/employees/{user_id}/`.
- **Detail & Edit Profil Karyawan:**
  - `GET /users/{user}/profile`: Tampilan read-only 8 section (mengikuti izin `read` role aktor) + preview Foto & modal Scan KTP/KK + tombol Edit, PDF, Excel.
  - `GET /users/{user}/profile/edit`: Form editor 8 section bersama (mengikuti matriks izin per role & section).
- **Ekspor Data:**
  - `GET /users/{user}/export/pdf`: Biodata 8 section bergaya formal Merah–Putih dengan foto ter-embed base64; section yang `read = false` bagi role pengekspor otomatis disembunyikan.
  - `GET /users/{user}/export/excel`: `.xlsx` 7 sheet untuk 1 karyawan (kolom/sheet di luar hak `read` aktor diganti `'-'` / dikosongkan).
  - `GET /users/export/excel`: `.xlsx` 7 sheet untuk seluruh user yang cocok dengan filter aktif (mengikuti hak `read` aktor).

---

## Fitur 4: Master Data Management (Admin Only)

Rute seragam: `/master-data/{type}` dengan 11 tab:
1. `genders` (Jenis Kelamin)
2. `religions` (Agama — mendukung flag `requires_custom_text`)
3. `nationalities` (Kewarganegaraan — mendukung flag `requires_country`)
4. `countries` (Negara WNA — 240 negara, pagination + search)
5. `ethnicities` (Suku Bangsa — 75 suku, pagination + search)
6. `marital-statuses` (Status)
7. `education-levels` (Pendidikan — 10 jenjang)
8. `occupations` (Pekerjaan — 108 pekerjaan, mendukung flag `requires_custom_text` untuk *Lainnya*)
9. `mpps` (MPP — mendukung flag `requires_custom_text` untuk *Lain-Lain*)
10. `job-titles` (Jabatan)
11. `plants` (Plant)

Operasi: List + Search + Pagination, Tambah, Edit, Toggle Aktif/Nonaktif, Hapus (diblokir ramah jika sedang dipakai pada `employee_profiles` atau `employee_family_members`).
