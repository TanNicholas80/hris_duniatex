@php
    $completion = $profile?->profile_completion_percentage ?? 0;
    $isComplete = (bool) ($profile?->is_profile_complete ?? false);
    $allowedTabs = $readableSections ?? \App\Support\RolePermissionMatrix::readableSectionKeys(auth()->user()->role);
    $initialTab = in_array($activeTab, $allowedTabs, true) ? $activeTab : ($allowedTabs[0] ?? 'identity');

    $allTabs = [
        'identity' => '1. Identitas Diri',
        'family' => '2. Susunan Keluarga',
        'education' => '3. Pendidikan & Ketrampilan',
        'work' => '4. Riwayat Pekerjaan',
        'organizations' => '5. Kegiatan Lain',
        'additional' => '6. Keterangan Lain',
        'contract' => '7. Kontrak Kerja',
        'payroll' => '8. Penggajian',
        'employment' => '9. Status Karyawan',
    ];
    $tabs = array_filter($allTabs, static fn (string $key): bool => in_array($key, $allowedTabs, true), ARRAY_FILTER_USE_KEY);
@endphp

<div x-data="{ tab: @js($initialTab) }" class="space-y-5">
    {{-- Completeness Progress Card --}}
    <x-ui.card>
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                @if ($profile?->photo_path)
                    <img
                        src="{{ route('employees.files.show', ['user' => $targetUser, 'type' => 'photo']) }}?v={{ $profile->updated_at?->timestamp }}"
                        alt="Foto {{ $targetUser->name }}"
                        class="w-14 h-14 rounded-full object-cover border-2 border-brand-200 shrink-0"
                    >
                @else
                    <div class="w-14 h-14 rounded-full bg-brand-100 text-brand-700 font-extrabold text-lg flex items-center justify-center shrink-0">
                        {{ mb_strtoupper(mb_substr($targetUser->name, 0, 2)) }}
                    </div>
                @endif
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-lg font-bold text-slate-900">{{ $targetUser->name }}</h2>
                        @if ($isComplete)
                            <x-ui.badge variant="success">Profil Lengkap</x-ui.badge>
                        @else
                            <x-ui.badge variant="warning">Belum Lengkap</x-ui.badge>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $targetUser->email }} · {{ $targetUser->role->label() }}</p>
                </div>
            </div>

            <div class="w-full sm:w-64">
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="font-medium text-slate-600">Kelengkapan Data</span>
                    <span class="font-bold text-brand-700 tabular-nums">{{ $completion }}%</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-slate-100 overflow-hidden">
                    <div
                        class="h-full rounded-full transition-all duration-300 {{ $isComplete ? 'bg-emerald-600' : 'bg-brand-600' }}"
                        style="width: {{ $completion }}%"
                    ></div>
                </div>
                <p class="text-[11px] text-slate-400 mt-1">
                    Menampilkan {{ count($tabs) }} bagian sesuai hak akses role Anda.
                </p>
            </div>
        </div>
    </x-ui.card>

    {{-- Validation Errors Summary --}}
    @if ($errors->any())
        <div class="rounded-xl bg-brand-50 border border-brand-200 p-4 text-sm text-brand-800">
            <p class="font-semibold mb-1">Periksa kembali isian formulir:</p>
            <ul class="list-disc pl-5 space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Permission-Filtered Section Tabs --}}
    <div class="bg-white rounded-xl border border-slate-200 p-1.5 flex flex-wrap gap-1 shadow-2xs">
        @foreach ($tabs as $key => $label)
            <button
                type="button"
                @click="tab = '{{ $key }}'"
                :class="tab === '{{ $key }}' ? 'bg-brand-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition-colors cursor-pointer"
            >
                {{ $label }}
            </button>
        @endforeach
    </div>

    {{-- Tab Panels --}}
    @if ($permissions['identity']['read'] ?? false)
        <div x-show="tab === 'identity'" x-cloak>
            @include('profiles.partials._tab-identity')
        </div>
    @endif

    @if ($permissions['family']['read'] ?? false)
        <div x-show="tab === 'family'" x-cloak>
            @include('profiles.partials._tab-family')
        </div>
    @endif

    @if ($permissions['education']['read'] ?? false)
        <div x-show="tab === 'education'" x-cloak>
            @include('profiles.partials._tab-education')
        </div>
    @endif

    @if ($permissions['work']['read'] ?? false)
        <div x-show="tab === 'work'" x-cloak>
            @include('profiles.partials._tab-work-history')
        </div>
    @endif

    @if ($permissions['organizations']['read'] ?? false)
        <div x-show="tab === 'organizations'" x-cloak>
            @include('profiles.partials._tab-organizations')
        </div>
    @endif

    @if ($permissions['additional']['read'] ?? false)
        <div x-show="tab === 'additional'" x-cloak>
            @include('profiles.partials._tab-additional')
        </div>
    @endif

    @if ($permissions['contract']['read'] ?? false)
        <div x-show="tab === 'contract'" x-cloak>
            @include('profiles.partials._tab-contract')
        </div>
    @endif

    @if ($permissions['payroll']['read'] ?? false)
        <div x-show="tab === 'payroll'" x-cloak>
            @include('profiles.partials._tab-payroll')
        </div>
    @endif

    @if ($permissions['employment']['read'] ?? false)
        <div x-show="tab === 'employment'" x-cloak>
            @include('profiles.partials._tab-employment-status')
        </div>
    @endif
</div>
