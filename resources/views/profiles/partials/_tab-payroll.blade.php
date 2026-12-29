@php
    $canEdit = $permissions['payroll']['editable'] ?? false;
@endphp

<x-ui.card title="8. Penggajian" subtitle="Informasi gaji dan rekening bank penggajian karyawan.">
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form method="POST" action="{{ $routes['payroll'] }}" class="space-y-6">
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-6">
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

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Data Penggajian</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
