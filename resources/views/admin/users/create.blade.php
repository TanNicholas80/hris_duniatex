@php
    $wnaIds = $nationalities->where('requires_country', true)->pluck('id')->map(fn ($id): string => (string) $id)->values()->all();
    $defaultNationalityId = (string) old('nationality_id', $nationalities->firstWhere('requires_country', false)?->id ?? '');
    $customMppIds = $mpps->where('requires_custom_text', true)->pluck('id')->map(fn ($id): string => (string) $id)->values()->all();
    $selectedMppId = (string) old('mpp_id', '');
@endphp

<x-layouts.app
    title="Tambah User"
    heading="Tambah User & Karyawan Baru"
    subheading="Buat akun login beserta data kontrak dan status karyawan sesuai standar Upload Data (HR)."
>
    <div class="max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-l-4 border-brand-600 pl-4 py-1">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">User Management</p>
                <h2 class="text-xl font-bold text-slate-900">Formulir Tambah Karyawan (HR)</h2>
                <p class="text-xs text-slate-500 mt-0.5">Susunan input mengikuti sheet Upload Data (HR). Untuk input massal, gunakan fitur Upload Excel.</p>
            </div>
            <x-ui.button :href="route('admin.users.import.create')" variant="outline-brand" size="sm">
                Upload Massal via Excel
            </x-ui.button>
        </div>

        @if ($errors->any())
            <div class="rounded-xl bg-brand-50 border border-brand-200 p-4 text-sm text-brand-800">
                <p class="font-semibold mb-1">Periksa kembali isian formulir:</p>
                <ul class="list-disc pl-5 space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ route('admin.users.store') }}"
            class="space-y-5"
            x-data="{
                nationalityId: @js($defaultNationalityId),
                wnaIds: @js($wnaIds),
                mppId: @js($selectedMppId),
                customMppIds: @js($customMppIds),
                get isWna() { return this.wnaIds.includes(String(this.nationalityId)); },
                get showMppOther() { return this.customMppIds.includes(String(this.mppId)); }
            }"
        >
            @csrf

            {{-- 1. Informasi Akun Login --}}
            <x-ui.card title="1. Informasi Akun Login" subtitle="Kredensial login dan role akses pengguna pada aplikasi HRIS.">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="lg:col-span-2">
                        <x-ui.input label="Email Login" name="email" type="email" placeholder="nama@perusahaan.com" required />
                    </div>
                    <x-ui.select label="Role Pengguna" name="role" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', 'karyawan') === $role->value)>
                                {{ $role->label() }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    <div class="flex items-end pb-2">
                        <input type="hidden" name="is_active" value="0">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1') class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                            <span>Akun langsung aktif</span>
                        </label>
                    </div>
                    <div class="lg:col-span-2">
                        <x-ui.input label="Password Awal" name="password" type="password" minlength="8" required />
                    </div>
                    <div class="lg:col-span-2">
                        <x-ui.input label="Konfirmasi Password" name="password_confirmation" type="password" minlength="8" required />
                    </div>
                </div>
            </x-ui.card>

            {{-- 2. Identitas Dasar (Kolom A-D Upload Data HR) --}}
            <x-ui.card title="2. Identitas Dasar Karyawan" subtitle="No KTP (WNI 16 digit; WNA bebas sesuai format negara asal), ID Karyawan (9 digit unik), Nama Karyawan, dan Kewarganegaraan.">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="ktp_number" class="block text-sm font-medium text-slate-700 mb-1">
                            <span x-text="isWna ? 'No Identitas / KTP (WNA)' : 'No KTP (16 Digit)'">No KTP (16 Digit)</span>
                            <span class="text-brand-600">*</span>
                        </label>
                        <input
                            id="ktp_number"
                            name="ktp_number"
                            type="text"
                            value="{{ old('ktp_number') }}"
                            :maxlength="isWna ? 50 : 16"
                            :minlength="isWna ? 1 : 16"
                            :inputmode="isWna ? 'text' : 'numeric'"
                            :placeholder="isWna ? 'Contoh: JP-8899001122' : '3171011234560001'"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                        >
                        @error('ktp_number')
                            <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                        @enderror
                    </div>
                    <x-ui.input
                        label="ID Karyawan (9 Digit)"
                        name="employee_code"
                        maxlength="9"
                        minlength="9"
                        inputmode="numeric"
                        placeholder="001234567"
                        class="tabular-nums"
                        required
                    />
                    <x-ui.input
                        label="Nama Karyawan"
                        name="name"
                        placeholder="Nama lengkap sesuai KTP"
                        required
                    />
                    <x-ui.select label="Kewarganegaraan" name="nationality_id" x-model="nationalityId" required>
                        <option value="">-- Pilih --</option>
                        @foreach ($nationalities as $nat)
                            <option value="{{ $nat->id }}" @selected($defaultNationalityId === (string) $nat->id)>
                                {{ $nat->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>
            </x-ui.card>

            {{-- 3. Kontrak Kerja & Penggajian (Blok Biru WNI vs Blok Kuning WNA) --}}
            <x-ui.card title="3. Kontrak Kerja & Penggajian" subtitle="Menyesuaikan pilihan Kewarganegaraan (WNI = blok biru, WNA = blok kuning).">
                <div
                    class="mb-4 rounded-xl border px-4 py-2.5 text-xs font-medium"
                    :class="isWna ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-sky-50 border-sky-200 text-sky-900'"
                >
                    <span x-show="!isWna">Mode Kontrak Kerja <strong>WNI</strong> — Tanggal Mulai, Tanggal Akhir (opsional), Gaji (UMR), Nama Bank, Nomor Rekening.</span>
                    <span x-show="isWna" x-cloak>Mode Kontrak Kerja <strong>WNA</strong> — Tanggal Mulai, Tanggal Akhir (opsional), Gaji, Cuti, Akomodasi, Fasilitas (Rumah/Mobil), Nama Bank, Nomor Rekening.</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <x-ui.input label="Tanggal Mulai" name="contract_start_date" type="date" required />
                    <x-ui.input label="Tanggal Akhir" name="contract_end_date" type="date" help="Opsional untuk kontrak tetap (PKWTT). Tidak boleh sebelum Tanggal Mulai." />
                    <div>
                        <label for="salary" class="block text-sm font-medium text-slate-700 mb-1">
                            <span x-text="isWna ? 'Gaji (Rp)' : 'Gaji (UMR) (Rp)'">Gaji (UMR) (Rp)</span>
                            <span class="text-brand-600">*</span>
                        </label>
                        <input
                            id="salary"
                            name="salary"
                            type="number"
                            step="0.01"
                            min="0"
                            value="{{ old('salary') }}"
                            required
                            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm tabular-nums focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                        >
                        @error('salary')
                            <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <x-ui.input label="Nama Bank" name="bank_name" placeholder="BCA / Mandiri / BRI" required />
                    <x-ui.input
                        label="Nomor Rekening"
                        name="bank_account_number"
                        inputmode="numeric"
                        placeholder="0012345678"
                        help="Hanya angka; angka 0 di depan tetap terjaga."
                        class="tabular-nums"
                        required
                    />
                </div>

                {{-- Field Tambahan Khusus WNA --}}
                <div x-show="isWna" x-cloak class="mt-5 p-4 rounded-xl border border-amber-200 bg-amber-50/50 space-y-4">
                    <h3 class="text-sm font-bold text-amber-950">Ketentuan Khusus WNA</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <x-ui.input
                            label="Cuti"
                            name="leave_entitlement"
                            placeholder="Contoh: 14 Hari / Tahun"
                            x-bind:required="isWna"
                        />
                        <x-ui.input
                            label="Akomodasi (Tiket Pesawat)"
                            name="accommodation_allowance"
                            type="number"
                            step="0.01"
                            min="0"
                            class="tabular-nums"
                            x-bind:required="isWna"
                        />
                        <div>
                            <span class="block text-sm font-medium text-slate-700 mb-2">Fasilitas</span>
                            <div class="flex flex-wrap items-center gap-5 pt-1">
                                <input type="hidden" name="facility_house" value="0">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="facility_house" value="1" @checked((bool) old('facility_house')) class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                                    <span>Rumah</span>
                                </label>
                                <input type="hidden" name="facility_car" value="0">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input type="checkbox" name="facility_car" value="1" @checked((bool) old('facility_car')) class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                                    <span>Mobil</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </x-ui.card>

            {{-- 4. Status Karyawan (Kolom R-Y Upload Data HR) --}}
            <x-ui.card title="4. Status Karyawan" subtitle="Tanggal kerja, MPP, Jabatan, Cabang Penggajian, Lokasi Kerja, Unit (Master Plant), dan Black List.">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <x-ui.input label="Tanggal Masuk Bekerja" name="join_date" type="date" required />
                    <x-ui.input label="Tanggal Berhenti Bekerja" name="resign_date" type="date" help="Kosongkan jika karyawan masih aktif." />

                    <x-ui.select label="MPP" name="mpp_id" x-model="mppId" required>
                        <option value="">-- Pilih MPP --</option>
                        @foreach ($mpps as $item)
                            <option value="{{ $item->id }}" @selected($selectedMppId === (string) $item->id)>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <div x-show="showMppOther" x-cloak>
                        <x-ui.input
                            label="Keterangan MPP Lain-Lain"
                            name="mpp_other"
                            placeholder="Tuliskan keterangan MPP..."
                            x-bind:required="showMppOther"
                        />
                    </div>

                    <x-ui.select label="Jabatan" name="job_title_id" required>
                        <option value="">-- Pilih Jabatan --</option>
                        @foreach ($jobTitles as $item)
                            <option value="{{ $item->id }}" @selected((string) old('job_title_id') === (string) $item->id)>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select label="Cabang Penggajian (Master Plant)" name="payroll_plant_id" required>
                        <option value="">-- Pilih Plant --</option>
                        @foreach ($plants as $item)
                            <option value="{{ $item->id }}" @selected((string) old('payroll_plant_id') === (string) $item->id)>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select label="Lokasi Kerja (Master Plant)" name="work_plant_id" required>
                        <option value="">-- Pilih Plant --</option>
                        @foreach ($plants as $item)
                            <option value="{{ $item->id }}" @selected((string) old('work_plant_id') === (string) $item->id)>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <x-ui.select label="Unit (Master Plant)" name="unit_plant_id" required>
                        <option value="">-- Pilih Plant --</option>
                        @foreach ($plants as $item)
                            <option value="{{ $item->id }}" @selected((string) old('unit_plant_id') === (string) $item->id)>
                                {{ $item->name }}
                            </option>
                        @endforeach
                    </x-ui.select>

                    <div class="flex items-end pb-2">
                        <input type="hidden" name="is_blacklisted" value="0">
                        <label class="inline-flex items-center gap-2.5 rounded-lg border border-slate-300 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-800 cursor-pointer">
                            <input
                                type="checkbox"
                                name="is_blacklisted"
                                value="1"
                                @checked((bool) old('is_blacklisted'))
                                class="rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                            >
                            <span>Black List (Ya / Tidak)</span>
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-5 mt-5 border-t border-slate-100">
                    <x-ui.button :href="route('admin.users.index')" variant="secondary">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan &amp; Buat Akun</x-ui.button>
                </div>
            </x-ui.card>
        </form>
    </div>
</x-layouts.app>
