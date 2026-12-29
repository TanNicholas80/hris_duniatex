@php
    $isWna = (bool) ($profile?->nationality?->requires_country ?? false);
    $nationalityLabel = $profile?->nationality?->name ?? 'Belum dipilih (default WNI)';
    $canReadContract = $permissions['contract']['read'] ?? false;
    $canEditContract = $permissions['contract']['editable'] ?? false;
    $canReadPayroll = $permissions['payroll']['read'] ?? false;
    $canEditPayroll = $permissions['payroll']['editable'] ?? false;
    $canEdit = $canEditContract || $canEditPayroll;
@endphp

<x-ui.card
    title="7. Kontrak Kerja"
    subtitle="Menyesuaikan status kewarganegaraan pada Identitas Diri ({{ $nationalityLabel }})."
>
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form method="POST" action="{{ $routes['contract'] }}" class="space-y-6">
        @csrf
        @method('PUT')

        @if ($canReadContract)
            <fieldset @disabled(! $canEditContract) class="space-y-6">
                <div class="rounded-xl border px-4 py-3 text-sm flex items-center justify-between gap-3 {{ $isWna ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-brand-50 border-brand-200 text-brand-900' }}">
                    <div>
                        <span class="font-semibold">Mode Kontrak: {{ $isWna ? 'Kontrak Kerja (WNA)' : 'Kontrak Kerja (WNI)' }}</span>
                        <p class="text-xs opacity-80 mt-0.5">
                            @if ($isWna)
                                Menampilkan field khusus WNA (Cuti, Akomodasi Tiket Pesawat, dan Fasilitas Rumah/Mobil).
                            @else
                                Menampilkan field standar WNI. Jika karyawan adalah WNA, ubah Kewarganegaraan menjadi WNA di tab 1. Identitas Diri.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-ui.input
                        label="Tanggal Masuk"
                        name="contract_start_date"
                        type="date"
                        :value="$profile?->contract_start_date?->format('Y-m-d')"
                        required
                    />
                    <x-ui.input
                        label="Tanggal Akhir"
                        name="contract_end_date"
                        type="date"
                        :value="$profile?->contract_end_date?->format('Y-m-d')"
                        help="Kosongkan jika kontrak tetap (PKWTT)."
                    />
                </div>

                @if ($isWna)
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-4">
                        <h3 class="text-sm font-bold text-slate-900">Ketentuan Khusus WNA</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <x-ui.input
                                label="Cuti"
                                name="leave_entitlement"
                                :value="$profile?->leave_entitlement"
                                placeholder="Contoh: 14 Hari / Tahun"
                            />
                            <x-ui.input
                                label="Akomodasi (Nominal untuk Bayar Tiket Pesawat)"
                                name="accommodation_allowance"
                                type="number"
                                step="0.01"
                                min="0"
                                :value="$profile?->accommodation_allowance"
                                class="tabular-nums"
                            />
                        </div>

                        <div>
                            <span class="block text-sm font-medium text-slate-700 mb-2">Fasilitas</span>
                            <div class="flex flex-wrap items-center gap-6">
                                <input type="hidden" name="facility_house" value="0">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="facility_house"
                                        value="1"
                                        @checked((bool) old('facility_house', $profile?->facility_house))
                                        class="rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                                    >
                                    <span>Rumah</span>
                                </label>

                                <input type="hidden" name="facility_car" value="0">
                                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        name="facility_car"
                                        value="1"
                                        @checked((bool) old('facility_car', $profile?->facility_car))
                                        class="rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                                    >
                                    <span>Mobil</span>
                                </label>
                            </div>
                        </div>
                    </div>
                @endif
            </fieldset>
        @endif

        @if ($canReadPayroll)
            <fieldset @disabled(! $canEditPayroll) class="space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <x-ui.input
                        label="Gaji (Rp)"
                        name="salary"
                        type="number"
                        step="0.01"
                        min="0"
                        :value="$profile?->salary"
                        class="tabular-nums"
                        required
                    />
                    <x-ui.input
                        label="Nama Bank"
                        name="bank_name"
                        :value="$profile?->bank_name"
                        placeholder="Contoh: BCA / Mandiri / BRI"
                        required
                    />
                    <x-ui.input
                        label="Nomor Rekening"
                        name="bank_account_number"
                        :value="$profile?->bank_account_number"
                        inputmode="numeric"
                        class="tabular-nums"
                        required
                    />
                </div>
            </fieldset>
        @endif

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Kontrak Kerja</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
