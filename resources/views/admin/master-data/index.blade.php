<x-layouts.app
    :title="'Master Data '.$currentConfig['label']"
    :heading="'Master Data '.$currentConfig['label']"
    :subheading="'Master Data Management / '.$currentConfig['label']"
>
    <div
        x-data="{
            createOpen: {{ $errors->any() && old('_form_mode') === 'create' ? 'true' : 'false' }},
            editOpen: {{ $errors->any() && old('_form_mode') === 'edit' ? 'true' : 'false' }},
            editAction: @js((string) old('_edit_action', '')),
            editName: @js(old('name', '')),
            editSortOrder: @js(old('sort_order', 0)),
            editFlag: {{ old($currentConfig['flag_column'] ?? '_none') ? 'true' : 'false' }},
            deleteOpen: false,
            deleteAction: '',
            deleteName: '',
            openEditFromDataset(dataset) {
                this.editAction = dataset.url || '';
                this.editName = dataset.name || '';
                this.editSortOrder = Number(dataset.sortOrder ?? 0);
                this.editFlag = dataset.flag === '1';
                this.editOpen = true;
            },
            openDeleteFromDataset(dataset) {
                this.deleteAction = dataset.url || '';
                this.deleteName = dataset.name || '';
                this.deleteOpen = true;
            }
        }"
        class="space-y-5"
    >
        {{-- Header Text Menu --}}
        <div class="border-l-4 border-brand-600 pl-4 py-1">
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Master Data Management</p>
            <h2 class="text-xl font-bold text-slate-900">{{ $currentConfig['label'] }}</h2>
            <p class="text-xs text-slate-500 mt-0.5">Kelola data referensi {{ strtolower($currentConfig['label']) }} karyawan.</p>
        </div>

        {{-- Table Card --}}
        <x-ui.card :title="'Daftar '.$currentConfig['label']" :subtitle="'Total '.$items->total().' data terdaftar'" :padding="false">
            <x-slot:header>
                <form method="GET" action="{{ route('admin.master-data.index', ['type' => $currentType]) }}" class="flex items-center gap-2">
                    @foreach ($activeSorts as $sortCol => $sortDir)
                        <input type="hidden" name="sorts[{{ $sortCol }}]" value="{{ $sortDir }}">
                    @endforeach
                    @foreach ($activeFilters as $colKey => $filterEntry)
                        <input type="hidden" name="filters[{{ $colKey }}][op]" value="{{ $filterEntry['op'] }}">
                        <input type="hidden" name="filters[{{ $colKey }}][val]" value="{{ $filterEntry['val'] }}">
                    @endforeach

                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari {{ strtolower($currentConfig['label']) }}..."
                        class="w-48 sm:w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                    >
                    <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>
                    @if ($search !== '' || $activeFilters !== [] || $activeSorts !== [])
                        <x-ui.button :href="route('admin.master-data.index', ['type' => $currentType])" variant="ghost" size="sm">Reset</x-ui.button>
                    @endif
                </form>

                <x-ui.button type="button" variant="primary" size="sm" @click="createOpen = true">
                    + Tambah {{ $currentConfig['label'] }}
                </x-ui.button>
            </x-slot:header>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <x-ui.table-header-cell
                                column="sort_order"
                                label="Urutan"
                                type="number"
                                :action="route('admin.master-data.index', ['type' => $currentType])"
                                :active-sorts="$activeSorts"
                                :active-filters="$activeFilters"
                                class="px-5 w-24"
                            />
                            <x-ui.table-header-cell
                                column="name"
                                :label="'Nama '.$currentConfig['label']"
                                type="string"
                                :action="route('admin.master-data.index', ['type' => $currentType])"
                                :active-sorts="$activeSorts"
                                :active-filters="$activeFilters"
                                class="px-5"
                            />
                            @if ($currentConfig['flag_column'])
                                <x-ui.table-header-cell
                                    column="flag"
                                    label="Perilaku Kondisional"
                                    type="string"
                                    :action="route('admin.master-data.index', ['type' => $currentType])"
                                    :active-sorts="$activeSorts"
                                    :active-filters="$activeFilters"
                                    class="px-5"
                                />
                            @endif
                            <x-ui.table-header-cell
                                column="status"
                                label="Status"
                                type="string"
                                :action="route('admin.master-data.index', ['type' => $currentType])"
                                :active-sorts="$activeSorts"
                                :active-filters="$activeFilters"
                                class="px-5 w-32"
                            />
                            <th class="px-5 py-3 text-right w-56">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($items as $item)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3 text-slate-500 tabular-nums">{{ $item->sort_order }}</td>
                                <td class="px-5 py-3 font-medium text-slate-900">{{ $item->name }}</td>
                                @if ($currentConfig['flag_column'])
                                    @php $flagVal = (bool) $item->getAttribute($currentConfig['flag_column']); @endphp
                                    <td class="px-5 py-3">
                                        @if ($flagVal)
                                            <x-ui.badge variant="brand">Aktif</x-ui.badge>
                                        @else
                                            <span class="text-xs text-slate-400">—</span>
                                        @endif
                                    </td>
                                @endif
                                <td class="px-5 py-3">
                                    @if ($item->is_active)
                                        <x-ui.badge variant="success">Aktif</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="danger">Nonaktif</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <x-ui.button
                                            type="button"
                                            variant="secondary"
                                            size="sm"
                                            data-url="{{ route('admin.master-data.update', ['type' => $currentType, 'id' => $item->id]) }}"
                                            data-name="{{ $item->name }}"
                                            data-sort-order="{{ (int) $item->sort_order }}"
                                            data-flag="{{ $currentConfig['flag_column'] && (bool) $item->getAttribute($currentConfig['flag_column']) ? '1' : '0' }}"
                                            @click="openEditFromDataset($el.dataset)"
                                        >
                                            Edit
                                        </x-ui.button>

                                        <form method="POST" action="{{ route('admin.master-data.toggle-status', ['type' => $currentType, 'id' => $item->id]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.button type="submit" variant="ghost" size="sm">
                                                {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-ui.button>
                                        </form>

                                        <x-ui.button
                                            type="button"
                                            variant="outline-brand"
                                            size="sm"
                                            data-url="{{ route('admin.master-data.destroy', ['type' => $currentType, 'id' => $item->id]) }}"
                                            data-name="{{ $item->name }}"
                                            @click="openDeleteFromDataset($el.dataset)"
                                        >
                                            Hapus
                                        </x-ui.button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $currentConfig['flag_column'] ? 5 : 4 }}" class="px-5 py-10 text-center text-slate-500">
                                    Belum ada data {{ strtolower($currentConfig['label']) }} yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div class="px-5 py-3.5 border-t border-slate-100">
                    {{ $items->links() }}
                </div>
            @endif
        </x-ui.card>

        {{-- Modal Tambah --}}
        <x-ui.modal show="createOpen" :title="'Tambah '.$currentConfig['label']">
            <form method="POST" action="{{ route('admin.master-data.store', ['type' => $currentType]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_form_mode" value="create">

                <x-ui.input label="Nama {{ $currentConfig['label'] }}" name="name" required />

                @if ($currentConfig['flag_column'])
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input
                            type="checkbox"
                            name="{{ $currentConfig['flag_column'] }}"
                            value="1"
                            class="rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                        >
                        <span>{{ $currentConfig['flag_label'] }}</span>
                    </label>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button type="button" variant="secondary" @click="createOpen = false">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        {{-- Modal Edit --}}
        <x-ui.modal show="editOpen" :title="'Edit '.$currentConfig['label']">
            <form method="POST" :action="editAction" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_form_mode" value="edit">
                <input type="hidden" name="_edit_action" :value="editAction">

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">
                        Nama {{ $currentConfig['label'] }} <span class="text-brand-600">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        x-model="editName"
                        required
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                    >
                    @error('name')
                        <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Urutan Tampil</label>
                    <input
                        type="number"
                        name="sort_order"
                        x-model="editSortOrder"
                        min="0"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                    >
                </div>

                @if ($currentConfig['flag_column'])
                    <input type="hidden" name="{{ $currentConfig['flag_column'] }}" value="0">
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                        <input
                            type="checkbox"
                            name="{{ $currentConfig['flag_column'] }}"
                            value="1"
                            x-model="editFlag"
                            class="rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                        >
                        <span>{{ $currentConfig['flag_label'] }}</span>
                    </label>
                @endif

                <div class="flex justify-end gap-2 pt-2">
                    <x-ui.button type="button" variant="secondary" @click="editOpen = false">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        {{-- Modal Konfirmasi Hapus --}}
        <x-ui.modal show="deleteOpen" :title="'Hapus '.$currentConfig['label']" maxWidth="max-w-md">
            <form method="POST" :action="deleteAction" class="space-y-4">
                @csrf
                @method('DELETE')

                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-brand-50 text-brand-600 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                        </svg>
                    </div>
                    <div class="text-sm text-slate-600">
                        <p class="font-semibold text-slate-900">Konfirmasi Penghapusan</p>
                        <p class="mt-1">
                            Apakah Anda yakin ingin menghapus data <strong class="text-slate-900" x-text="deleteName"></strong>? Tindakan ini tidak dapat dibatalkan.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-ui.button type="button" variant="secondary" @click="deleteOpen = false">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="danger">Ya, Hapus</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts.app>
