<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\ProfileSection;
use App\Enums\UserRole;

final class RolePermissionMatrix
{
    /**
     * Exact permission matrix from Excel Sheet "User ID" (excluding Delete).
     * Abilities: upload (Identity only), create, read, update.
     *
     * @return array<string, array<string, array{upload?: bool, create: bool, read: bool, update: bool}>>
     */
    public static function matrix(): array
    {
        $allCrud = static fn (bool $value): array => [
            'create' => $value,
            'read' => $value,
            'update' => $value,
        ];

        $readOnly = ['create' => false, 'read' => true, 'update' => false];

        $allFalseSections = [
            ProfileSection::Education->value => $allCrud(false),
            ProfileSection::Work->value => $allCrud(false),
            ProfileSection::Organizations->value => $allCrud(false),
            ProfileSection::Additional->value => $allCrud(false),
            ProfileSection::Contract->value => $allCrud(false),
            ProfileSection::Payroll->value => $allCrud(false),
            ProfileSection::Employment->value => $allCrud(false),
        ];

        $readOnlyProfile = [
            ProfileSection::Identity->value => ['upload' => false, 'create' => false, 'read' => true, 'update' => false],
            ProfileSection::Family->value => $readOnly,
            ...$allFalseSections,
        ];

        $personaliaProfile = [
            ProfileSection::Identity->value => ['upload' => true, 'create' => true, 'read' => true, 'update' => true],
            ProfileSection::Family->value => $allCrud(true),
            ProfileSection::Education->value => $allCrud(false),
            ProfileSection::Work->value => $allCrud(false),
            ProfileSection::Organizations->value => $allCrud(false),
            ProfileSection::Additional->value => $allCrud(false),
            ProfileSection::Contract->value => $allCrud(true),
            ProfileSection::Payroll->value => $allCrud(false),
            ProfileSection::Employment->value => $allCrud(true),
        ];

        return [
            UserRole::SuperAdmin->value => [
                ProfileSection::Identity->value => ['upload' => true, 'create' => true, 'read' => true, 'update' => true],
                ProfileSection::Family->value => $allCrud(true),
                ProfileSection::Education->value => $allCrud(true),
                ProfileSection::Work->value => $allCrud(true),
                ProfileSection::Organizations->value => $allCrud(true),
                ProfileSection::Additional->value => $allCrud(true),
                ProfileSection::Contract->value => $allCrud(true),
                ProfileSection::Payroll->value => $allCrud(true),
                ProfileSection::Employment->value => $allCrud(true),
            ],
            UserRole::ItDivision->value => [
                ProfileSection::Identity->value => ['upload' => true, 'create' => true, 'read' => true, 'update' => true],
                ProfileSection::Family->value => $allCrud(true),
                ProfileSection::Education->value => $allCrud(true),
                ProfileSection::Work->value => $allCrud(true),
                ProfileSection::Organizations->value => $allCrud(true),
                ProfileSection::Additional->value => $allCrud(true),
                ProfileSection::Contract->value => $allCrud(false),
                ProfileSection::Payroll->value => $allCrud(false),
                ProfileSection::Employment->value => $allCrud(true),
            ],
            UserRole::Owner->value => $readOnlyProfile,
            UserRole::Direktur->value => $readOnlyProfile,
            UserRole::KoordinatorAkunting->value => $readOnlyProfile,
            UserRole::VpScm->value => $readOnlyProfile,
            UserRole::VpQuality->value => $readOnlyProfile,
            UserRole::FactoryManager->value => $readOnlyProfile,
            UserRole::Payroll->value => [
                ...$readOnlyProfile,
                ProfileSection::Payroll->value => $allCrud(true),
            ],
            UserRole::HrManager->value => [
                ProfileSection::Identity->value => ['upload' => false, 'create' => false, 'read' => true, 'update' => true],
                ProfileSection::Family->value => ['create' => false, 'read' => true, 'update' => true],
                ProfileSection::Education->value => $allCrud(false),
                ProfileSection::Work->value => $allCrud(false),
                ProfileSection::Organizations->value => $allCrud(false),
                ProfileSection::Additional->value => $allCrud(false),
                ProfileSection::Contract->value => $allCrud(true),
                ProfileSection::Payroll->value => $allCrud(false),
                ProfileSection::Employment->value => $allCrud(true),
            ],
            UserRole::Personalia->value => $personaliaProfile,
            UserRole::AdminPersonalia->value => $personaliaProfile,
            UserRole::Karyawan->value => [
                ProfileSection::Identity->value => ['upload' => false, 'create' => false, 'read' => true, 'update' => true],
                ProfileSection::Family->value => $allCrud(true),
                ...$allFalseSections,
            ],
        ];
    }

    public static function can(UserRole $role, ProfileSection|string $section, string $ability): bool
    {
        $sectionKey = $section instanceof ProfileSection ? $section->value : $section;

        return (bool) (self::matrix()[$role->value][$sectionKey][$ability] ?? false);
    }

    public static function canEdit(UserRole $role, ProfileSection|string $section): bool
    {
        return self::can($role, $section, 'update') || self::can($role, $section, 'create');
    }

    /**
     * @return array<int, string>
     */
    public static function readableSectionKeys(UserRole $role): array
    {
        $keys = [];
        foreach (ProfileSection::cases() as $section) {
            if ($section === ProfileSection::Payroll) {
                continue;
            }

            if ($section === ProfileSection::Contract) {
                if (self::can($role, ProfileSection::Contract, 'read') || self::can($role, ProfileSection::Payroll, 'read')) {
                    $keys[] = $section->value;
                }

                continue;
            }

            if (self::can($role, $section, 'read')) {
                $keys[] = $section->value;
            }
        }

        return $keys;
    }

    /**
     * @return array<string, array{upload: bool, create: bool, read: bool, update: bool, editable: bool}>
     */
    public static function forRole(UserRole $role): array
    {
        $result = [];
        foreach (ProfileSection::cases() as $section) {
            $perms = self::matrix()[$role->value][$section->value] ?? [];
            $create = (bool) ($perms['create'] ?? false);
            $read = (bool) ($perms['read'] ?? false);
            $update = (bool) ($perms['update'] ?? false);

            $result[$section->value] = [
                'upload' => (bool) ($perms['upload'] ?? false),
                'create' => $create,
                'read' => $read,
                'update' => $update,
                'editable' => $create || $update,
            ];
        }

        return $result;
    }
}
