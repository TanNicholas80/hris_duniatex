<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case ItDivision = 'it_division';
    case Owner = 'owner';
    case HrManager = 'hr_manager';
    case Direktur = 'direktur';
    case KoordinatorAkunting = 'koordinator_akunting';
    case VpScm = 'vp_scm';
    case VpQuality = 'vp_quality';
    case FactoryManager = 'factory_manager';
    case Payroll = 'payroll';
    case Personalia = 'personalia';
    case AdminPersonalia = 'admin_personalia';
    case Karyawan = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::ItDivision => 'IT Division',
            self::Owner => 'Owner',
            self::HrManager => 'HR Manager',
            self::Direktur => 'Direktur',
            self::KoordinatorAkunting => 'Koordinator Akunting',
            self::VpScm => 'VP SCM',
            self::VpQuality => 'VP Quality',
            self::FactoryManager => 'Factory Manager',
            self::Payroll => 'Payroll',
            self::Personalia => 'Personalia',
            self::AdminPersonalia => 'Admin Personalia',
            self::Karyawan => 'Karyawan',
        };
    }

    public function isAdmin(): bool
    {
        return in_array($this, self::adminCases(), true);
    }

    /**
     * @return array<int, self>
     */
    public static function adminCases(): array
    {
        return [
            self::SuperAdmin,
            self::ItDivision,
            self::HrManager,
            self::Personalia,
            self::AdminPersonalia,
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function adminValues(): array
    {
        return array_map(static fn (self $role): string => $role->value, self::adminCases());
    }
}
