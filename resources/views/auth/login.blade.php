<x-layouts.guest title="Masuk — HRIS Dashboard">
    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
        {{-- Panel Branding Merah Crimson --}}
        <div class="lg:col-span-5 bg-gradient-to-br from-brand-700 via-brand-600 to-brand-800 text-white p-8 sm:p-12 flex flex-col justify-between relative overflow-hidden">
            <div class="pointer-events-none absolute -top-24 -right-24 w-72 h-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-24 w-80 h-80 rounded-full bg-brand-900/50 blur-2xl"></div>

            <div class="relative z-10 flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-white text-brand-700 font-extrabold text-base flex items-center justify-center shadow-md">
                    HR
                </div>
                <div>
                    <div class="text-lg font-extrabold tracking-tight leading-tight">HRIS Dashboard</div>
                    <div class="text-xs text-red-100">Sistem Informasi Pendataan Karyawan</div>
                </div>
            </div>

            <div class="relative z-10 my-10 lg:my-0 space-y-4">
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/15 border border-white/20 text-xs font-semibold tracking-wide">
                    Portal Internal Perusahaan
                </span>
                <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight">
                    Kelola Data Karyawan Secara Terpusat &amp; Aman.
                </h1>
                <p class="text-sm sm:text-base text-red-100/90 leading-relaxed max-w-md">
                    Lengkapi biodata, susunan keluarga, pendidikan, riwayat pekerjaan, dan dokumen pribadi dalam satu platform terintegrasi.
                </p>
            </div>

            <div class="relative z-10 text-xs text-red-100/80 border-t border-white/15 pt-4">
                &copy; {{ date('Y') }} HRIS Dashboard. Akses khusus karyawan terdaftar.
            </div>
        </div>

        {{-- Panel Form Login Putih --}}
        <div class="lg:col-span-7 bg-white flex items-center justify-center p-6 sm:p-12">
            <div class="w-full max-w-md space-y-7">
                <div>
                    <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Masuk ke HRIS</h2>
                    <p class="mt-1.5 text-sm text-slate-500">
                        Gunakan NIK (ID Karyawan 9 digit atau No KTP 16 digit) dan password Anda.
                    </p>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl bg-brand-50 border border-brand-200 px-4 py-3 text-sm text-brand-800">
                        <p class="font-semibold">{{ $errors->first() }}</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}" class="space-y-5" x-data="{ showPassword: false }">
                    @csrf

                    <div>
                        <label for="nik" class="block text-sm font-medium text-slate-700 mb-1.5">
                            NIK (ID Karyawan / No KTP) <span class="text-brand-600">*</span>
                        </label>
                        <input
                            id="nik"
                            name="nik"
                            type="text"
                            inputmode="numeric"
                            value="{{ old('nik') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Contoh: 001234567 atau 3171011234560001"
                            class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1.5">
                            Password <span class="text-brand-600">*</span>
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password"
                                class="w-full rounded-xl border border-slate-300 bg-white pl-4 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                class="absolute inset-y-0 right-0 px-3.5 text-xs font-semibold text-slate-500 hover:text-brand-600 cursor-pointer"
                            >
                                <span x-text="showPassword ? 'Sembunyikan' : 'Lihat'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between">
                        <label class="inline-flex items-center gap-2 text-sm text-slate-600 cursor-pointer">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                class="rounded border-slate-300 text-brand-600 focus:ring-brand-600"
                            >
                            <span>Ingat saya</span>
                        </label>
                    </div>

                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full py-3 rounded-xl">
                        Masuk
                    </x-ui.button>
                </form>

                <p class="text-center text-xs text-slate-400">
                    Belum punya akun atau lupa password? Hubungi Administrator HR.
                </p>
            </div>
        </div>
    </div>
</x-layouts.guest>
