@php
    $canEdit = $permissions['employment']['editable'] ?? false;
    $customMppIds = $masters['mpps']->where('requires_custom_text', true)->pluck('id')->values()->all();
    $selectedMppId = old('mpp_id', $profile?->mpp_id);
@endphp

<x-ui.card title="8. Status Karyawan" subtitle="Data kepegawaian internal: ID Karyawan 9 digit, tanggal kerja, MPP, jabatan, cabang penggajian & lokasi kerja (Master Plant), serta status Black List.">
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $routes['employment'] }}"
        class="space-y-6"
        x-data="{
            mppId: @js((string) ($selectedMppId ?? '')),
            customMppIds: @js(array_map('strval', $customMppIds)),
            get showMppOther() { return this.customMppIds.includes(String(this.mppId)); }
        }"
    >
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <x-ui.input
                label="ID Karyawan (Wajib 9 Digit)"
                name="employee_code"
                :value="$profile?->employee_code"
                maxlength="9"
                minlength="9"
                inputmode="numeric"
                placeholder="Contoh: 001234567"
                class="tabular-nums"
                required
            />
            <x-ui.input
                label="Tanggal Masuk Bekerja"
                name="join_date"
                type="date"
                :value="$profile?->join_date?->format('Y-m-d')"
                required
            />
            <x-ui.input
                label="Tanggal Berhenti Bekerja"
                name="resign_date"
                type="date"
                :value="$profile?->resign_date?->format('Y-m-d')"
                help="Kosongkan jika masih aktif bekerja."
            />

            <x-ui.select label="MPP" name="mpp_id" x-model="mppId" required>
                <option value="">-- Pilih MPP --</option>
                @foreach ($masters['mpps'] as $item)
                    <option value="{{ $item->id }}" @selected((string) $selectedMppId === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <div x-show="showMppOther" x-cloak>
                <x-ui.input
                    label="Keterangan MPP Lain-Lain"
                    name="mpp_other"
                    :value="$profile?->mpp_other"
                    placeholder="Tuliskan keterangan MPP..."
                    x-bind:required="showMppOther"
                />
            </div>

            <x-ui.select label="Jabatan" name="job_title_id" required>
                <option value="">-- Pilih Jabatan --</option>
                @foreach ($masters['jobTitles'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('job_title_id', $profile?->job_title_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Cabang Penggajian (Master Plant)" name="payroll_plant_id" required>
                <option value="">-- Pilih Plant --</option>
                @foreach ($masters['plants'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('payroll_plant_id', $profile?->payroll_plant_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Lokasi Kerja (Master Plant)" name="work_plant_id" required>
                <option value="">-- Pilih Plant --</option>
                @foreach ($masters['plants'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('work_plant_id', $profile?->work_plant_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Unit (Master Plant)" name="unit_plant_id">
                <option value="">-- Pilih Plant --</option>
                @foreach ($masters['plants'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('unit_plant_id', $profile?->unit_plant_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <div class="md:col-span-2 flex items-end pb-2">
                <input type="hidden" name="is_blacklisted" value="0">
                <label class="inline-flex items-center gap-2.5 rounded-lg border border-slate-300 bg-slate-50 px-4 py-2 text-sm font-medium text-slate-800 cursor-pointer">
                    <input
                        type="checkbox"
                        name="is_blacklisted"
                        value="1"
                        @checked((bool) old('is_blacklisted', $profile?->is_blacklisted))
                        class="rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                    >
                    <span>Black List</span>
                </label>
                </div>
            </div>
        </fieldset>

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Status Karyawan</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
