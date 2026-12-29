<x-layouts.app
    :title="'Edit Profil — '.$targetUser->name"
    :heading="'Edit Profil Karyawan: '.$targetUser->name"
    subheading="Perubahan tersimpan sesuai hak akses role Anda pada setiap bagian."
>
    <div class="flex flex-wrap items-center justify-between gap-2">
        <x-ui.button :href="route('admin.users.index')" variant="secondary" size="sm">&larr; Kembali ke User Management</x-ui.button>
        <x-ui.button :href="route('admin.users.profile.show', $targetUser)" variant="outline-brand" size="sm">Lihat Ringkasan Profil</x-ui.button>
    </div>

    @include('profiles.partials._editor', [
        'targetUser' => $targetUser,
        'profile' => $profile,
        'masters' => $masters,
        'enums' => $enums,
        'routes' => $routes,
        'activeTab' => $activeTab,
        'permissions' => $permissions,
        'readableSections' => $readableSections,
    ])
</x-layouts.app>
