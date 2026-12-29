@props(['title' => 'HRIS Dashboard', 'heading' => null, 'subheading' => null])

@php
    $currentUser = auth()->user();
    $hasPasswordErrors = $errors->getBag('updatePassword')->any();
@endphp

<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — HRIS Dashboard</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="h-full font-sans antialiased text-slate-900 bg-slate-50"
    x-data="{ sidebarOpen: false, passwordModalOpen: {{ $hasPasswordErrors ? 'true' : 'false' }}, userMenuOpen: false }"
>
    <div class="min-h-full flex">
        {{-- Mobile Sidebar Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-xs lg:hidden"
        ></div>

        {{-- Sidebar --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-out lg:static lg:z-auto"
        >
            {{-- Brand Header Merah Crimson --}}
            <div class="h-16 px-5 bg-brand-600 flex items-center justify-between">
                <a href="{{ $currentUser->isAdmin() ? route('admin.users.index') : route('profile.edit') }}" class="flex items-center gap-3 text-white">
                    <div class="w-9 h-9 rounded-lg bg-white/15 border border-white/25 flex items-center justify-center font-extrabold text-sm tracking-wider">
                        HR
                    </div>
                    <div>
                        <div class="text-sm font-bold leading-tight tracking-tight">HRIS Portal</div>
                        <div class="text-[11px] text-red-100 leading-tight">Pendataan Karyawan</div>
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden text-white/80 hover:text-white p-1"
                    aria-label="Tutup menu"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            {{-- Navigation --}}
            <nav class="flex-1 px-3 py-5 space-y-1 overflow-y-auto">
                <div class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Menu Utama
                </div>

                @php
                    $isProfileActive = request()->routeIs('profile.*');
                    $isUsersActive = request()->routeIs('admin.users.*');
                    $isMasterActive = request()->routeIs('admin.master-data.*');
                @endphp

                <a
                    href="{{ route('profile.edit') }}"
                    class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ $isProfileActive ? 'bg-brand-50 text-brand-700 font-semibold border-l-4 border-brand-600 pl-2' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}"
                >
                    <svg class="w-5 h-5 shrink-0 {{ $isProfileActive ? 'text-brand-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                    </svg>
                    <span>My Profile</span>
                </a>

                @if ($currentUser->isAdmin())
                    <div class="pt-4 px-3 pb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                        Administrasi HR
                    </div>

                    <a
                        href="{{ route('admin.users.index') }}"
                        class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm transition-colors {{ $isUsersActive ? 'bg-brand-50 text-brand-700 font-semibold border-l-4 border-brand-600 pl-2' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}"
                    >
                        <svg class="w-5 h-5 shrink-0 {{ $isUsersActive ? 'text-brand-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>
                        </svg>
                        <span>User Management</span>
                    </a>

                    @php
                        $masterMenus = \App\Support\MasterDataRegistry::all();
                        $activeMasterType = (string) (request()->route('type') ?? 'genders');
                    @endphp
                    <div x-data="{ masterOpen: {{ $isMasterActive ? 'true' : 'false' }} }" class="space-y-1">
                        <button
                            type="button"
                            @click="masterOpen = !masterOpen"
                            class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-sm transition-colors cursor-pointer {{ $isMasterActive ? 'bg-brand-50 text-brand-700 font-semibold border-l-4 border-brand-600 pl-2' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}"
                        >
                            <span class="flex items-center gap-3 min-w-0">
                                <svg class="w-5 h-5 shrink-0 {{ $isMasterActive ? 'text-brand-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75"/>
                                </svg>
                                <span class="truncate">Master Data Management</span>
                            </span>
                            <svg
                                class="w-4 h-4 shrink-0 transition-transform duration-150 {{ $isMasterActive ? 'text-brand-600' : 'text-slate-400' }}"
                                :class="masterOpen ? 'rotate-180' : ''"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>

                        <div x-show="masterOpen" x-cloak class="pl-4 space-y-0.5">
                            @foreach ($masterMenus as $slug => $menu)
                                @php
                                    $isChildActive = $isMasterActive && $activeMasterType === $slug;
                                @endphp
                                <a
                                    href="{{ route('admin.master-data.index', ['type' => $slug]) }}"
                                    class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs transition-colors {{ $isChildActive ? 'bg-brand-50 text-brand-700 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $isChildActive ? 'bg-brand-600' : 'bg-slate-300' }}"></span>
                                    <span class="truncate">{{ $menu['label'] }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>

            {{-- Footer User Card --}}
            <div class="p-4 border-t border-slate-200 bg-slate-50/70">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-full bg-brand-100 text-brand-700 font-bold text-xs flex items-center justify-center shrink-0">
                        {{ mb_strtoupper(mb_substr($currentUser->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-semibold text-slate-900 truncate">{{ $currentUser->name }}</p>
                        <p class="text-[11px] text-slate-500 truncate">{{ $currentUser->role->label() }}</p>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Main Content Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Topbar --}}
            <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden p-2 -ml-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-900"
                        aria-label="Buka navigasi"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">
                            {{ $heading ?? $title }}
                        </h1>
                        @if ($subheading)
                            <p class="text-xs text-slate-500 truncate hidden sm:block">{{ $subheading }}</p>
                        @endif
                    </div>
                </div>

                {{-- Account Dropdown --}}
                <div class="relative" @click.outside="userMenuOpen = false">
                    <button
                        type="button"
                        @click="userMenuOpen = !userMenuOpen"
                        class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 transition-colors"
                    >
                        <span class="w-7 h-7 rounded-full bg-brand-600 text-white text-xs font-bold flex items-center justify-center">
                            {{ mb_strtoupper(mb_substr($currentUser->name, 0, 2)) }}
                        </span>
                        <span class="hidden sm:block text-left">
                            <span class="block text-xs font-semibold text-slate-900 leading-tight">{{ $currentUser->name }}</span>
                            <span class="block text-[11px] text-slate-500 leading-tight">{{ $currentUser->role->label() }}</span>
                        </span>
                        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>

                    <div
                        x-show="userMenuOpen"
                        x-cloak
                        x-transition
                        class="absolute right-0 mt-2 w-52 rounded-xl bg-white border border-slate-200 shadow-lg py-1.5 z-40"
                    >
                        <div class="px-3.5 py-2 border-b border-slate-100">
                            <p class="text-xs font-semibold text-slate-900 truncate">{{ $currentUser->name }}</p>
                            <p class="text-[11px] text-slate-500 truncate">{{ $currentUser->email }}</p>
                        </div>
                        <button
                            type="button"
                            @click="userMenuOpen = false; passwordModalOpen = true"
                            class="w-full text-left px-3.5 py-2 text-sm text-slate-700 hover:bg-slate-50 flex items-center gap-2"
                        >
                            <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                            </svg>
                            <span>Ubah Password</span>
                        </button>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="w-full text-left px-3.5 py-2 text-sm text-brand-700 hover:bg-brand-50 flex items-center gap-2 font-medium"
                            >
                                <svg class="w-4 h-4 text-brand-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                                </svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    </div>
                </div>
            </header>

            {{-- Page Body --}}
            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-5">
                @if (session('success'))
                    <x-ui.alert type="success" :message="session('success')" />
                @endif
                @if (session('error'))
                    <x-ui.alert type="error" :message="session('error')" />
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Modal Ubah Password Mandiri --}}
    <x-ui.modal show="passwordModalOpen" title="Ubah Password">
        <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-sm font-medium text-slate-700 mb-1">
                    Password Saat Ini <span class="text-brand-600">*</span>
                </label>
                <input
                    id="current_password"
                    name="current_password"
                    type="password"
                    required
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                >
                @error('current_password', 'updatePassword')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">
                    Password Baru <span class="text-brand-600">*</span>
                </label>
                <input
                    id="new_password"
                    name="password"
                    type="password"
                    required
                    minlength="8"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                >
                @error('password', 'updatePassword')
                    <p class="mt-1 text-xs text-brand-700">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="new_password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">
                    Konfirmasi Password Baru <span class="text-brand-600">*</span>
                </label>
                <input
                    id="new_password_confirmation"
                    name="password_confirmation"
                    type="password"
                    required
                    minlength="8"
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                >
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button type="button" variant="secondary" @click="passwordModalOpen = false">
                    Batal
                </x-ui.button>
                <x-ui.button type="submit" variant="primary">
                    Simpan Password
                </x-ui.button>
            </div>
        </form>
    </x-ui.modal>
</body>
</html>
