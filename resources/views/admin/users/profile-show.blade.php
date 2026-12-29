<x-layouts.app
    :title="'Detail Profil — '.$targetUser->name"
    :heading="'Detail Profil Karyawan'"
    :subheading="$targetUser->name.' · '.$targetUser->email"
>
    <div x-data="{ ktpModalOpen: false, kkModalOpen: false }" class="space-y-5">
        {{-- Header Action Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.button :href="route('admin.users.index')" variant="secondary" size="sm">&larr; Kembali ke User Management</x-ui.button>
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button :href="route('admin.users.profile.edit', $targetUser)" variant="primary" size="sm">Edit Profil</x-ui.button>
                <x-ui.button :href="route('admin.users.export.pdf', $targetUser)" variant="outline-brand" size="sm">Unduh PDF</x-ui.button>
                <x-ui.button :href="route('admin.users.export.excel', $targetUser)" variant="secondary" size="sm">Unduh Excel</x-ui.button>
            </div>
        </div>

        {{-- Section 1: Identitas Diri --}}
        <x-ui.card title="1. Identitas Diri">
            <div class="flex flex-col md:flex-row gap-6">
                <div class="shrink-0 space-y-3">
                    @if ($profile?->photo_path)
                        <img
                            src="{{ route('employees.files.show', ['user' => $targetUser, 'type' => 'photo']) }}"
                            alt="Foto {{ $targetUser->name }}"
                            class="w-32 h-40 rounded-xl object-cover border border-slate-200 shadow-xs"
                        >
                    @else
                        <div class="w-32 h-40 rounded-xl bg-brand-50 border border-brand-200 text-brand-700 font-bold text-2xl flex items-center justify-center">
                            {{ mb_strtoupper(mb_substr($targetUser->name, 0, 2)) }}
                        </div>
                    @endif

                    @if ($profile?->ktp_path)
                        <x-ui.button type="button" variant="outline-brand" size="sm" class="w-full" @click="ktpModalOpen = true">
                            Lihat Scan KTP
                        </x-ui.button>
                    @else
                        <p class="text-xs text-slate-400 text-center">Scan KTP belum diunggah</p>
                    @endif

                    @if ($profile?->kk_path)
                        <x-ui.button type="button" variant="secondary" size="sm" class="w-full" @click="kkModalOpen = true">
                            Lihat Scan KK
                        </x-ui.button>
                    @else
                        <p class="text-xs text-slate-400 text-center">Scan KK belum diunggah</p>
                    @endif
                </div>

                <dl class="flex-1 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-3 text-sm">
                    <div><dt class="text-xs text-slate-500">Nama Lengkap</dt><dd class="font-semibold text-slate-900">{{ $profile?->full_name ?? $targetUser->name }}</dd></div>
                    <div><dt class="text-xs text-slate-500">No KTP</dt><dd class="font-semibold text-slate-900 tabular-nums">{{ $profile?->ktp_number ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">No KK</dt><dd class="font-semibold text-slate-900 tabular-nums">{{ $profile?->kk_number ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">No BPJS Kesehatan</dt><dd class="font-medium text-slate-900 tabular-nums">{{ $profile?->bpjs_kesehatan_number ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">No BPJS Tenaga Kerja</dt><dd class="font-medium text-slate-900 tabular-nums">{{ $profile?->bpjs_ketenagakerjaan_number ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Jenis Kelamin</dt><dd class="font-medium text-slate-900">{{ $profile?->gender?->name ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Tempat, Tanggal Lahir</dt><dd class="font-medium text-slate-900">{{ $profile?->birth_place ?? '—' }}, {{ $profile?->birth_date?->format('d/m/Y') ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Agama</dt><dd class="font-medium text-slate-900">{{ $profile?->religionDisplay() ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Kewarganegaraan</dt><dd class="font-medium text-slate-900">{{ $profile?->nationalityDisplay() ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Suku Bangsa</dt><dd class="font-medium text-slate-900">{{ $profile?->ethnicity?->name ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Anak Nomor</dt><dd class="font-medium text-slate-900 tabular-nums">{{ $profile?->child_order ?? '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Status &amp; Tgl Menikah</dt><dd class="font-medium text-slate-900">{{ $profile?->maritalStatus?->name ?? '—' }} {{ $profile?->marriage_date ? '('.$profile->marriage_date->format('d/m/Y').')' : '' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">No HP / Telp Rumah</dt><dd class="font-medium text-slate-900 tabular-nums">{{ $profile?->phone_number ?? '—' }} / {{ $profile?->home_phone ?? '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Alamat Domisili</dt><dd class="font-medium text-slate-900">{{ $profile?->domicile_address ?? '—' }}</dd></div>
                    <div class="sm:col-span-3 pt-2 border-t border-slate-100">
                        <dt class="text-xs text-slate-500">Kontak Darurat (Keluarga)</dt>
                        <dd class="font-medium text-slate-900">
                            {{ $profile?->emergency_contact_name ?? '—' }}
                            ({{ $profile?->emergency_contact_relation ?? '—' }}) —
                            <span class="tabular-nums">{{ $profile?->emergency_contact_phone ?? '—' }}</span>
                        </dd>
                    </div>
                </dl>
            </div>
        </x-ui.card>

        {{-- Section 2: Susunan Keluarga --}}
        @if ($permissions['family']['read'] ?? false)
        <x-ui.card title="2. Susunan Keluarga" :padding="false">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Kelompok / Hubungan</th>
                            <th class="px-4 py-2.5 text-left">Nama</th>
                            <th class="px-4 py-2.5 text-left">Jenis Kelamin</th>
                            <th class="px-4 py-2.5 text-left">Usia</th>
                            <th class="px-4 py-2.5 text-left">Pendidikan</th>
                            <th class="px-4 py-2.5 text-left">Pekerjaan</th>
                            <th class="px-4 py-2.5 text-left">M/BM</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($targetUser->familyMembers as $m)
                            <tr>
                                <td class="px-4 py-2.5 font-medium">{{ $m->relation->label() }} <span class="text-xs text-slate-400">({{ $m->family_group->label() }})</span></td>
                                <td class="px-4 py-2.5 font-semibold uppercase">{{ $m->name }}</td>
                                <td class="px-4 py-2.5">{{ $m->gender?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 tabular-nums">{{ $m->age ?? '—' }}</td>
                                <td class="px-4 py-2.5">{{ $m->educationLevel?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5">{{ $m->occupationDisplay() ?? '—' }}</td>
                                <td class="px-4 py-2.5">{{ $m->marital_status?->value ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Belum ada data susunan keluarga.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
        @endif

        {{-- Section 3: Pendidikan, Kursus, Bahasa --}}
        @if ($permissions['education']['read'] ?? false)
        <x-ui.card title="3. Pendidikan & Ketrampilan" class="space-y-4">
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Pendidikan Formal</h3>
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs text-slate-500">
                            <tr><th class="px-3 py-2 text-left">Jenjang</th><th class="px-3 py-2 text-left">Sekolah</th><th class="px-3 py-2 text-left">Jurusan</th><th class="px-3 py-2 text-left">IPK</th><th class="px-3 py-2 text-left">Tahun</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($targetUser->educations as $edu)
                                <tr>
                                    <td class="px-3 py-2 font-semibold">{{ $edu->level->label() }}</td>
                                    <td class="px-3 py-2">{{ $edu->school_name }}</td>
                                    <td class="px-3 py-2">{{ $edu->major ?? '—' }}</td>
                                    <td class="px-3 py-2 tabular-nums">{{ $edu->gpa ?? '—' }}</td>
                                    <td class="px-3 py-2 tabular-nums">{{ $edu->start_year ?? '—' }} - {{ $edu->end_year ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-4 text-center text-slate-400">Belum ada data pendidikan formal.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Kursus / Penataran</h3>
                    @forelse ($targetUser->courses as $c)
                        <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 text-xs mb-2">
                            <div class="font-semibold text-slate-900">{{ $c->course_name }} ({{ $c->year ?? '—' }})</div>
                            <div class="text-slate-600">{{ $c->duration ?? '—' }} · {{ $c->certificate_status->label() }} · Dibiayai: {{ $c->funded_by ?? '—' }}</div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400">Belum ada data kursus.</p>
                    @endforelse
                </div>
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Bahasa yang Dikuasai</h3>
                    <div class="flex flex-wrap gap-2">
                        @forelse ($targetUser->languages as $l)
                            <x-ui.badge variant="neutral">{{ $l->type->label() }}: {{ $l->language_name }} ({{ $l->proficiency->label() }})</x-ui.badge>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada data bahasa.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-ui.card>
        @endif

        {{-- Section 4 & 5 --}}
        @if (($permissions['work']['read'] ?? false) || ($permissions['organizations']['read'] ?? false))
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @if ($permissions['work']['read'] ?? false)
            <x-ui.card title="4. Riwayat Pekerjaan / Pengalaman">
                @forelse ($targetUser->workHistories as $w)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-sm mb-3 last:mb-0">
                        <div class="flex justify-between font-semibold text-slate-900">
                            <span>{{ $w->position }}</span>
                            <span class="text-xs text-brand-700 tabular-nums">{{ $w->start_year }} – {{ $w->end_year ?? 'Sekarang' }}</span>
                        </div>
                        <p class="text-xs text-slate-700 mt-1">{{ $w->company_name_address }}</p>
                        <p class="text-xs text-slate-500 mt-1">Gaji/Tunjangan: {{ $w->salary_and_benefits ?? '—' }}</p>
                        <p class="text-xs text-slate-500">Alasan Berhenti: {{ $w->reason_for_leaving ?? '—' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada riwayat pekerjaan.</p>
                @endforelse
            </x-ui.card>
            @endif

            @if ($permissions['organizations']['read'] ?? false)
            <x-ui.card title="5. Kegiatan Lain (Organisasi)">
                @forelse ($targetUser->organizations as $o)
                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 text-sm mb-3 last:mb-0 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $o->organization_name }}</div>
                            <div class="text-xs text-slate-600">{{ $o->type ?? '—' }} · {{ $o->position ?? '—' }} ({{ $o->year ?? '—' }})</div>
                        </div>
                        <x-ui.badge :variant="$o->is_active ? 'success' : 'neutral'">
                            {{ $o->is_active ? 'Aktif' : 'Tidak Aktif' }}
                        </x-ui.badge>
                    </div>
                @empty
                    <p class="text-sm text-slate-400">Belum ada catatan kegiatan organisasi.</p>
                @endforelse
            </x-ui.card>
            @endif
        </div>
        @endif

        {{-- Section 6: Keterangan Lain --}}
        @if ($permissions['additional']['read'] ?? false)
        <x-ui.card title="6. Keterangan Lain">
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Berat Badan</dt>
                    <dd class="font-semibold text-slate-900 tabular-nums">{{ $profile?->weight_kg ? $profile->weight_kg.' KG' : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Merokok</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->is_smoker === null ? '—' : ($profile->is_smoker ? 'Iya' : 'Tidak') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Gangguan Penglihatan</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $profile?->has_vision_impairment === null ? '—' : ($profile->has_vision_impairment ? 'Iya ('.$profile->vision_impairment_detail.')' : 'Tidak') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Sakit Berat / Dirawat RS</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->severeIllnessDisplay() ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Kecelakaan Lalu Lintas / Lainnya</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->trafficAccidentDisplay() ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Mengikuti Psikotest</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->psychotestDisplay() ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Perawatan Psikologi</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->has_psychological_treatment === null ? '—' : ($profile->has_psychological_treatment ? 'Pernah' : 'Tidak') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Pelatihan Militer / Menwa</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->has_military_training === null ? '—' : ($profile->has_military_training ? 'Pernah' : 'Tidak') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Memanipulasi Data</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->has_manipulated_data === null ? '—' : ($profile->has_manipulated_data ? 'Pernah' : 'Tidak') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Menggunakan Uang Perusahaan / Pelanggan</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->has_misused_funds === null ? '—' : ($profile->has_misused_funds ? 'Pernah' : 'Tidak') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Berurusan dengan Polisi</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $profile?->has_police_record === null ? '—' : ($profile->has_police_record ? 'Pernah ('.$profile->police_record_detail.')' : 'Tidak') }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Terlibat Obat-Obatan Terlarang</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $profile?->has_drug_involvement === null ? '—' : ($profile->has_drug_involvement ? 'Pernah ('.$profile->drug_involvement_detail.')' : 'Tidak') }}
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-xs text-slate-500">Senang Membaca</dt>
                    <dd class="font-semibold text-slate-900">
                        {{ $profile?->likes_reading === null ? '—' : ($profile->likes_reading ? 'Iya — Bacaan disukai: '.$profile->favorite_reading : 'Tidak') }}
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-3 pt-2 border-t border-slate-100">
                    <dt class="text-xs text-slate-500 mb-1">Urutan Prinsip Dasar Bekerja</dt>
                    <dd class="font-semibold text-slate-900">{{ $profile?->workPrinciplesDisplay() ?? '—' }}</dd>
                </div>
            </dl>
        </x-ui.card>
        @endif

        {{-- Section 7 & 8: Kontrak Kerja & Status Karyawan --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
            @if (($permissions['contract']['read'] ?? false) || ($permissions['payroll']['read'] ?? false))
            <x-ui.card title="7. Kontrak Kerja ({{ $profile?->nationality?->requires_country ? 'WNA' : 'WNI' }})">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    @if ($permissions['contract']['read'] ?? false)
                        <div>
                            <dt class="text-xs text-slate-500">Tanggal Masuk Kontrak</dt>
                            <dd class="font-semibold text-slate-900">{{ $profile?->contract_start_date?->format('d/m/Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Tanggal Akhir Kontrak</dt>
                            <dd class="font-semibold text-slate-900">{{ $profile?->contract_end_date?->format('d/m/Y') ?? 'Tetap / —' }}</dd>
                        </div>
                        @if ($profile?->nationality?->requires_country)
                            <div>
                                <dt class="text-xs text-slate-500">Cuti</dt>
                                <dd class="font-semibold text-slate-900">{{ $profile?->leave_entitlement ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500">Akomodasi Tiket Pesawat</dt>
                                <dd class="font-semibold text-slate-900 tabular-nums">{{ $profile?->accommodation_allowance !== null ? 'Rp '.number_format($profile->accommodation_allowance, 0, ',', '.') : '—' }}</dd>
                            </div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs text-slate-500">Fasilitas</dt>
                                <dd class="font-semibold text-slate-900">
                                    Rumah: {{ $profile?->facility_house ? 'Ya' : 'Tidak' }} · Mobil: {{ $profile?->facility_car ? 'Ya' : 'Tidak' }}
                                </dd>
                            </div>
                        @endif
                    @endif
                    @if ($permissions['payroll']['read'] ?? false)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Gaji</dt>
                            <dd class="font-semibold text-slate-900 tabular-nums">{{ $profile?->salary !== null ? 'Rp '.number_format($profile->salary, 0, ',', '.') : '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Nama Bank</dt>
                            <dd class="font-semibold text-slate-900">{{ $profile?->bank_name ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Nomor Rekening</dt>
                            <dd class="font-semibold text-slate-900 tabular-nums">{{ $profile?->bank_account_number ?? '—' }}</dd>
                        </div>
                    @endif
                </dl>
            </x-ui.card>
            @endif

            @if ($permissions['employment']['read'] ?? false)
            <x-ui.card title="8. Status Karyawan">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">ID Karyawan (9 Digit)</dt>
                        <dd class="font-semibold text-slate-900 tabular-nums">{{ $profile?->employee_code ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">MPP</dt>
                        <dd class="font-semibold text-slate-900">{{ $profile?->mppDisplay() ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Jabatan</dt>
                        <dd class="font-semibold text-slate-900">{{ $profile?->jobTitle?->name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tanggal Masuk Bekerja</dt>
                        <dd class="font-semibold text-slate-900">{{ $profile?->join_date?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tanggal Berhenti Bekerja</dt>
                        <dd class="font-semibold text-slate-900">{{ $profile?->resign_date?->format('d/m/Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Cabang Penggajian</dt>
                        <dd class="font-semibold text-slate-900">{{ $profile?->payrollPlant?->name ?? $profile?->payroll_branch ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Lokasi Kerja</dt>
                        <dd class="font-semibold text-slate-900">{{ $profile?->workPlant?->name ?? $profile?->work_location ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Unit</dt>
                        <dd class="font-semibold text-slate-900">{{ $profile?->unitPlant?->name ?? $profile?->unit_name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Black List</dt>
                        <dd class="mt-0.5">
                            @if ($profile?->is_blacklisted)
                                <x-ui.badge variant="danger">Ya (Black List)</x-ui.badge>
                            @else
                                <x-ui.badge variant="neutral">Tidak</x-ui.badge>
                            @endif
                        </dd>
                    </div>
                </dl>
            </x-ui.card>
            @endif
        </div>

        {{-- Modal Preview Scan KTP & KK --}}
        @if ($profile?->ktp_path)
            <x-ui.modal show="ktpModalOpen" title="Scan KTP — {{ $targetUser->name }}" maxWidth="max-w-2xl">
                <img
                    src="{{ route('employees.files.show', ['user' => $targetUser, 'type' => 'ktp']) }}"
                    alt="Scan KTP {{ $targetUser->name }}"
                    class="w-full rounded-lg border border-slate-200"
                >
            </x-ui.modal>
        @endif

        @if ($profile?->kk_path)
            <x-ui.modal show="kkModalOpen" title="Scan KK — {{ $targetUser->name }}" maxWidth="max-w-2xl">
                <img
                    src="{{ route('employees.files.show', ['user' => $targetUser, 'type' => 'kk']) }}"
                    alt="Scan KK {{ $targetUser->name }}"
                    class="w-full rounded-lg border border-slate-200"
                >
            </x-ui.modal>
        @endif
    </div>
</x-layouts.app>
