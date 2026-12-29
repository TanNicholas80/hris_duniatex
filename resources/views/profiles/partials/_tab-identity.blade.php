@php
    $customReligionIds = $masters['religions']->where('requires_custom_text', true)->pluck('id')->values()->all();
    $countryNationalityIds = $masters['nationalities']->where('requires_country', true)->pluck('id')->values()->all();
    $selectedReligionId = old('religion_id', $profile?->religion_id);
    $selectedNationalityId = old('nationality_id', $profile?->nationality_id);
    $canEdit = $permissions['identity']['editable'] ?? false;
    $canUpload = $permissions['identity']['upload'] ?? false;
@endphp

<x-ui.card title="1. Identitas Diri" subtitle="Isi data identitas sesuai KTP dan domisili saat ini. Upload Foto, Scan KTP & Scan KK otomatis dikompresi maksimal 2MB.">
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @elseif (! $canUpload)
        <div class="mb-4 rounded-xl bg-slate-50 border border-slate-200 px-4 py-2.5 text-xs text-slate-600">
            Role Anda dapat memperbarui data teks Identitas Diri. Unggah file Foto, KTP, dan KK dikelola oleh Personalia / Admin.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $routes['identity'] }}"
        enctype="multipart/form-data"
        class="space-y-6"
        x-data="{
            religionId: @js((string) ($selectedReligionId ?? '')),
            nationalityId: @js((string) ($selectedNationalityId ?? '')),
            customReligionIds: @js(array_map('strval', $customReligionIds)),
            countryNationalityIds: @js(array_map('strval', $countryNationalityIds)),
            get showReligionOther() { return this.customReligionIds.includes(String(this.religionId)); },
            get showCountry() { return this.countryNationalityIds.includes(String(this.nationalityId)); }
        }"
    >
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-6">
        {{-- Upload Foto, Scan KTP & Scan KK --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 p-4 rounded-xl bg-slate-50 border border-slate-200">
            <div>
                <label for="photo" class="block text-sm font-semibold text-slate-800 mb-1">
                    Foto Profil <span class="text-xs font-normal text-slate-500">(Otomatis kompres ≤ 2MB)</span>
                </label>
                @if ($profile?->photo_path)
                    <div class="mb-2.5 flex items-center gap-3">
                        <img
                            src="{{ route('employees.files.show', ['user' => $targetUser, 'type' => 'photo']) }}?v={{ $profile->updated_at?->timestamp }}"
                            alt="Foto Profil"
                            class="w-16 h-16 rounded-lg object-cover border border-slate-300"
                        >
                        <x-ui.badge variant="success">Sudah Terunggah</x-ui.badge>
                    </div>
                @endif
                @if ($canUpload)
                    <input
                        id="photo"
                        name="photo"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer"
                    >
                @elseif (! $profile?->photo_path)
                    <p class="text-xs text-slate-400 italic">Belum diunggah.</p>
                @endif
                @error('photo')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="ktp_file" class="block text-sm font-semibold text-slate-800 mb-1">
                    Upload Scan / Foto KTP <span class="text-xs font-normal text-slate-500">(Privat &amp; kompres ≤ 2MB)</span>
                </label>
                @if ($profile?->ktp_path)
                    <div class="mb-2.5 flex items-center gap-3">
                        <a
                            href="{{ route('employees.files.show', ['user' => $targetUser, 'type' => 'ktp']) }}"
                            target="_blank"
                            class="text-xs font-semibold text-brand-700 hover:underline"
                        >
                            Lihat Scan KTP Tersimpan
                        </a>
                        <x-ui.badge variant="success">Sudah Terunggah</x-ui.badge>
                    </div>
                @endif
                @if ($canUpload)
                    <input
                        id="ktp_file"
                        name="ktp_file"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer"
                    >
                @elseif (! $profile?->ktp_path)
                    <p class="text-xs text-slate-400 italic">Belum diunggah.</p>
                @endif
                @error('ktp_file')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kk_file" class="block text-sm font-semibold text-slate-800 mb-1">
                    Upload Scan / Foto KK <span class="text-xs font-normal text-slate-500">(Privat &amp; kompres ≤ 2MB)</span>
                </label>
                @if ($profile?->kk_path)
                    <div class="mb-2.5 flex items-center gap-3">
                        <a
                            href="{{ route('employees.files.show', ['user' => $targetUser, 'type' => 'kk']) }}"
                            target="_blank"
                            class="text-xs font-semibold text-brand-700 hover:underline"
                        >
                            Lihat Scan KK Tersimpan
                        </a>
                        <x-ui.badge variant="success">Sudah Terunggah</x-ui.badge>
                    </div>
                @endif
                @if ($canUpload)
                    <input
                        id="kk_file"
                        name="kk_file"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100 cursor-pointer"
                    >
                @elseif (! $profile?->kk_path)
                    <p class="text-xs text-slate-400 italic">Belum diunggah.</p>
                @endif
                @error('kk_file')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Data Pribadi --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <x-ui.input label="Nama Lengkap" name="full_name" :value="$profile?->full_name ?? $targetUser->name" required />
            <div>
                <label for="ktp_number" class="block text-sm font-medium text-slate-700 mb-1">
                    <span x-text="showCountry ? 'No Identitas / KTP (WNA)' : 'No KTP (16 Digit)'">No KTP (16 Digit)</span>
                    <span class="text-brand-600">*</span>
                </label>
                <input
                    id="ktp_number"
                    name="ktp_number"
                    type="text"
                    value="{{ old('ktp_number', $profile?->ktp_number) }}"
                    :maxlength="showCountry ? 50 : 16"
                    :inputmode="showCountry ? 'text' : 'numeric'"
                    :placeholder="showCountry ? 'Nomor identitas negara asal' : '16 digit angka'"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 tabular-nums focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none disabled:bg-slate-100 disabled:text-slate-500"
                >
                @error('ktp_number')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>
            <x-ui.input label="No KK (16 Digit)" name="kk_number" :value="$profile?->kk_number" maxlength="16" inputmode="numeric" class="tabular-nums" />
            <x-ui.input label="No BPJS Kesehatan" name="bpjs_kesehatan_number" :value="$profile?->bpjs_kesehatan_number" maxlength="20" inputmode="numeric" class="tabular-nums" />
            <x-ui.input label="No BPJS Tenaga Kerja" name="bpjs_ketenagakerjaan_number" :value="$profile?->bpjs_ketenagakerjaan_number" maxlength="20" inputmode="numeric" class="tabular-nums" />

            <x-ui.select label="Jenis Kelamin" name="gender_id" required>
                <option value="">-- Pilih Jenis Kelamin --</option>
                @foreach ($masters['genders'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('gender_id', $profile?->gender_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.input label="Tempat Lahir" name="birth_place" :value="$profile?->birth_place" required />
            <x-ui.input label="Tanggal Lahir" name="birth_date" type="date" :value="$profile?->birth_date?->format('Y-m-d')" required />
            <x-ui.input label="Anak Nomor" name="child_order" type="number" min="1" max="30" :value="$profile?->child_order" class="tabular-nums" />

            <x-ui.input label="No HP" name="phone_number" :value="$profile?->phone_number" placeholder="08xxxxxxxxxx" class="tabular-nums" required />
            <x-ui.input label="Telp Rumah" name="home_phone" :value="$profile?->home_phone" placeholder="021xxxxxxx (opsional)" class="tabular-nums" />

            <x-ui.select label="Suku Bangsa" name="ethnicity_id" required>
                <option value="">-- Pilih Suku Bangsa --</option>
                @foreach ($masters['ethnicities'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('ethnicity_id', $profile?->ethnicity_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <div>
                <label for="religion_id" class="block text-sm font-medium text-slate-700 mb-1">
                    Agama <span class="text-brand-600">*</span>
                </label>
                <select
                    id="religion_id"
                    name="religion_id"
                    x-model="religionId"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                >
                    <option value="">-- Pilih Agama --</option>
                    @foreach ($masters['religions'] as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
                @error('religion_id')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="showReligionOther" x-cloak>
                <x-ui.input
                    label="Sebutkan Agama Lainnya"
                    name="religion_other"
                    :value="$profile?->religion_other"
                    placeholder="Tulis agama/kepercayaan Anda"
                    x-bind:required="showReligionOther"
                />
            </div>

            <div>
                <label for="nationality_id" class="block text-sm font-medium text-slate-700 mb-1">
                    Kewarganegaraan <span class="text-brand-600">*</span>
                </label>
                <select
                    id="nationality_id"
                    name="nationality_id"
                    x-model="nationalityId"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                >
                    <option value="">-- Pilih Kewarganegaraan --</option>
                    @foreach ($masters['nationalities'] as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}</option>
                    @endforeach
                </select>
                @error('nationality_id')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div x-show="showCountry" x-cloak>
                <x-ui.select label="Negara Asal (WNA)" name="country_id" x-bind:required="showCountry">
                    <option value="">-- Pilih Negara --</option>
                    @foreach ($masters['countries'] as $item)
                        <option value="{{ $item->id }}" @selected((string) old('country_id', $profile?->country_id) === (string) $item->id)>
                            {{ $item->name }}
                        </option>
                    @endforeach
                </x-ui.select>
            </div>

            <x-ui.select label="Status Pernikahan" name="marital_status_id" required>
                <option value="">-- Pilih Status --</option>
                @foreach ($masters['maritalStatuses'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('marital_status_id', $profile?->marital_status_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.input
                label="Tahun / Tanggal Menikah"
                name="marriage_date"
                type="date"
                :value="$profile?->marriage_date?->format('Y-m-d')"
                help="Opsional — isi jika sudah atau pernah menikah."
            />
        </div>

        <x-ui.textarea label="Alamat Domisili" name="domicile_address" :value="$profile?->domicile_address" rows="3" required />

        {{-- Kontak Darurat --}}
        <div class="pt-2 border-t border-slate-100">
            <h3 class="text-sm font-bold text-slate-900 mb-3">Kontak Darurat (Keluarga Dekat yang Bisa Dihubungi)</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-ui.input label="Nama Kontak Darurat" name="emergency_contact_name" :value="$profile?->emergency_contact_name" required />
                <x-ui.input label="Telepon Kontak Darurat" name="emergency_contact_phone" :value="$profile?->emergency_contact_phone" class="tabular-nums" required />
                <x-ui.input label="Hubungan" name="emergency_contact_relation" :value="$profile?->emergency_contact_relation" placeholder="Contoh: Istri / Ayah / Kakak" required />
            </div>
        </div>

        </fieldset>

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Identitas Diri</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
