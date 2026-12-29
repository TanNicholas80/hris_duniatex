<?php

declare(strict_types=1);

namespace App\Services\Exports;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\RolePermissionMatrix;
use Illuminate\Database\Eloquent\Collection;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\EmptyCell;
use OpenSpout\Common\Entity\Cell\NumericCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeExcelExportService
{
    /**
     * @param  Collection<int, User>  $users
     */
    public function download(Collection $users, string $filename, ?User $actor = null): StreamedResponse
    {
        $permissions = $actor !== null
            ? RolePermissionMatrix::forRole($actor->role)
            : RolePermissionMatrix::forRole(UserRole::SuperAdmin);
        $users->loadMissing([
            'profile.gender',
            'profile.religion',
            'profile.nationality',
            'profile.country',
            'profile.ethnicity',
            'profile.maritalStatus',
            'profile.mpp',
            'profile.jobTitle',
            'profile.payrollPlant',
            'profile.workPlant',
            'profile.unitPlant',
            'familyMembers.gender',
            'familyMembers.educationLevel',
            'familyMembers.occupationMaster',
            'educations',
            'courses',
            'languages',
            'workHistories',
            'organizations',
        ]);

        return response()->streamDownload(function () use ($users, $permissions): void {
            $tmpFile = tempnam(sys_get_temp_dir(), 'hris_xlsx_');
            $xlsxPath = $tmpFile.'.xlsx';
            @rename($tmpFile, $xlsxPath);

            try {
                $writer = new Writer;
                $writer->openToFile($xlsxPath);

                // Sheet 1: Identitas & Keterangan
                $writer->getCurrentSheet()->setName('Identitas & Keterangan');
                $writer->addRow($this->safeRow([
                    'Nama', 'Email', 'Role', 'Status Akun', 'Kelengkapan (%)',
                    'No KTP', 'No KK', 'No BPJS Kesehatan', 'No BPJS Tenaga Kerja', 'Tempat Lahir', 'Tanggal Lahir', 'Alamat Domisili',
                    'No HP', 'Telp Rumah', 'Kontak Darurat - Nama', 'Kontak Darurat - Telp', 'Kontak Darurat - Hubungan',
                    'Jenis Kelamin', 'Agama', 'Kewarganegaraan', 'Suku Bangsa', 'Anak Nomor', 'Status Pernikahan', 'Tanggal Menikah',
                    'Berat Badan (KG)', 'Merokok', 'Gangguan Penglihatan', 'Keterangan Penglihatan',
                    'Riwayat Sakit Berat', 'Sakit Berat - Tahun', 'Sakit Berat - Lama', 'Sakit Berat - Jenis',
                    'Kecelakaan', 'Kecelakaan - Tahun', 'Kecelakaan - Jenis', 'Kecelakaan - Akibat',
                    'Psikotest', 'Psikotest - Tahun', 'Psikotest - Dimana', 'Psikotest - Keperluan',
                    'Perawatan Psikologi', 'Pelatihan Militer/Menwa', 'Memanipulasi Data', 'Menggunakan Uang Perusahaan/Pelanggan',
                    'Berurusan dengan Polisi', 'Keterangan Polisi',
                    'Obat Terlarang', 'Keterangan Obat Terlarang',
                    'Senang Membaca', 'Bacaan yang Disukai',
                    'Urutan Prinsip Dasar Bekerja',
                    'Kontrak - Tgl Masuk', 'Kontrak - Tgl Akhir', 'Kontrak - Gaji', 'Kontrak - Cuti (WNA)',
                    'Kontrak - Akomodasi Tiket (WNA)', 'Kontrak - Fasilitas Rumah', 'Kontrak - Fasilitas Mobil',
                    'Kontrak - Nama Bank', 'Kontrak - No Rekening',
                    'ID Karyawan (9 Digit)', 'Tgl Masuk Bekerja', 'Tgl Berhenti Bekerja',
                    'MPP', 'Jabatan', 'Cabang Penggajian', 'Lokasi Kerja', 'Unit', 'Black List',
                ]));

                foreach ($users as $user) {
                    $p = $user->profile;
                    $writer->addRow($this->safeRow([
                        $p?->full_name ?? $user->name,
                        $user->email,
                        $user->role->label(),
                        $user->is_active ? 'Aktif' : 'Nonaktif',
                        $p?->profile_completion_percentage ?? 0,
                        ($permissions['identity']['read'] ?? false) ? ($p?->ktp_number ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->kk_number ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->bpjs_kesehatan_number ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->bpjs_ketenagakerjaan_number ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->birth_place ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->birth_date?->format('Y-m-d') ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->domicile_address ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->phone_number ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->home_phone ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->emergency_contact_name ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->emergency_contact_phone ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->emergency_contact_relation ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->gender?->name ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->religionDisplay() ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->nationalityDisplay() ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->ethnicity?->name ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->child_order ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->maritalStatus?->name ?? '-') : '-',
                        ($permissions['identity']['read'] ?? false) ? ($p?->marriage_date?->format('Y-m-d') ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->weight_kg ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->is_smoker === null ? '-' : ($p->is_smoker ? 'Iya' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_vision_impairment === null ? '-' : ($p->has_vision_impairment ? 'Iya' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->vision_impairment_detail ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_severe_illness === null ? '-' : ($p->has_severe_illness ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->severe_illness_year ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->severe_illness_duration ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->severe_illness_type ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_traffic_accident === null ? '-' : ($p->has_traffic_accident ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->traffic_accident_year ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->traffic_accident_type ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->traffic_accident_impact ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_psychotest === null ? '-' : ($p->has_psychotest ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->psychotest_year ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->psychotest_location ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->psychotest_purpose ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_psychological_treatment === null ? '-' : ($p->has_psychological_treatment ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_military_training === null ? '-' : ($p->has_military_training ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_manipulated_data === null ? '-' : ($p->has_manipulated_data ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_misused_funds === null ? '-' : ($p->has_misused_funds ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_police_record === null ? '-' : ($p->has_police_record ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->police_record_detail ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->has_drug_involvement === null ? '-' : ($p->has_drug_involvement ? 'Pernah' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->drug_involvement_detail ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->likes_reading === null ? '-' : ($p->likes_reading ? 'Iya' : 'Tidak')) : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->favorite_reading ?? '-') : '-',
                        ($permissions['additional']['read'] ?? false) ? ($p?->workPrinciplesDisplay() ?? '-') : '-',
                        ($permissions['contract']['read'] ?? false) ? ($p?->contract_start_date?->format('Y-m-d') ?? '-') : '-',
                        ($permissions['contract']['read'] ?? false) ? ($p?->contract_end_date?->format('Y-m-d') ?? '-') : '-',
                        ($permissions['payroll']['read'] ?? false) ? ($p?->salary ?? '-') : '-',
                        ($permissions['contract']['read'] ?? false) ? ($p?->leave_entitlement ?? '-') : '-',
                        ($permissions['contract']['read'] ?? false) ? ($p?->accommodation_allowance ?? '-') : '-',
                        ($permissions['contract']['read'] ?? false) ? ($p?->facility_house ? 'Ya' : 'Tidak') : '-',
                        ($permissions['contract']['read'] ?? false) ? ($p?->facility_car ? 'Ya' : 'Tidak') : '-',
                        ($permissions['payroll']['read'] ?? false) ? ($p?->bank_name ?? '-') : '-',
                        ($permissions['payroll']['read'] ?? false) ? ($p?->bank_account_number ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->employee_code ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->join_date?->format('Y-m-d') ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->resign_date?->format('Y-m-d') ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->mppDisplay() ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->jobTitle?->name ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->payrollPlant?->name ?? $p?->payroll_branch ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->workPlant?->name ?? $p?->work_location ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->unitPlant?->name ?? $p?->unit_name ?? '-') : '-',
                        ($permissions['employment']['read'] ?? false) ? ($p?->is_blacklisted ? 'Ya' : 'Tidak') : '-',
                    ]));
                }

                // Sheet 2: Susunan Keluarga
                $writer->addNewSheetAndMakeItCurrent()->setName('Susunan Keluarga');
                $writer->addRow($this->safeRow([
                    'Nama Karyawan', 'No KTP', 'Kelompok', 'Hubungan', 'Nama Anggota',
                    'Jenis Kelamin', 'Usia', 'Pendidikan', 'Pekerjaan', 'M/BM',
                ]));
                if ($permissions['family']['read'] ?? false) {
                    foreach ($users as $user) {
                        foreach ($user->familyMembers as $m) {
                            $writer->addRow($this->safeRow([
                                $user->profile?->full_name ?? $user->name,
                                ($permissions['identity']['read'] ?? false) ? ($user->profile?->ktp_number ?? '-') : '-',
                                $m->family_group->label(),
                                $m->relation->label(),
                                $m->name,
                                $m->gender?->name ?? '-',
                                $m->age ?? '-',
                                $m->educationLevel?->name ?? '-',
                                $m->occupationDisplay() ?? '-',
                                $m->marital_status?->value ?? '-',
                            ]));
                        }
                    }
                }

                // Sheet 3: Pendidikan Formal
                $writer->addNewSheetAndMakeItCurrent()->setName('Pendidikan Formal');
                $writer->addRow($this->safeRow([
                    'Nama Karyawan', 'No KTP', 'Jenjang', 'Sekolah / Institusi', 'Jurusan', 'IPK / Nilai', 'Tahun Masuk', 'Tahun Lulus',
                ]));
                if ($permissions['education']['read'] ?? false) {
                    foreach ($users as $user) {
                        foreach ($user->educations as $edu) {
                            $writer->addRow($this->safeRow([
                                $user->profile?->full_name ?? $user->name,
                                ($permissions['identity']['read'] ?? false) ? ($user->profile?->ktp_number ?? '-') : '-',
                                $edu->level->label(),
                                $edu->school_name,
                                $edu->major ?? '-',
                                $edu->gpa ?? '-',
                                $edu->start_year ?? '-',
                                $edu->end_year ?? '-',
                            ]));
                        }
                    }
                }

                // Sheet 4: Kursus & Penataran
                $writer->addNewSheetAndMakeItCurrent()->setName('Kursus & Penataran');
                $writer->addRow($this->safeRow([
                    'Nama Karyawan', 'No KTP', 'Jenis Kursus / Penataran', 'Tahun', 'Lama Kursus', 'Keterangan', 'Dibiayai Oleh',
                ]));
                if ($permissions['education']['read'] ?? false) {
                    foreach ($users as $user) {
                        foreach ($user->courses as $course) {
                            $writer->addRow($this->safeRow([
                                $user->profile?->full_name ?? $user->name,
                                ($permissions['identity']['read'] ?? false) ? ($user->profile?->ktp_number ?? '-') : '-',
                                $course->course_name,
                                $course->year ?? '-',
                                $course->duration ?? '-',
                                $course->certificate_status->label(),
                                $course->funded_by ?? '-',
                            ]));
                        }
                    }
                }

                // Sheet 5: Bahasa
                $writer->addNewSheetAndMakeItCurrent()->setName('Bahasa');
                $writer->addRow($this->safeRow([
                    'Nama Karyawan', 'No KTP', 'Kategori', 'Bahasa', 'Penguasaan',
                ]));
                if ($permissions['education']['read'] ?? false) {
                    foreach ($users as $user) {
                        foreach ($user->languages as $lang) {
                            $writer->addRow($this->safeRow([
                                $user->profile?->full_name ?? $user->name,
                                ($permissions['identity']['read'] ?? false) ? ($user->profile?->ktp_number ?? '-') : '-',
                                $lang->type->label(),
                                $lang->language_name,
                                $lang->proficiency->label(),
                            ]));
                        }
                    }
                }

                // Sheet 6: Riwayat Pekerjaan
                $writer->addNewSheetAndMakeItCurrent()->setName('Riwayat Pekerjaan');
                $writer->addRow($this->safeRow([
                    'Nama Karyawan', 'No KTP', 'Tahun Dari', 'Tahun Sampai', 'Nama & Alamat Perusahaan', 'Jabatan', 'Gaji & Tunjangan', 'Alasan Berhenti',
                ]));
                if ($permissions['work']['read'] ?? false) {
                    foreach ($users as $user) {
                        foreach ($user->workHistories as $work) {
                            $writer->addRow($this->safeRow([
                                $user->profile?->full_name ?? $user->name,
                                ($permissions['identity']['read'] ?? false) ? ($user->profile?->ktp_number ?? '-') : '-',
                                $work->start_year,
                                $work->end_year ?? 'Sekarang',
                                $work->company_name_address,
                                $work->position,
                                $work->salary_and_benefits ?? '-',
                                $work->reason_for_leaving ?? '-',
                            ]));
                        }
                    }
                }

                // Sheet 7: Kegiatan Lain
                $writer->addNewSheetAndMakeItCurrent()->setName('Kegiatan Lain');
                $writer->addRow($this->safeRow([
                    'Nama Karyawan', 'No KTP', 'Nama Organisasi', 'Jenis', 'Tahun', 'Jabatan', 'Masih Aktif',
                ]));
                if ($permissions['organizations']['read'] ?? false) {
                    foreach ($users as $user) {
                        foreach ($user->organizations as $org) {
                            $writer->addRow($this->safeRow([
                                $user->profile?->full_name ?? $user->name,
                                ($permissions['identity']['read'] ?? false) ? ($user->profile?->ktp_number ?? '-') : '-',
                                $org->organization_name,
                                $org->type ?? '-',
                                $org->year ?? '-',
                                $org->position ?? '-',
                                $org->is_active ? 'Aktif' : 'Tidak',
                            ]));
                        }
                    }
                }

                $writer->close();

                $stream = fopen($xlsxPath, 'rb');
                if ($stream !== false) {
                    fpassthru($stream);
                    fclose($stream);
                }
            } finally {
                @unlink($xlsxPath);
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Build a spreadsheet row using explicit non-formula cells and neutralize
     * spreadsheet formula prefixes (=, +, -, @, tab, CR) on untrusted strings.
     *
     * @param  array<int, int|float|string|null>  $values
     */
    private function safeRow(array $values): Row
    {
        $cells = array_map(static function (int|float|string|null $value): Cell {
            if ($value === null || $value === '') {
                return new EmptyCell('', null);
            }

            if (is_int($value) || is_float($value)) {
                return new NumericCell($value, null);
            }

            $stringValue = (string) $value;
            if ($stringValue !== '-' && preg_match('/^[=+\-@\t\r]/', $stringValue) === 1) {
                $stringValue = "'".$stringValue;
            }

            return new StringCell($stringValue, null);
        }, $values);

        return new Row(array_values($cells));
    }
}
