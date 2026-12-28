@php
    $isSmokerVal = old('is_smoker', $profile?->is_smoker === null ? '' : ($profile->is_smoker ? '1' : '0'));
    $hasVisionVal = old('has_vision_impairment', $profile?->has_vision_impairment === null ? '0' : ($profile->has_vision_impairment ? '1' : '0'));
    $hasIllnessVal = old('has_severe_illness', $profile?->has_severe_illness === null ? '0' : ($profile->has_severe_illness ? '1' : '0'));
@endphp

<x-ui.card title="6. Keterangan Lain" subtitle="Informasi kesehatan dasar karyawan.">
    <form
        method="POST"
        action="{{ $routes['additional'] }}"
        class="space-y-6"
        x-data="{
            hasVision: '{{ (string) $hasVisionVal }}',
            hasIllness: '{{ (string) $hasIllnessVal }}'
        }"
    >
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <x-ui.input
                label="Berat Badan (KG)"
                name="weight_kg"
                type="number"
                step="0.1"
                min="20"
                max="300"
                :value="$profile?->weight_kg"
                placeholder="Contoh: 65.5"
                class="tabular-nums"
                required
            />

            <div>
                <span class="block text-sm font-medium text-slate-700 mb-2">
                    Apakah Anda merokok? <span class="text-brand-600">*</span>
                </span>
                <div class="flex items-center gap-6 pt-1">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="radio" name="is_smoker" value="0" @checked((string) $isSmokerVal === '0') required class="text-brand-600 focus:ring-brand-600">
                        <span>Tidak</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="radio" name="is_smoker" value="1" @checked((string) $isSmokerVal === '1') required class="text-brand-600 focus:ring-brand-600">
                        <span>Iya</span>
                    </label>
                </div>
                @error('is_smoker')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <span class="block text-sm font-medium text-slate-700">
                Apakah Anda memiliki gangguan penglihatan? <span class="text-brand-600">*</span>
            </span>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_vision_impairment" value="0" x-model="hasVision" required class="text-brand-600 focus:ring-brand-600">
                    <span>Tidak</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_vision_impairment" value="1" x-model="hasVision" required class="text-brand-600 focus:ring-brand-600">
                    <span>Iya (Minus / Silinder / Plus / Lainnya)</span>
                </label>
            </div>
            <div x-show="hasVision === '1'" x-cloak>
                <x-ui.input
                    label="Keterangan Gangguan Penglihatan"
                    name="vision_impairment_detail"
                    :value="$profile?->vision_impairment_detail"
                    placeholder="Contoh: Minus kiri 1.5, kanan 2.0 / Silinder / Plus / Lainnya"
                    x-bind:required="hasVision === '1'"
                />
            </div>
        </div>

        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <span class="block text-sm font-medium text-slate-700">
                Pernahkah Anda menderita sakit berat sampai dirawat di rumah sakit / menderita sakit yang lama sembuh? <span class="text-brand-600">*</span>
            </span>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_severe_illness" value="0" x-model="hasIllness" required class="text-brand-600 focus:ring-brand-600">
                    <span>Tidak</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_severe_illness" value="1" x-model="hasIllness" required class="text-brand-600 focus:ring-brand-600">
                    <span>Iya</span>
                </label>
            </div>
            <div x-show="hasIllness === '1'" x-cloak>
                <x-ui.textarea
                    label="Keterangan Riwayat Sakit Berat"
                    name="severe_illness_detail"
                    :value="$profile?->severe_illness_detail"
                    placeholder="Jelaskan jenis penyakit, tahun perawatan, dan kondisi saat ini"
                    x-bind:required="hasIllness === '1'"
                />
            </div>
        </div>

        <div class="flex justify-end pt-3 border-t border-slate-100">
            <x-ui.button type="submit" variant="primary">Simpan Keterangan Lain</x-ui.button>
        </div>
    </form>
</x-ui.card>
