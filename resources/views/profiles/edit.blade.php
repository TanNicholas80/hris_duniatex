<x-layouts.app
    title="My Profile"
    heading="My Profile"
    subheading="Lihat dan kelola data profil sesuai hak akses role Anda."
>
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
