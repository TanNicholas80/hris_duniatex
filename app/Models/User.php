<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isKaryawan(): bool
    {
        return $this->role === UserRole::Karyawan;
    }

    /**
     * @return HasOne<EmployeeProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(EmployeeProfile::class);
    }

    /**
     * @return HasMany<EmployeeFamilyMember, $this>
     */
    public function familyMembers(): HasMany
    {
        return $this->hasMany(EmployeeFamilyMember::class)->orderBy('family_group')->orderBy('sequence');
    }

    /**
     * @return HasMany<EmployeeEducation, $this>
     */
    public function educations(): HasMany
    {
        return $this->hasMany(EmployeeEducation::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<EmployeeCourse, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(EmployeeCourse::class)->orderByDesc('year');
    }

    /**
     * @return HasMany<EmployeeLanguage, $this>
     */
    public function languages(): HasMany
    {
        return $this->hasMany(EmployeeLanguage::class)->orderBy('type')->orderBy('id');
    }

    /**
     * @return HasMany<EmployeeWorkHistory, $this>
     */
    public function workHistories(): HasMany
    {
        return $this->hasMany(EmployeeWorkHistory::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<EmployeeOrganization, $this>
     */
    public function organizations(): HasMany
    {
        return $this->hasMany(EmployeeOrganization::class)->orderByDesc('year');
    }
}
