<x-layouts.app
    title="User Management"
    heading="User Management"
    subheading="Kelola akun user, pantau kelengkapan biodata karyawan, lihat/edit profil, serta ekspor PDF dan Excel."
>
    {{-- Header Text Menu --}}
    <div class="border-l-4 border-brand-600 pl-4 py-1">
        <p class="text-xs font-semibold uppercase tracking-wider text-brand-600">Administrasi HR</p>
        <h2 class="text-xl font-bold text-slate-900">Daftar Karyawan &amp; User</h2>
        <p class="text-xs text-slate-500 mt-0.5">
            Total {{ $kpis['total'] }} user ·
            <span class="text-emerald-700 font-medium">{{ $kpis['complete'] }} profil lengkap</span> ·
            <span class="text-amber-700 font-medium">{{ $kpis['incomplete'] }} belum lengkap</span> ·
            <span class="text-brand-700 font-medium">{{ $kpis['inactive'] }} nonaktif</span>
        </p>
    </div>

    {{-- Search & Table Card --}}
    <x-ui.card title="Daftar Karyawan & User" :subtitle="'Menampilkan '.$users->total().' user'" :padding="false">
        <x-slot:header>
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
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
                    placeholder="Cari nama, email, No KTP..."
                    class="w-56 sm:w-64 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                >
                <x-ui.button type="submit" variant="secondary" size="sm">Cari</x-ui.button>

                @if ($search !== '' || $activeFilters !== [] || $currentSort !== null)
                    <x-ui.button :href="route('admin.users.index')" variant="ghost" size="sm">Reset</x-ui.button>
                @endif
            </form>

            <x-ui.button
                :href="route('admin.users.export.excel-bulk', request()->query())"
                variant="outline-brand"
                size="sm"
            >
                Ekspor Excel (Rekap)
            </x-ui.button>
            <x-ui.button :href="route('admin.users.create')" variant="primary" size="sm">
                + Tambah User
            </x-ui.button>
        </x-slot:header>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <x-ui.table-header-cell
                            column="user"
                            label="User / Karyawan"
                            type="string"
                            :action="route('admin.users.index')"
                            :current-sort="$currentSort"
                            :current-direction="$currentDirection"
                            :active-filters="$activeFilters"
                        />
                        <x-ui.table-header-cell
                            column="ktp"
                            label="No KTP"
                            type="string"
                            :action="route('admin.users.index')"
                            :current-sort="$currentSort"
                            :current-direction="$currentDirection"
                            :active-filters="$activeFilters"
                        />
                        <x-ui.table-header-cell
                            column="role"
                            label="Role"
                            type="string"
                            :action="route('admin.users.index')"
                            :current-sort="$currentSort"
                            :current-direction="$currentDirection"
                            :active-filters="$activeFilters"
                        />
                        <x-ui.table-header-cell
                            column="completion"
                            label="Kelengkapan"
                            type="number"
                            :action="route('admin.users.index')"
                            :current-sort="$currentSort"
                            :current-direction="$currentDirection"
                            :active-filters="$activeFilters"
                        />
                        <x-ui.table-header-cell
                            column="status"
                            label="Status"
                            type="string"
                            :action="route('admin.users.index')"
                            :current-sort="$currentSort"
                            :current-direction="$currentDirection"
                            :active-filters="$activeFilters"
                        />
                        <x-ui.table-header-cell
                            column="created_at"
                            label="Terdaftar"
                            type="date"
                            :action="route('admin.users.index')"
                            :current-sort="$currentSort"
                            :current-direction="$currentDirection"
                            :active-filters="$activeFilters"
                        />
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($users as $user)
                        @php
                            $pct = $user->profile?->profile_completion_percentage ?? 0;
                            $complete = (bool) ($user->profile?->is_profile_complete ?? false);
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-slate-900">{{ $user->name }}</div>
                                <div class="text-xs text-slate-500">{{ $user->email }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600 tabular-nums">
                                {{ $user->profile?->ktp_number ?? '—' }}
                            </td>
                            <td class="px-4 py-3">
                                <x-ui.badge :variant="$user->isAdmin() ? 'brand' : 'neutral'">
                                    {{ $user->role->label() }}
                                </x-ui.badge>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <div class="w-16 h-2 rounded-full bg-slate-100 overflow-hidden">
                                        <div class="h-full {{ $complete ? 'bg-emerald-600' : 'bg-brand-600' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold tabular-nums {{ $complete ? 'text-emerald-700' : 'text-slate-600' }}">{{ $pct }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                @if ($user->is_active)
                                    <x-ui.badge variant="success">Aktif</x-ui.badge>
                                @else
                                    <x-ui.badge variant="danger">Nonaktif</x-ui.badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600 tabular-nums whitespace-nowrap">
                                {{ $user->created_at?->format('d/m/Y') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex flex-wrap justify-end items-center gap-1.5">
                                    <x-ui.button :href="route('admin.users.profile.show', $user)" variant="secondary" size="sm">Detail</x-ui.button>
                                    <x-ui.button :href="route('admin.users.profile.edit', $user)" variant="outline-brand" size="sm">Edit Profil</x-ui.button>
                                    <x-ui.button :href="route('admin.users.edit', $user)" variant="ghost" size="sm">Akun</x-ui.button>
                                    <x-ui.button :href="route('admin.users.export.pdf', $user)" variant="ghost" size="sm">PDF</x-ui.button>
                                    <x-ui.button :href="route('admin.users.export.excel', $user)" variant="ghost" size="sm">Excel</x-ui.button>

                                    @if (auth()->id() !== $user->id)
                                        <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.button type="submit" variant="ghost" size="sm">
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </x-ui.button>
                                        </form>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.users.destroy', $user) }}"
                                            @submit.prevent="if (confirm(@js('Hapus permanen akun '.$user->name.' beserta seluruh data profil dan dokumen privatnya?'))) $el.submit()"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="danger" size="sm">Hapus</x-ui.button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-500">
                                Tidak ada data user yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-5 py-3.5 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </x-ui.card>
</x-layouts.app>
