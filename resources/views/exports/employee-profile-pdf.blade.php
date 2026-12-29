<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Biodata Karyawan — {{ $user->name }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #0f172a; margin: 0; padding: 18px; }
        .header { background-color: #c81e1e; color: #ffffff; padding: 14px 18px; border-radius: 6px; margin-bottom: 14px; }
        .header h1 { margin: 0; font-size: 16px; letter-spacing: 0.5px; }
        .header p { margin: 3px 0 0; font-size: 10px; color: #fee2e2; }
        .section-title { background: #fef2f2; border-left: 4px solid #c81e1e; color: #9b1c1c; font-weight: bold; padding: 5px 8px; margin: 12px 0 6px; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f8fafc; font-weight: bold; color: #334155; }
        .kv td.label { width: 28%; background: #f8fafc; font-weight: bold; color: #334155; }
        .photo-box { text-align: right; vertical-align: top; width: 105px; border: none; }
        .photo-box img { width: 92px; height: 115px; object-fit: cover; border: 1px solid #cbd5e1; border-radius: 4px; }
        .no-border td { border: none; padding: 0; }
        .muted { color: #64748b; font-style: italic; }
    </style>
</head>
<body>
    <div class="header">
        <h1>BIODATA KARYAWAN — HRIS DASHBOARD</h1>
        <p>{{ $profile?->full_name ?? $user->name }} | {{ $user->email }} | Dicetak: {{ date('d/m/Y H:i') }}</p>
    </div>

    @if ($permissions['identity']['read'] ?? false)
        <div class="section-title">1. IDENTITAS DIRI</div>
        <table class="no-border">
            <tr>
                <td style="padding-right: 10px;">
                    <table class="kv">
                        <tr><td class="label">Nama Lengkap</td><td>{{ $profile?->full_name ?? $user->name }}</td></tr>
                        <tr><td class="label">No KTP</td><td>{{ $profile?->ktp_number ?? '-' }}</td></tr>
                        <tr><td class="label">No KK</td><td>{{ $profile?->kk_number ?? '-' }}</td></tr>
                        <tr><td class="label">No BPJS Kesehatan</td><td>{{ $profile?->bpjs_kesehatan_number ?? '-' }}</td></tr>
                        <tr><td class="label">No BPJS Tenaga Kerja</td><td>{{ $profile?->bpjs_ketenagakerjaan_number ?? '-' }}</td></tr>
                        <tr><td class="label">Tempat, Tanggal Lahir</td><td>{{ $profile?->birth_place ?? '-' }}, {{ $profile?->birth_date?->format('d/m/Y') ?? '-' }}</td></tr>
                        <tr><td class="label">Jenis Kelamin</td><td>{{ $profile?->gender?->name ?? '-' }}</td></tr>
                        <tr><td class="label">Agama</td><td>{{ $profile?->religionDisplay() ?? '-' }}</td></tr>
                        <tr><td class="label">Kewarganegaraan</td><td>{{ $profile?->nationalityDisplay() ?? '-' }}</td></tr>
                        <tr><td class="label">Suku Bangsa</td><td>{{ $profile?->ethnicity?->name ?? '-' }}</td></tr>
                        <tr><td class="label">Anak Nomor</td><td>{{ $profile?->child_order ?? '-' }}</td></tr>
                        <tr><td class="label">Status / Tgl Menikah</td><td>{{ $profile?->maritalStatus?->name ?? '-' }} {{ $profile?->marriage_date ? '('.$profile->marriage_date->format('d/m/Y').')' : '' }}</td></tr>
                        <tr><td class="label">No HP / Telp Rumah</td><td>{{ $profile?->phone_number ?? '-' }} / {{ $profile?->home_phone ?? '-' }}</td></tr>
                        <tr><td class="label">Alamat Domisili</td><td>{{ $profile?->domicile_address ?? '-' }}</td></tr>
                        <tr><td class="label">Kontak Darurat (Keluarga)</td><td>{{ $profile?->emergency_contact_name ?? '-' }} ({{ $profile?->emergency_contact_relation ?? '-' }}) - {{ $profile?->emergency_contact_phone ?? '-' }}</td></tr>
                    </table>
                </td>
                @if ($photoDataUri)
                    <td class="photo-box"><img src="{{ $photoDataUri }}" alt="Foto Karyawan"></td>
                @endif
            </tr>
        </table>
    @endif

    @if ($permissions['family']['read'] ?? false)
        <div class="section-title">2. SUSUNAN KELUARGA</div>
        <table>
            <thead>
                <tr><th>Kelompok</th><th>Hubungan</th><th>Nama</th><th>L/P</th><th>Usia</th><th>Pendidikan</th><th>Pekerjaan</th><th>M/BM</th></tr>
            </thead>
            <tbody>
                @forelse ($user->familyMembers as $m)
                    <tr>
                        <td>{{ $m->family_group->label() }}</td>
                        <td>{{ $m->relation->label() }}</td>
                        <td><strong>{{ $m->name }}</strong></td>
                        <td>{{ $m->gender?->name ?? '-' }}</td>
                        <td>{{ $m->age ?? '-' }}</td>
                        <td>{{ $m->educationLevel?->name ?? '-' }}</td>
                        <td>{{ $m->occupationDisplay() ?? '-' }}</td>
                        <td>{{ $m->marital_status?->value ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">Belum ada data susunan keluarga.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if ($permissions['education']['read'] ?? false)
        <div class="section-title">3. PENDIDIKAN &amp; KETRAMPILAN</div>
        <table>
            <thead><tr><th>Jenjang</th><th>Sekolah / Institusi</th><th>Jurusan</th><th>IPK</th><th>Masuk</th><th>Lulus</th></tr></thead>
            <tbody>
                @forelse ($user->educations as $edu)
                    <tr>
                        <td>{{ $edu->level->label() }}</td>
                        <td>{{ $edu->school_name }}</td>
                        <td>{{ $edu->major ?? '-' }}</td>
                        <td>{{ $edu->gpa ?? '-' }}</td>
                        <td>{{ $edu->start_year ?? '-' }}</td>
                        <td>{{ $edu->end_year ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">Belum ada data pendidikan formal.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table>
            <thead><tr><th>Kursus / Penataran</th><th>Tahun</th><th>Lama</th><th>Keterangan</th><th>Dibiayai Oleh</th></tr></thead>
            <tbody>
                @forelse ($user->courses as $c)
                    <tr>
                        <td>{{ $c->course_name }}</td>
                        <td>{{ $c->year ?? '-' }}</td>
                        <td>{{ $c->duration ?? '-' }}</td>
                        <td>{{ $c->certificate_status->label() }}</td>
                        <td>{{ $c->funded_by ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Tidak ada data kursus.</td></tr>
                @endforelse
            </tbody>
        </table>

        <table>
            <thead><tr><th>Kategori Bahasa</th><th>Nama Bahasa</th><th>Penguasaan</th></tr></thead>
            <tbody>
                @forelse ($user->languages as $l)
                    <tr>
                        <td>{{ $l->type->label() }}</td>
                        <td>{{ $l->language_name }}</td>
                        <td>{{ $l->proficiency->label() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">Tidak ada data bahasa.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if ($permissions['work']['read'] ?? false)
        <div class="section-title">4. RIWAYAT PEKERJAAN / PENGALAMAN</div>
        <table>
            <thead><tr><th>Tahun</th><th>Nama &amp; Alamat Perusahaan</th><th>Jabatan</th><th>Gaji &amp; Tunjangan</th><th>Alasan Berhenti</th></tr></thead>
            <tbody>
                @forelse ($user->workHistories as $w)
                    <tr>
                        <td>{{ $w->start_year }} - {{ $w->end_year ?? 'Sekarang' }}</td>
                        <td>{{ $w->company_name_address }}</td>
                        <td>{{ $w->position }}</td>
                        <td>{{ $w->salary_and_benefits ?? '-' }}</td>
                        <td>{{ $w->reason_for_leaving ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Tidak ada data riwayat pekerjaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if ($permissions['organizations']['read'] ?? false)
        <div class="section-title">5. KEGIATAN LAIN (ORGANISASI)</div>
        <table>
            <thead><tr><th>Nama Organisasi</th><th>Jenis</th><th>Tahun</th><th>Jabatan</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($user->organizations as $o)
                    <tr>
                        <td>{{ $o->organization_name }}</td>
                        <td>{{ $o->type ?? '-' }}</td>
                        <td>{{ $o->year ?? '-' }}</td>
                        <td>{{ $o->position ?? '-' }}</td>
                        <td>{{ $o->is_active ? 'Aktif' : 'Tidak' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Tidak ada data organisasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    @if ($permissions['additional']['read'] ?? false)
        <div class="section-title">6. KETERANGAN LAIN</div>
        <table class="kv">
            <tr><td class="label">Berat Badan (KG)</td><td>{{ $profile?->weight_kg ? $profile->weight_kg.' KG' : '-' }}</td></tr>
            <tr><td class="label">Apakah Anda Merokok?</td><td>{{ $profile?->is_smoker === null ? '-' : ($profile->is_smoker ? 'Iya' : 'Tidak') }}</td></tr>
            <tr><td class="label">Gangguan Penglihatan</td><td>{{ $profile?->has_vision_impairment === null ? '-' : ($profile->has_vision_impairment ? 'Iya ('.$profile->vision_impairment_detail.')' : 'Tidak') }}</td></tr>
            <tr><td class="label">Sakit Berat / Rawat Inap</td><td>{{ $profile?->severeIllnessDisplay() ?? '-' }}</td></tr>
            <tr><td class="label">Kecelakaan Lalu Lintas / Lainnya</td><td>{{ $profile?->trafficAccidentDisplay() ?? '-' }}</td></tr>
            <tr><td class="label">Mengikuti Psikotest</td><td>{{ $profile?->psychotestDisplay() ?? '-' }}</td></tr>
            <tr><td class="label">Perawatan Psikologi</td><td>{{ $profile?->has_psychological_treatment === null ? '-' : ($profile->has_psychological_treatment ? 'Pernah' : 'Tidak') }}</td></tr>
            <tr><td class="label">Pelatihan Militer / Menwa</td><td>{{ $profile?->has_military_training === null ? '-' : ($profile->has_military_training ? 'Pernah' : 'Tidak') }}</td></tr>
            <tr><td class="label">Memanipulasi Data</td><td>{{ $profile?->has_manipulated_data === null ? '-' : ($profile->has_manipulated_data ? 'Pernah' : 'Tidak') }}</td></tr>
            <tr><td class="label">Menggunakan Uang Perusahaan / Pelanggan</td><td>{{ $profile?->has_misused_funds === null ? '-' : ($profile->has_misused_funds ? 'Pernah' : 'Tidak') }}</td></tr>
            <tr><td class="label">Berurusan dengan Polisi</td><td>{{ $profile?->has_police_record === null ? '-' : ($profile->has_police_record ? 'Pernah ('.$profile->police_record_detail.')' : 'Tidak') }}</td></tr>
            <tr><td class="label">Terlibat Obat-Obatan Terlarang</td><td>{{ $profile?->has_drug_involvement === null ? '-' : ($profile->has_drug_involvement ? 'Pernah ('.$profile->drug_involvement_detail.')' : 'Tidak') }}</td></tr>
            <tr><td class="label">Senang Membaca</td><td>{{ $profile?->likes_reading === null ? '-' : ($profile->likes_reading ? 'Iya ('.$profile->favorite_reading.')' : 'Tidak') }}</td></tr>
            <tr><td class="label">Urutan Prinsip Dasar Bekerja</td><td>{{ $profile?->workPrinciplesDisplay() ?? '-' }}</td></tr>
        </table>
    @endif

    @if (($permissions['contract']['read'] ?? false) || ($permissions['payroll']['read'] ?? false))
        <div class="section-title">7. KONTRAK KERJA ({{ $profile?->nationality?->requires_country ? 'WNA' : 'WNI' }})</div>
        <table class="kv">
            @if ($permissions['contract']['read'] ?? false)
                <tr><td class="label">Tanggal Masuk / Akhir</td><td>{{ $profile?->contract_start_date?->format('d/m/Y') ?? '-' }} s.d. {{ $profile?->contract_end_date?->format('d/m/Y') ?? 'Tetap' }}</td></tr>
                @if ($profile?->nationality?->requires_country)
                    <tr><td class="label">Cuti</td><td>{{ $profile?->leave_entitlement ?? '-' }}</td></tr>
                    <tr><td class="label">Akomodasi Tiket Pesawat</td><td>{{ $profile?->accommodation_allowance !== null ? 'Rp '.number_format($profile->accommodation_allowance, 0, ',', '.') : '-' }}</td></tr>
                    <tr><td class="label">Fasilitas</td><td>Rumah: {{ $profile?->facility_house ? 'Ya' : 'Tidak' }} | Mobil: {{ $profile?->facility_car ? 'Ya' : 'Tidak' }}</td></tr>
                @endif
            @endif
            @if ($permissions['payroll']['read'] ?? false)
                <tr><td class="label">Gaji</td><td>{{ $profile?->salary !== null ? 'Rp '.number_format($profile->salary, 0, ',', '.') : '-' }}</td></tr>
                <tr><td class="label">Nama Bank &amp; No Rekening</td><td>{{ $profile?->bank_name ?? '-' }} / {{ $profile?->bank_account_number ?? '-' }}</td></tr>
            @endif
        </table>
    @endif

    @if ($permissions['employment']['read'] ?? false)
        <div class="section-title">8. STATUS KARYAWAN</div>
        <table class="kv">
            <tr><td class="label">ID Karyawan (9 Digit)</td><td>{{ $profile?->employee_code ?? '-' }}</td></tr>
            <tr><td class="label">Tanggal Masuk / Berhenti Bekerja</td><td>{{ $profile?->join_date?->format('d/m/Y') ?? '-' }} / {{ $profile?->resign_date?->format('d/m/Y') ?? '-' }}</td></tr>
            <tr><td class="label">MPP / Jabatan</td><td>{{ $profile?->mppDisplay() ?? '-' }} / {{ $profile?->jobTitle?->name ?? '-' }}</td></tr>
            <tr><td class="label">Cabang Penggajian</td><td>{{ $profile?->payrollPlant?->name ?? $profile?->payroll_branch ?? '-' }}</td></tr>
            <tr><td class="label">Lokasi Kerja</td><td>{{ $profile?->workPlant?->name ?? $profile?->work_location ?? '-' }}</td></tr>
            <tr><td class="label">Unit</td><td>{{ $profile?->unitPlant?->name ?? $profile?->unit_name ?? '-' }}</td></tr>
            <tr><td class="label">Black List</td><td>{{ $profile?->is_blacklisted ? 'Ya' : 'Tidak' }}</td></tr>
        </table>
    @endif
</body>
</html>
