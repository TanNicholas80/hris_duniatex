@php
    $canEdit = $permissions['additional']['editable'] ?? false;
    $boolVal = static fn (mixed $oldVal, ?bool $dbVal, string $default = '0'): string => (string) ($oldVal ?? ($dbVal === null ? $default : ($dbVal ? '1' : '0')));

    $isSmokerVal = $boolVal(old('is_smoker'), $profile?->is_smoker, '');
    $hasVisionVal = $boolVal(old('has_vision_impairment'), $profile?->has_vision_impairment);
    $hasIllnessVal = $boolVal(old('has_severe_illness'), $profile?->has_severe_illness);
    $hasTrafficVal = $boolVal(old('has_traffic_accident'), $profile?->has_traffic_accident);
    $hasPsychotestVal = $boolVal(old('has_psychotest'), $profile?->has_psychotest);
    $hasPsychTreatmentVal = $boolVal(old('has_psychological_treatment'), $profile?->has_psychological_treatment, '');
    $hasMilitaryVal = $boolVal(old('has_military_training'), $profile?->has_military_training, '');
    $hasManipulatedVal = $boolVal(old('has_manipulated_data'), $profile?->has_manipulated_data, '');
    $hasMisusedFundsVal = $boolVal(old('has_misused_funds'), $profile?->has_misused_funds, '');
    $hasPoliceVal = $boolVal(old('has_police_record'), $profile?->has_police_record);
    $hasDrugVal = $boolVal(old('has_drug_involvement'), $profile?->has_drug_involvement);
    $likesReadingVal = $boolVal(old('likes_reading'), $profile?->likes_reading);

    $defaultPrinciples = \App\Models\EmployeeProfile::DEFAULT_WORK_PRINCIPLES;
    $savedPrinciples = old('work_principles_order', $profile?->work_principles_order);
    $principlesOrder = is_array($savedPrinciples) && count($savedPrinciples) === 8
        ? array_values($savedPrinciples)
        : $defaultPrinciples;
@endphp

<x-ui.card title="6. Keterangan Lain" subtitle="Informasi kesehatan, riwayat pribadi, hobi membaca, dan urutan prinsip dasar bekerja.">
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $routes['additional'] }}"
        class="space-y-6"
        x-data="{
            hasVision: @js($hasVisionVal),
            hasIllness: @js($hasIllnessVal),
            hasTraffic: @js($hasTrafficVal),
            hasPsychotest: @js($hasPsychotestVal),
            hasPolice: @js($hasPoliceVal),
            hasDrug: @js($hasDrugVal),
            likesReading: @js($likesReadingVal),
            principles: @js($principlesOrder),
            moveUp(index) {
                if (index <= 0) return;
                const item = this.principles.splice(index, 1)[0];
                this.principles.splice(index - 1, 0, item);
            },
            moveDown(index) {
                if (index >= this.principles.length - 1) return;
                const item = this.principles.splice(index, 1)[0];
                this.principles.splice(index + 1, 0, item);
            }
        }"
    >
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-6">
        {{-- Berat Badan & Merokok --}}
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
                        <input type="radio" name="is_smoker" value="0" @checked($isSmokerVal === '0') required class="text-brand-600 focus:ring-brand-600">
                        <span>Tidak</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input type="radio" name="is_smoker" value="1" @checked($isSmokerVal === '1') required class="text-brand-600 focus:ring-brand-600">
                        <span>Iya</span>
                    </label>
                </div>
                @error('is_smoker')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Gangguan Penglihatan --}}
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
                    <span>Iya</span>
                </label>
            </div>
            <div x-show="hasVision === '1'" x-cloak>
                <x-ui.input
                    label="Minus / Plus / Silinder / Lainnya"
                    name="vision_impairment_detail"
                    :value="$profile?->vision_impairment_detail"
                    placeholder="Contoh: Minus kiri 1.5, Silinder kanan 0.5 / Plus / Lainnya"
                    x-bind:required="hasVision === '1'"
                />
            </div>
        </div>

        {{-- Sakit Berat / Dirawat RS --}}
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
                    <span>Pernah</span>
                </label>
            </div>
            <div x-show="hasIllness === '1'" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-ui.input
                    label="Tahun?"
                    name="severe_illness_year"
                    type="number"
                    min="1950"
                    :max="date('Y') + 1"
                    :value="$profile?->severe_illness_year"
                    placeholder="Contoh: 2021"
                    class="tabular-nums"
                    x-bind:required="hasIllness === '1'"
                />
                <x-ui.input
                    label="Berapa Lama?"
                    name="severe_illness_duration"
                    :value="$profile?->severe_illness_duration"
                    placeholder="Contoh: 1 Minggu / 2 Bulan"
                    x-bind:required="hasIllness === '1'"
                />
                <x-ui.input
                    label="Jenis Sakit?"
                    name="severe_illness_type"
                    :value="$profile?->severe_illness_type"
                    placeholder="Contoh: Tifus / DBD"
                    x-bind:required="hasIllness === '1'"
                />
            </div>
        </div>

        {{-- Kecelakaan Lalu Lintas / Lainnya --}}
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <span class="block text-sm font-medium text-slate-700">
                Pernahkah Anda mengalami kecelakaan lalu lintas / yang lainnya? <span class="text-brand-600">*</span>
            </span>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_traffic_accident" value="0" x-model="hasTraffic" required class="text-brand-600 focus:ring-brand-600">
                    <span>Tidak</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_traffic_accident" value="1" x-model="hasTraffic" required class="text-brand-600 focus:ring-brand-600">
                    <span>Pernah</span>
                </label>
            </div>
            <div x-show="hasTraffic === '1'" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-ui.input
                    label="Tahun?"
                    name="traffic_accident_year"
                    type="number"
                    min="1950"
                    :max="date('Y') + 1"
                    :value="$profile?->traffic_accident_year"
                    placeholder="Contoh: 2020"
                    class="tabular-nums"
                    x-bind:required="hasTraffic === '1'"
                />
                <x-ui.input
                    label="Kecelakaan Apa?"
                    name="traffic_accident_type"
                    :value="$profile?->traffic_accident_type"
                    placeholder="Contoh: Kecelakaan motor"
                    x-bind:required="hasTraffic === '1'"
                />
                <x-ui.input
                    label="Akibat Kecelakaan?"
                    name="traffic_accident_impact"
                    :value="$profile?->traffic_accident_impact"
                    placeholder="Contoh: Luka ringan / patah tulang"
                    x-bind:required="hasTraffic === '1'"
                />
            </div>
        </div>

        {{-- Mengikuti Psikotest --}}
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <span class="block text-sm font-medium text-slate-700">
                Pernahkah Anda mengikuti psikotest? <span class="text-brand-600">*</span>
            </span>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_psychotest" value="0" x-model="hasPsychotest" required class="text-brand-600 focus:ring-brand-600">
                    <span>Tidak</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_psychotest" value="1" x-model="hasPsychotest" required class="text-brand-600 focus:ring-brand-600">
                    <span>Pernah</span>
                </label>
            </div>
            <div x-show="hasPsychotest === '1'" x-cloak class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-ui.input
                    label="Tahun?"
                    name="psychotest_year"
                    type="number"
                    min="1950"
                    :max="date('Y') + 1"
                    :value="$profile?->psychotest_year"
                    placeholder="Contoh: 2023"
                    class="tabular-nums"
                    x-bind:required="hasPsychotest === '1'"
                />
                <x-ui.input
                    label="Dimana?"
                    name="psychotest_location"
                    :value="$profile?->psychotest_location"
                    placeholder="Contoh: Jakarta / Lembaga Psikologi"
                    x-bind:required="hasPsychotest === '1'"
                />
                <x-ui.input
                    label="Keperluan?"
                    name="psychotest_purpose"
                    :value="$profile?->psychotest_purpose"
                    placeholder="Contoh: Seleksi Kerja / Penjurusan"
                    x-bind:required="hasPsychotest === '1'"
                />
            </div>
        </div>

        {{-- 4 Pertanyaan Tidak / Pernah --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @php
                $yesNoQuestions = [
                    ['name' => 'has_psychological_treatment', 'label' => 'Pernahkah Anda mendapatkan perawatan psikologi?', 'val' => $hasPsychTreatmentVal],
                    ['name' => 'has_military_training', 'label' => 'Pernahkah Anda mengikuti pelatihan militer / menwa?', 'val' => $hasMilitaryVal],
                    ['name' => 'has_manipulated_data', 'label' => 'Pernahkah Anda memanipulasi data?', 'val' => $hasManipulatedVal],
                    ['name' => 'has_misused_funds', 'label' => 'Pernahkah Anda menggunakan uang perusahaan / pelanggan?', 'val' => $hasMisusedFundsVal],
                ];
            @endphp
            @foreach ($yesNoQuestions as $q)
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                    <span class="block text-sm font-medium text-slate-700 mb-2">
                        {{ $q['label'] }} <span class="text-brand-600">*</span>
                    </span>
                    <div class="flex items-center gap-6">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="radio" name="{{ $q['name'] }}" value="0" @checked($q['val'] === '0') required class="text-brand-600 focus:ring-brand-600">
                            <span>Tidak</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                            <input type="radio" name="{{ $q['name'] }}" value="1" @checked($q['val'] === '1') required class="text-brand-600 focus:ring-brand-600">
                            <span>Pernah</span>
                        </label>
                    </div>
                    @error($q['name'])
                        <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        {{-- Berurusan dengan Polisi --}}
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <span class="block text-sm font-medium text-slate-700">
                Pernahkah Anda berurusan dengan polisi? <span class="text-brand-600">*</span>
            </span>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_police_record" value="0" x-model="hasPolice" required class="text-brand-600 focus:ring-brand-600">
                    <span>Tidak</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_police_record" value="1" x-model="hasPolice" required class="text-brand-600 focus:ring-brand-600">
                    <span>Pernah</span>
                </label>
            </div>
            <div x-show="hasPolice === '1'" x-cloak>
                <x-ui.input
                    label="Apa? (Keterangan)"
                    name="police_record_detail"
                    :value="$profile?->police_record_detail"
                    placeholder="Jelaskan perkaranya"
                    x-bind:required="hasPolice === '1'"
                />
            </div>
        </div>

        {{-- Obat-obatan Terlarang --}}
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <span class="block text-sm font-medium text-slate-700">
                Pernahkah Anda terlibat dengan obat-obatan terlarang? <span class="text-brand-600">*</span>
            </span>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_drug_involvement" value="0" x-model="hasDrug" required class="text-brand-600 focus:ring-brand-600">
                    <span>Tidak</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="has_drug_involvement" value="1" x-model="hasDrug" required class="text-brand-600 focus:ring-brand-600">
                    <span>Pernah</span>
                </label>
            </div>
            <div x-show="hasDrug === '1'" x-cloak>
                <x-ui.input
                    label="Apa? (Keterangan)"
                    name="drug_involvement_detail"
                    :value="$profile?->drug_involvement_detail"
                    placeholder="Jelaskan keterlibatannya"
                    x-bind:required="hasDrug === '1'"
                />
            </div>
        </div>

        {{-- Senang Membaca --}}
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <span class="block text-sm font-medium text-slate-700">
                Apakah Anda senang membaca? <span class="text-brand-600">*</span>
            </span>
            <div class="flex items-center gap-6">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="likes_reading" value="0" x-model="likesReading" required class="text-brand-600 focus:ring-brand-600">
                    <span>Tidak</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="radio" name="likes_reading" value="1" x-model="likesReading" required class="text-brand-600 focus:ring-brand-600">
                    <span>Iya</span>
                </label>
            </div>
            <div x-show="likesReading === '1'" x-cloak>
                <x-ui.input
                    label="Bacaan yang disukai?"
                    name="favorite_reading"
                    :value="$profile?->favorite_reading"
                    placeholder="Contoh: Buku manajemen, teknologi, novel, berita bisnis"
                    x-bind:required="likesReading === '1'"
                />
            </div>
        </div>

        {{-- Urutkan Prinsip Dasar Dalam Bekerja --}}
        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-3">
            <div>
                <span class="block text-sm font-semibold text-slate-900">
                    Urutkan prinsip dasar Anda dalam bekerja (1 = Paling Utama s.d. 8) <span class="text-brand-600">*</span>
                </span>
                <p class="text-xs text-slate-500 mt-0.5">
                    Gunakan tombol <strong>Naik</strong> / <strong>Turun</strong> untuk menyusun urutan prioritas prinsip kerja Anda.
                </p>
            </div>

            <div class="space-y-2">
                <template x-for="(item, idx) in principles" :key="item">
                    <div class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-lg bg-white border border-slate-200">
                        <input type="hidden" name="work_principles_order[]" :value="item">
                        <div class="flex items-center gap-3">
                            <span
                                class="w-6 h-6 rounded-full bg-brand-50 text-brand-700 text-xs font-bold flex items-center justify-center tabular-nums"
                                x-text="idx + 1"
                            ></span>
                            <span class="text-sm font-medium text-slate-900" x-text="item"></span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="moveUp(idx)"
                                :disabled="idx === 0"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
                            >
                                ↑ Naik
                            </button>
                            <button
                                type="button"
                                @click="moveDown(idx)"
                                :disabled="idx === principles.length - 1"
                                class="px-2.5 py-1 rounded border border-slate-300 bg-white text-xs font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-40 cursor-pointer"
                            >
                                ↓ Turun
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            @error('work_principles_order')
                <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
            @enderror
        </div>

        </fieldset>

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Keterangan Lain</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
