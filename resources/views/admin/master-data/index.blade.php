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
            openEdit(url, name, sortOrder, flagValue) {
                this.editAction = url;
                this.editName = name;
                this.editSortOrder = sortOrder;
                this.editFlag = Boolean(flagValue);
                this.editOpen = true;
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
                    @if ($currentSort)
                        <input type="hidden" name="sort" value="{{ $currentSort }}">
                        <input type="hidden" name="direction" value="{{ $currentDirection }}">
                    @endif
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
                    @if ($search !== '' || $activeFilters !== [] || $currentSort !== null)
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
                                :current-sort="$currentSort"
                                :current-direction="$currentDirection"
                                :active-filters="$activeFilters"
                                class="px-5 w-24"
                            />
                            <x-ui.table-header-cell
                                column="name"
                                :label="'Nama '.$currentConfig['label']"
                                type="string"
                                :action="route('admin.master-data.index', ['type' => $currentType])"
                                :current-sort="$currentSort"
                                :current-direction="$currentDirection"
                                :active-filters="$activeFilters"
                                class="px-5"
                            />
                            @if ($currentConfig['flag_column'])
                                <x-ui.table-header-cell
                                    column="flag"
                                    label="Perilaku Kondisional"
                                    type="string"
                                    :action="route('admin.master-data.index', ['type' => $currentType])"
                                    :current-sort="$currentSort"
                                    :current-direction="$currentDirection"
                                    :active-filters="$activeFilters"
                                    class="px-5"
                                />
                            @endif
                            <x-ui.table-header-cell
                                column="status"
                                label="Status"
                                type="string"
                                :action="route('admin.master-data.index', ['type' => $currentType])"
                                :current-sort="$currentSort"
                                :current-direction="$currentDirection"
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
                                            @click="openEdit(
                                                '{{ route('admin.master-data.update', ['type' => $currentType, 'id' => $item->id]) }}',
                                                @js($item->name),
                                                {{ (int) $item->sort_order }},
                                                {{ $currentConfig['flag_column'] ? ((bool) $item->getAttribute($currentConfig['flag_column']) ? 'true' : 'false') : 'false' }}
                                            )"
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

                                        <form
                                            method="POST"
                                            action="{{ route('admin.master-data.destroy', ['type' => $currentType, 'id' => $item->id]) }}"
                                            @submit.prevent="if (confirm(@js('Hapus data '.$item->name.'?'))) $el.submit()"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="outline-brand" size="sm">
                                                Hapus
                                            </x-ui.button>
                                        </form>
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
                <x-ui.input label="Urutan Tampil" name="sort_order" type="number" min="0" value="0" />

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
    </div>
</x-layouts.app>
