---
name: hris-domain
description: >-
  Panduan domain HRIS Dashboard (pendataan karyawan): 9 section My Profile & matriks
  izin 13 role sesuai Excel (User ID & Data Karyawan), 11 tabel Master Data Karyawan,
  aturan kondisional Agama Lainnya dan Negara WNA, auto CAPS LOCK nama keluarga,
  serta rumus kelengkapan profil. Gunakan saat menambah, mengubah, atau meninjau
  fitur profil karyawan, master data, atau ekspor PDF/Excel.
---

# HRIS Domain Rules

Sumber kebenaran domain: [PRD](../../docs/PRD.md), [FEATURES](../../docs/FEATURES.md), [DATABASE](../../docs/DATABASE.md).

## 1. Sembilan Section My Profile (Shared Karyawan & Admin) & RolePermissionMatrix

Selalu gunakan Action dan Blade partial bersama (`profiles.partials._editor`) untuk `/profile` dan `/users/{user}/profile/edit`. Hak akses (`upload`, `create`, `read`, `update`) setiap section bagi 13 role didefinisikan terpusat di `App\Support\RolePermissionMatrix` (mengacu Excel Sheet `User ID`, mengabaikan `Delete`) dan ditegakkan via `UserPolicy`, FormRequest `authorize()`, tab UI, serta filter ekspor PDF/Excel.

1. **Identitas Diri (`employee_profiles`)**: Foto (≤ 2MB), Nama (sync ke `users.name`), No KTP (16 digit `VARCHAR`), Scan KTP (≤ 2MB), No KK (16 digit) & Scan KK (≤ 2MB), No BPJS Kesehatan & Tenaga Kerja, Tempat/Tanggal Lahir, Alamat Domisili, No HP, Telp Rumah, Kontak Darurat (Nama/Telp/Hubungan), Jenis Kelamin, Agama (+ `religion_other` jika `requires_custom_text = true`), Kewarganegaraan (+ `country_id` jika `requires_country = true`), Suku Bangsa, Anak Nomor, Status, Tahun Menikah (`marriage_date`, selalu opsional).
2. **Susunan Keluarga (`employee_family_members`)**: Kelompok `asal` (`ayah`, `ibu`, `saudara`) dan `inti` (`pasangan`, `anak`).
   - **WAJIB:** Normalisasi `name` ke huruf kapital (`mb_strtoupper`) di Action & tampilkan `uppercase` di UI.
   - `gender_id` → `master_genders`, `education_level_id` → `master_education_levels`, `occupation_id` → `master_occupations` (+ `occupation_other` wajib diisi jika `requires_custom_text = true`, dibersihkan jadi `null` jika tidak).
3. **Pendidikan & Ketrampilan**: Pendidikan Formal (`employee_educations`), Kursus/Penataran (`employee_courses`), Bahasa Daerah & Asing (`employee_languages`).
4. **Riwayat Pekerjaan (`employee_work_histories`)**: Blok dinamis (Tahun Dari/Sampai, Perusahaan & Alamat, Jabatan, Gaji & Tunjangan, Alasan Berhenti).
5. **Kegiatan Lain (`employee_organizations`)**: Organisasi Politik/Sosial/Olah Raga/Kesenian/Kerohanian (Nama, Jenis, Tahun, Jabatan, Masih Aktif/Tidak).
6. **Keterangan Lain (`employee_profiles`)**: `weight_kg`, `is_smoker`, `has_vision_impairment` (+ `vision_impairment_detail`), `has_severe_illness` (+ `severe_illness_year`, `severe_illness_duration`, `severe_illness_type`), `has_traffic_accident` (+ tahun/jenis/akibat), `has_psychotest` (+ tahun/dimana/keperluan), `has_psychological_treatment`, `has_military_training`, `has_manipulated_data`, `has_misused_funds`, `has_police_record` (+ detail), `has_drug_involvement` (+ detail), `likes_reading` (+ `favorite_reading`), `work_principles_order` (urutan 8 prinsip bekerja).
7. **Kontrak Kerja (`employee_profiles`)**: `contract_start_date`, `contract_end_date`, serta field khusus `WNA` (`leave_entitlement`, `accommodation_allowance`, `facility_house`, `facility_car` — dibersihkan jadi `null`/`false` bila `WNI`).
8. **Penggajian (`employee_profiles`)**: `salary`, `bank_name`, `bank_account_number` (hanya `Super Admin` & `Payroll`).
9. **Status Karyawan (`employee_profiles`)**: `employee_code` (9 digit), `join_date`, `resign_date`, `mpp_id`, `job_title_id`, `payroll_plant_id`, `work_plant_id`, `is_blacklisted`.

## 2. Aturan Pembersihan Field Kondisional

- Jika `religion` bukan `requires_custom_text`, set `religion_other = null`.
- Jika `nationality` bukan `requires_country`, set `country_id = null`.
- Jika `has_vision_impairment === false`, set `vision_impairment_detail = null`.
- Jika `has_severe_illness === false`, set `severe_illness_year`, `severe_illness_duration`, `severe_illness_type`, `severe_illness_detail = null`.
- Jika `has_traffic_accident === false`, set `traffic_accident_year`, `traffic_accident_type`, `traffic_accident_impact = null`.
- Jika `has_psychotest === false`, set `psychotest_year`, `psychotest_location`, `psychotest_purpose = null`.
- Jika `has_police_record === false`, set `police_record_detail = null`.
- Jika `has_drug_involvement === false`, set `drug_involvement_detail = null`.
- Jika `likes_reading === false`, set `favorite_reading = null`.

## 3. Rumus Kelengkapan Profil (`ProfileCompletenessService`)

Dipanggil otomatis di setiap akhir Action simpan profil:
- Identitas Diri inti + kondisional valid + Foto + KTP: **55%**
- Susunan Keluarga ≥ 1 baris: **15%**
- Pendidikan Formal ≥ 1 baris: **15%**
- Keterangan Lain (Berat Badan + 3 pertanyaan kesehatan terisi): **15%**
- `is_profile_complete = ($percentage === 100)`.
- Riwayat Pekerjaan, Kursus, Bahasa, dan Kegiatan Lain bersifat opsional agar *fresh graduate* tetap bisa mencapai 100%.

## 4. Sebelas Tabel Master Data

`master_genders`, `master_religions`, `master_nationalities`, `master_countries`, `master_ethnicities`, `master_marital_statuses`, `master_education_levels`, `master_occupations`, `master_mpps`, `master_job_titles`, `master_plants`.
- Jangan izinkan hapus jika masih dipakai di `employee_profiles` atau `employee_family_members`.
- Pada dropdown edit profil, tampilkan semua opsi `is_active = true` **ditambah** ID yang sedang tersimpan di profil user agar nilai historis tidak hilang.
