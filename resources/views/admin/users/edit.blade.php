<x-layouts.app
    title="Edit Akun User"
    :heading="'Edit Akun: '.$targetUser->name"
    subheading="Perbarui kredensial akun, role, status aktif, atau reset password."
>
    <div class="max-w-2xl">
        <x-ui.card title="Informasi Akun">
            <form method="POST" action="{{ route('admin.users.update', $targetUser) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <x-ui.input label="Nama Lengkap" name="name" :value="$targetUser->name" required />
                <x-ui.input label="Email Login" name="email" type="email" :value="$targetUser->email" required />

                <x-ui.select label="Role Pengguna" name="role" required>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(old('role', $targetUser->role->value) === $role->value)>
                            {{ $role->label() }}
                        </option>
                    @endforeach
                </x-ui.select>

                <input type="hidden" name="is_active" value="0">
                <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" @checked((string) old('is_active', $targetUser->is_active ? '1' : '0') === '1') class="rounded border-slate-300 text-brand-600 focus:ring-brand-600">
                    <span>Status Akun Aktif</span>
                </label>

                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Reset Password (Opsional)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.input label="Password Baru" name="password" type="password" placeholder="Kosongkan jika tidak diubah" />
                        <x-ui.input label="Konfirmasi Password Baru" name="password_confirmation" type="password" />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <x-ui.button :href="route('admin.users.index')" variant="secondary">Kembali</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts.app>
