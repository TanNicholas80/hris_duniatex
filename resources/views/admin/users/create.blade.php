<x-layouts.app
    title="Tambah User"
    heading="Tambah User Baru"
    subheading="Buat akun login baru untuk Karyawan atau Admin HR."
>
    <div class="max-w-2xl">
        <x-ui.card title="Informasi Akun">
            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf

                <x-ui.input label="Nama Lengkap" name="name" required />
                <x-ui.input label="Email Login" name="email" type="email" required />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-ui.input label="Password Awal" name="password" type="password" minlength="8" required />
                    <x-ui.input label="Konfirmasi Password" name="password_confirmation" type="password" minlength="8" required />
                </div>

                <x-ui.select label="Role Pengguna" name="role" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', 'karyawan') === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </x-ui.select>

                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') == '1') class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                    <span>Akun langsung aktif</span>
                </label>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-ui.button :href="route('admin.users.index')" variant="secondary">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Buat Akun</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
