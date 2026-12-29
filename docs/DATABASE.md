# Desain Database — HRIS Dashboard

**Engine:** MySQL 8+ (`hris_db` di lokal/produksi; SQLite `:memory:` pada PHPUnit).  
**Total Tabel Domain:** 18 tabel (1 `users` + 11 `master_*` + 6 `employee_*`).

---

## 1. Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o| employee_profiles : "has one"
    users ||--o{ employee_family_members : "has many"
    users ||--o{ employee_educations : "has many"
    users ||--o{ employee_courses : "has many"
    users ||--o{ employee_languages : "has many"
    users ||--o{ employee_work_histories : "has many"
    users ||--o{ employee_organizations : "has many"

    master_genders ||--o{ employee_profiles : "gender_id"
    master_genders ||--o{ employee_family_members : "gender_id"
    master_religions ||--o{ employee_profiles : "religion_id"
    master_nationalities ||--o{ employee_profiles : "nationality_id"
    master_countries ||--o{ employee_profiles : "country_id"
    master_ethnicities ||--o{ employee_profiles : "ethnicity_id"
    master_marital_statuses ||--o{ employee_profiles : "marital_status_id"
    master_education_levels ||--o{ employee_family_members : "education_level_id"
    master_occupations ||--o{ employee_family_members : "occupation_id"
```

---

## 2. Daftar Tabel & Skema Kolom

### 2.1 `users` (Modifikasi Tabel Bawaan Laravel)
| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `bigint unsigned` | PK | Auto-increment |
| `name` | `varchar(255)` | NOT NULL | Disinkronkan dengan `employee_profiles.full_name` |
| `email` | `varchar(255)` | UNIQUE, NOT NULL | Login credential |
| `password` | `varchar(255)` | NOT NULL | Bcrypt hash |
| `role` | `varchar(50)` | NOT NULL, default `'karyawan'`, INDEX | Cast ke `App\Enums\UserRole` (13 role dari Sheet `User ID`) |
| `is_active` | `boolean` | NOT NULL, default `true`, INDEX | Nonaktif = dilarang login |
| `remember_token` | `varchar(100)` | NULL | Remember me |
| `timestamps` | `timestamp` | NULL | `created_at`, `updated_at` |

---

### 2.2 Tujuh Tabel Master Data Karyawan

Semua tabel master memiliki struktur dasar seragam:
- `id` (`bigint unsigned`, PK)
- `name` (`varchar(150)`, UNIQUE, NOT NULL)
- `is_active` (`boolean`, default `true`, INDEX)
- `sort_order` (`smallint unsigned`, default `0`)
- `timestamps`

| Tabel | Kolom Tambahan | Jumlah Seed Awal |
|---|---|---|
| `master_genders` | — | 2 (`Laki-Laki`, `Perempuan`) |
| `master_religions` | `requires_custom_text` (`boolean`, default `false`) | 7 (`Islam`, `Kristen`, `Katholik`, `Hindu`, `Buddha`, `Konghucu`, `Lainnya` dengan flag `true`) |
| `master_nationalities` | `requires_country` (`boolean`, default `false`) | 2 (`WNI`, `WNA` dengan flag `true`) |
| `master_countries` | — | 240 negara (`Afghanistan` s.d. `Zimbabwe`) |
| `master_ethnicities` | — | 75 suku bangsa Indonesia unik dari Excel |
| `master_marital_statuses` | — | 4 (`Belum Menikah`, `Menikah`, `Cerai Hidup`, `Cerai Mati`) |
| `master_education_levels` | — | 10 (`Tidak / belum sekolah` s.d. `Strata III`) |
| `master_occupations` | `requires_custom_text` (`boolean`, default `false`) | 108 (`Belum/Tidak Bekerja` s.d. `Jiaosheng` + `Lainnya` dengan flag `true`) |
| `master_mpps` | `requires_custom_text` (`boolean`, default `false`) | 4 (`Produksi`, `Engineering`, `Inspector QC`, `Lain-Lain` dengan flag `true`) |
| `master_job_titles` | — | 17 (`Operator` s.d. `Admin`) |
| `master_plants` | — | 3 (`DMST 1`, `DMST 2`, `DMST 3`) |

---

### 2.3 `employee_profiles` (Section 1: Identitas Diri & Section 6: Keterangan Lain)
Relasi `1:1` terhadap `users` (`user_id` UNIQUE, `cascadeOnDelete()`). Semua FK ke tabel `master_*` menggunakan `restrictOnDelete()`.

| Kolom | Tipe | Constraint | Keterangan |
|---|---|---|---|
| `id` | `bigint unsigned` | PK | |
| `user_id` | `bigint unsigned` | FK → `users.id`, UNIQUE, CASCADE | Pemilik profil |
| `photo_path` | `varchar(255)` | NULL | Path disk `local` (`private`) |
| `full_name` | `varchar(255)` | NULL | Nama lengkap |
| `ktp_number` | `varchar(50)` | UNIQUE, NULL | WNI: 16 digit numerik; WNA: bebas format negara asal (maks. 50 karakter) |
| `ktp_path` | `varchar(255)` | NULL | Path scan KTP di disk `local` (`private`) |
| `kk_number` | `varchar(16)` | NULL | 16 digit Nomor Kartu Keluarga |
| `kk_path` | `varchar(255)` | NULL | Path scan KK di disk `local` (`private`) |
| `bpjs_kesehatan_number` | `varchar(30)` | NULL | Nomor BPJS Kesehatan |
| `bpjs_ketenagakerjaan_number` | `varchar(30)` | NULL | Nomor BPJS Tenaga Kerja |
| `birth_place` | `varchar(120)` | NULL | Tempat lahir |
| `birth_date` | `date` | NULL | Tanggal lahir |
| `domicile_address` | `text` | NULL | Alamat domisili |
| `phone_number` | `varchar(25)` | NULL | No HP |
| `home_phone` | `varchar(25)` | NULL | Telp rumah |
| `emergency_contact_name` | `varchar(255)` | NULL | Nama kontak darurat |
| `emergency_contact_phone` | `varchar(25)` | NULL | Telepon kontak darurat |
| `emergency_contact_relation` | `varchar(100)` | NULL | Hubungan kontak darurat |
| `gender_id` | `bigint unsigned` | FK → `master_genders.id`, NULL, RESTRICT | Jenis Kelamin |
| `religion_id` | `bigint unsigned` | FK → `master_religions.id`, NULL, RESTRICT | Agama |
| `religion_other` | `varchar(100)` | NULL | Diisi jika Agama = Lainnya |
| `nationality_id` | `bigint unsigned` | FK → `master_nationalities.id`, NULL, RESTRICT | Kewarganegaraan |
| `country_id` | `bigint unsigned` | FK → `master_countries.id`, NULL, RESTRICT | Negara asal jika WNA |
| `ethnicity_id` | `bigint unsigned` | FK → `master_ethnicities.id`, NULL, RESTRICT | Suku Bangsa |
| `child_order` | `tinyint unsigned` | NULL | Anak nomor ke- |
| `marital_status_id` | `bigint unsigned` | FK → `master_marital_statuses.id`, NULL, RESTRICT | Status Pernikahan |
| `marriage_date` | `date` | NULL | Tahun/Tanggal Menikah (opsional) |
| `weight_kg` | `decimal(5,1)` | NULL | Section 6: Berat Badan (KG) |
| `is_smoker` | `boolean` | NULL | Section 6: Merokok (Tidak/Iya) |
| `has_vision_impairment` | `boolean` | NULL | Section 6: Gangguan Penglihatan |
| `vision_impairment_detail` | `varchar(255)` | NULL | Keterangan minus/silinder/plus/lainnya |
| `has_severe_illness` | `boolean` | NULL | Section 6: Riwayat Sakit Berat/Dirawat RS |
| `severe_illness_year` | `smallint unsigned` | NULL | Tahun sakit berat |
| `severe_illness_duration` | `varchar(100)` | NULL | Berapa lama sakit berat |
| `severe_illness_type` | `varchar(255)` | NULL | Jenis sakit berat |
| `severe_illness_detail` | `text` | NULL | Ringkasan riwayat sakit berat |
| `has_traffic_accident` | `boolean` | NULL | Kecelakaan lalu lintas / lainnya |
| `traffic_accident_year` | `smallint unsigned` | NULL | Tahun kecelakaan |
| `traffic_accident_type` | `varchar(255)` | NULL | Jenis kecelakaan |
| `traffic_accident_impact` | `varchar(255)` | NULL | Akibat kecelakaan |
| `has_psychotest` | `boolean` | NULL | Mengikuti psikotest |
| `psychotest_year` | `smallint unsigned` | NULL | Tahun psikotest |
| `psychotest_location` | `varchar(255)` | NULL | Lokasi psikotest |
| `psychotest_purpose` | `varchar(255)` | NULL | Keperluan psikotest |
| `has_psychological_treatment` | `boolean` | NULL | Perawatan psikologi |
| `has_military_training` | `boolean` | NULL | Pelatihan militer / menwa |
| `has_manipulated_data` | `boolean` | NULL | Pernah memanipulasi data |
| `has_misused_funds` | `boolean` | NULL | Menggunakan uang perusahaan / pelanggan |
| `has_police_record` | `boolean` | NULL | Berurusan dengan polisi |
| `police_record_detail` | `varchar(500)` | NULL | Keterangan urusan polisi |
| `has_drug_involvement` | `boolean` | NULL | Terlibat obat-obatan terlarang |
| `drug_involvement_detail` | `varchar(500)` | NULL | Keterangan obat terlarang |
| `likes_reading` | `boolean` | NULL | Senang membaca |
| `favorite_reading` | `varchar(500)` | NULL | Bacaan yang disukai |
| `work_principles_order` | `json` | NULL | Urutan 8 prinsip dasar bekerja |
| `contract_start_date` | `date` | NULL | Section 7: Tanggal masuk kontrak |
| `contract_end_date` | `date` | NULL | Section 7: Tanggal akhir kontrak |
| `salary` | `decimal(15,2)` | NULL | Section 7 (Kontrak Kerja / hak akses `payroll`): Gaji |
| `leave_entitlement` | `varchar(100)` | NULL | Section 7: Cuti (khusus WNA) |
| `accommodation_allowance` | `decimal(15,2)` | NULL | Section 7: Nominal akomodasi tiket pesawat (khusus WNA) |
| `facility_house` | `boolean` | default `false` | Section 7: Fasilitas rumah (khusus WNA) |
| `facility_car` | `boolean` | default `false` | Section 7: Fasilitas mobil (khusus WNA) |
| `bank_name` | `varchar(100)` | NULL | Section 7 (Kontrak Kerja / hak akses `payroll`): Nama bank |
| `bank_account_number` | `varchar(50)` | NULL | Section 7 (Kontrak Kerja / hak akses `payroll`): Nomor rekening |
| `employee_code` | `varchar(9)` | UNIQUE, NULL | Section 8 (Status Karyawan): ID Karyawan (9 digit) |
| `join_date` | `date` | NULL | Section 8: Tanggal masuk bekerja |
| `resign_date` | `date` | NULL | Section 8: Tanggal berhenti bekerja |
| `mpp_id` | `bigint unsigned` | FK → `master_mpps.id`, NULL, RESTRICT | Section 8: MPP |
| `mpp_other` | `varchar(150)` | NULL | Section 8: Keterangan bebas jika memilih MPP `Lain-Lain` |
| `job_title_id` | `bigint unsigned` | FK → `master_job_titles.id`, NULL, RESTRICT | Section 8: Jabatan |
| `payroll_plant_id` | `bigint unsigned` | FK → `master_plants.id`, NULL, RESTRICT | Section 8: Cabang penggajian (Master Plant) |
| `work_plant_id` | `bigint unsigned` | FK → `master_plants.id`, NULL, RESTRICT | Section 8: Lokasi kerja (Master Plant) |
| `unit_plant_id` | `bigint unsigned` | FK → `master_plants.id`, NULL, RESTRICT | Section 8: Unit (Master Plant) |
| `payroll_branch` | `varchar(150)` | NULL | Cache nama plant cabang penggajian |
| `work_location` | `varchar(150)` | NULL | Cache nama plant lokasi kerja |
| `unit_name` | `varchar(150)` | NULL | Cache nama plant unit |
| `is_blacklisted` | `boolean` | default `false` | Section 8: Checklist Black List |
| `profile_completion_percentage` | `tinyint unsigned` | NOT NULL, default `0`, INDEX | Skor 0–100% |
| `is_profile_complete` | `boolean` | NOT NULL, default `false`, INDEX | `true` jika skor = 100% |
| `timestamps` | `timestamp` | NULL | |

---

### 2.4 Tabel Relasi 1:N Karyawan (Semua `user_id` FK → `users.id` dengan `cascadeOnDelete()`)

1. **`employee_family_members`** (Section 2: Susunan Keluarga)
   - `id`, `user_id`, `family_group` (`asal`|`inti`), `relation` (`ayah`|`ibu`|`saudara`|`pasangan`|`anak`), `sequence` (`tinyint unsigned`), `name` (`varchar(255)` — disimpan UPPERCASE), `gender_id` (FK `master_genders`, NULL, RESTRICT), `age` (`tinyint unsigned`, NULL), `education_level_id` (FK `master_education_levels`, NULL, RESTRICT), `occupation` (`varchar(150)`, NULL), `marital_status` (`varchar(10)` — `M`|`BM`, NULL), `timestamps`.
2. **`employee_educations`** (Section 3A: Pendidikan Formal)
   - `id`, `user_id`, `level` (`varchar(30)` — Enum `SD`, `SMP`, `SLTA`, `AKADEMI`, `UNIVERSITAS`, `PASCA SARJANA`), `school_name` (`varchar(255)`), `major` (`varchar(150)`, NULL), `gpa` (`varchar(20)`, NULL), `start_year` (`smallint unsigned`, NULL), `end_year` (`smallint unsigned`, NULL), `sort_order` (`tinyint unsigned`), `timestamps`.
3. **`employee_courses`** (Section 3B: Kursus / Penataran)
   - `id`, `user_id`, `course_name` (`varchar(255)`), `year` (`smallint unsigned`, NULL), `duration` (`varchar(100)`, NULL), `certificate_status` (`varchar(20)` — Enum `berijazah`|`tidak`), `funded_by` (`varchar(150)`, NULL), `timestamps`.
4. **`employee_languages`** (Section 3C: Bahasa Daerah & Asing)
   - `id`, `user_id`, `type` (`varchar(20)` — Enum `daerah`|`asing`), `language_name` (`varchar(100)`), `proficiency` (`varchar(20)` — Enum `aktif`|`pasif`), `timestamps`.
5. **`employee_work_histories`** (Section 4: Riwayat Pekerjaan)
   - `id`, `user_id`, `start_year` (`smallint unsigned`), `end_year` (`smallint unsigned`, NULL), `company_name_address` (`text`), `position` (`varchar(150)`), `salary_and_benefits` (`varchar(255)`, NULL), `reason_for_leaving` (`text`, NULL), `sort_order` (`tinyint unsigned`), `timestamps`.
6. **`employee_organizations`** (Section 5: Kegiatan Lain / Organisasi)
   - `id`, `user_id`, `organization_name` (`varchar(255)`), `type` (`varchar(100)`, NULL), `year` (`smallint unsigned`, NULL), `position` (`varchar(150)`, NULL), `is_active` (`boolean`, default `false`), `timestamps`.

---

## 3. Daftar PHP 8.3 Enums (`app/Enums/`)

- `UserRole`:
  - **Akses Admin** (*My Profile*, *User Management*, *Master Data Management*): `super_admin` (Super Admin), `it_division` (IT Division), `hr_manager` (HR Manager), `personalia` (Personalia), `admin_personalia` (Admin Personalia)
  - **Akses My Profile saja**: `owner` (Owner), `direktur` (Direktur), `koordinator_akunting` (Koordinator Akunting), `vp_scm` (VP SCM), `vp_quality` (VP Quality), `factory_manager` (Factory Manager), `payroll` (Payroll), `karyawan` (Karyawan)
- `ProfileSection`: `identity`, `family`, `education`, `work`, `organizations`, `additional`, `contract`, `payroll`, `employment` (izin CRUD/Upload dikendalikan oleh `App\Support\RolePermissionMatrix`)
- `FamilyGroup`: `asal`, `inti`
- `FamilyRelation`: `ayah`, `ibu`, `saudara`, `pasangan`, `anak`
- `FamilyMaritalStatus`: `M` (Menikah), `BM` (Belum Menikah)
- `EducationLevel`: `SD`, `SMP`, `SLTA`, `AKADEMI`, `UNIVERSITAS`, `PASCA SARJANA`
- `CertificateStatus`: `berijazah`, `tidak`
- `LanguageType`: `daerah`, `asing`
- `LanguageProficiency`: `aktif`, `pasif`
