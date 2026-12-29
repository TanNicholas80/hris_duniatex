@php
    $canEdit = $permissions['organizations']['editable'] ?? false;
    $orgData = old('organizations') ?? $targetUser->organizations->map(fn ($o): array => [
        'organization_name' => $o->organization_name,
        'type' => $o->type ?? '',
        'year' => $o->year ? (string) $o->year : '',
        'position' => $o->position ?? '',
        'is_active' => $o->is_active ? '1' : '0',
    ])->values()->all();
@endphp

<x-ui.card
    title="5. Kegiatan Lain (Organisasi)"
    subtitle="Organisasi Politik – Sosial – Olah Raga – Kesenian – Kerohanian yang diikuti."
>
    @if (! $canEdit)
        <div class="mb-4 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs font-medium text-amber-800">
            Mode Hanya Baca — Role Anda hanya dapat melihat informasi pada bagian ini.
        </div>
    @endif

    <form
        method="POST"
        action="{{ $routes['organizations'] }}"
        class="space-y-5"
        x-data="{
            items: @js($orgData),
            addItem() {
                this.items.push({ organization_name: '', type: 'Sosial', year: '', position: '', is_active: '1' });
            },
            removeItem(i) { this.items.splice(i, 1); }
        }"
    >
        @csrf
        @method('PUT')

        <fieldset @disabled(! $canEdit) class="space-y-5">
        @if ($canEdit)
            <div class="flex justify-end">
                <x-ui.button type="button" variant="outline-brand" size="sm" @click="addItem()">+ Tambah Organisasi</x-ui.button>
            </div>
        @endif

        <template x-if="items.length === 0">
            <div class="rounded-xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
                Belum ada catatan kegiatan organisasi. Klik <strong>+ Tambah Organisasi</strong> jika pernah/sedang mengikuti organisasi.
            </div>
        </template>

        <div class="space-y-3">
            <template x-for="(item, idx) in items" :key="idx">
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Organisasi</label>
                        <input type="text" :name="`organizations[${idx}][organization_name]`" x-model="item.organization_name" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jenis</label>
                        <select :name="`organizations[${idx}][type]`" x-model="item.type" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                            <option value="Politik">Politik</option>
                            <option value="Sosial">Sosial</option>
                            <option value="Olah Raga">Olah Raga</option>
                            <option value="Kesenian">Kesenian</option>
                            <option value="Kerohanian">Kerohanian</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tahun</label>
                        <input type="number" :name="`organizations[${idx}][year]`" x-model="item.year" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm tabular-nums focus:border-brand-600 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jabatan</label>
                        <input type="text" :name="`organizations[${idx}][position]`" x-model="item.position" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Masih Aktif?</label>
                            <select :name="`organizations[${idx}][is_active]`" x-model="item.is_active" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                                <option value="1">Aktif</option>
                                <option value="0">Tidak</option>
                            </select>
                        </div>
                        @if ($canEdit)
                            <button type="button" @click="removeItem(idx)" class="text-xs font-semibold text-brand-700 pb-2 cursor-pointer">Hapus</button>
                        @endif
                    </div>
                </div>
            </template>
        </div>

        </fieldset>

        @if ($canEdit)
            <div class="flex justify-end pt-3 border-t border-slate-100">
                <x-ui.button type="submit" variant="primary">Simpan Kegiatan Lain</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
