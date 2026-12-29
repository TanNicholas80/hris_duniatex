@php
    $canEdit = $permissions['work']['editable'] ?? false;
    $workData = old('work_histories') ?? $targetUser->workHistories->map(fn ($w): array => [
        'start_year' => (string) $w->start_year,
        'end_year' => $w->end_year ? (string) $w->end_year : '',
        'company_name_address' => $w->company_name_address,
        'position' => $w->position,
        'salary_and_benefits' => $w->salary_and_benefits ?? '',
        'reason_for_leaving' => $w->reason_for_leaving ?? '',
    ])->values()->all();
@endphp

<x-ui.card title="4. Riwayat Pekerjaan / Pengalaman" subtitle="Tambahkan pengalaman kerja sebelumnya (opsional bagi fresh graduate).">
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $routes['work'] }}"
        class="space-y-5"
        x-data="{
            items: @js($workData),
            addItem() {
                this.items.push({
                    start_year: '',
                    end_year: '',
                    company_name_address: '',
                    position: '',
                    salary_and_benefits: '',
                    reason_for_leaving: ''
                });
            },
            removeItem(i) { this.items.splice(i, 1); }
        }"
    >
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-5">
        <div class="flex justify-between items-center">
            <p class="text-xs text-slate-500">Urutkan dari pengalaman paling relevan atau terbaru.</p>
            @if ($canEdit)
                <x-ui.button type="button" variant="outline-brand" size="sm" @click="addItem()">+ Tambah Pengalaman Kerja</x-ui.button>
            @endif
        </div>

        <template x-if="items.length === 0">
            <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                Belum ada riwayat pekerjaan. Klik tombol <strong>+ Tambah Pengalaman Kerja</strong> jika ada.
            </div>
        </template>

        <div class="space-y-4">
            <template x-for="(item, idx) in items" :key="idx">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-bold text-slate-900" x-text="`Pengalaman #${idx + 1}`"></span>
                        @if ($canEdit)
                            <button type="button" @click="removeItem(idx)" class="text-xs font-semibold text-brand-700 hover:underline cursor-pointer">Hapus</button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Tahun Dari <span class="text-brand-600">*</span></label>
                            <input type="number" :name="`work_histories[${idx}][start_year]`" x-model="item.start_year" placeholder="2019" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm tabular-nums focus:border-brand-600 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Tahun Sampai</label>
                            <input type="number" :name="`work_histories[${idx}][end_year]`" x-model="item.end_year" placeholder="Kosong = Sekarang" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm tabular-nums focus:border-brand-600 focus:outline-none">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Jabatan <span class="text-brand-600">*</span></label>
                            <input type="text" :name="`work_histories[${idx}][position]`" x-model="item.position" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nama &amp; Alamat Perusahaan <span class="text-brand-600">*</span></label>
                            <textarea rows="2" :name="`work_histories[${idx}][company_name_address]`" x-model="item.company_name_address" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none"></textarea>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Gaji &amp; Tunjangan yang Diterima</label>
                            <input type="text" :name="`work_histories[${idx}][salary_and_benefits]`" x-model="item.salary_and_benefits" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Alasan Berhenti</label>
                            <input type="text" :name="`work_histories[${idx}][reason_for_leaving]`" x-model="item.reason_for_leaving" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                        </div>
                    </div>
                </div>
            </template>
        </div>

        </fieldset>

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Riwayat Pekerjaan</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
