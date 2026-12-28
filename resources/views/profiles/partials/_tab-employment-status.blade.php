<x-ui.card title="8. Status Karyawan" subtitle="Data kepegawaian internal: ID Karyawan 9 digit, tanggal kerja, MPP, jabatan, cabang penggajian, dan lokasi kerja.">
    <form method="POST" action="{{ $routes['employment'] }}" class="space-y-6">
        @csrf
        @method('PUT')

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

            <x-ui.select label="MPP" name="mpp_id" required>
                <option value="">-- Pilih MPP --</option>
                @foreach ($masters['mpps'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('mpp_id', $profile?->mpp_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.select label="Jabatan" name="job_title_id" required>
                <option value="">-- Pilih Jabatan --</option>
                @foreach ($masters['jobTitles'] as $item)
                    <option value="{{ $item->id }}" @selected((string) old('job_title_id', $profile?->job_title_id) === (string) $item->id)>
                        {{ $item->name }}
                    </option>
                @endforeach
            </x-ui.select>

            <x-ui.input
                label="Cabang Penggajian"
                name="payroll_branch"
                :value="$profile?->payroll_branch"
                placeholder="Contoh: Kantor Pusat Jakarta"
                required
            />

            <div class="md:col-span-2 lg:col-span-3">
                <x-ui.input
                    label="Lokasi Kerja"
                    name="work_location"
                    :value="$profile?->work_location"
                    placeholder="Contoh: Gedung A Lantai 3 / Pabrik Solo"
                    required
                />
            </div>
        </div>

        <div class="flex justify-end pt-3 border-t border-slate-100">
            <x-ui.button type="submit" variant="primary">Simpan Status Karyawan</x-ui.button>
        </div>
    </form>
</x-ui.card>
