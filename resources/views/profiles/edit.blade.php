<x-layouts.app
    title="My Profile"
    heading="My Profile"
    subheading="Lengkapi dan perbarui data pribadi Anda pada 6 bagian formulir di bawah ini."
>
    @include('profiles.partials._editor', [
        'targetUser' => $targetUser,
        'profile' => $profile,
        'masters' => $masters,
        'enums' => $enums,
        'routes' => $routes,
        'activeTab' => $activeTab,
    ])
</x-layouts.app>
