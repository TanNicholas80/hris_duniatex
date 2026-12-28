<?php

declare(strict_types=1);

namespace App\Queries;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UserFilterQuery
{
    /**
     * @return Builder<User>
     */
    public function apply(Request $request): Builder
    {
        $search = trim($request->string('q')->toString());
        $role = $request->string('role')->toString();
        $status = $request->string('status')->toString();
        $completeness = $request->string('completeness')->toString();

        return User::query()
            ->with('profile')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('profile', function (Builder $profileQuery) use ($search): void {
                            $profileQuery->where('ktp_number', 'like', "%{$search}%")
                                ->orWhere('full_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when(in_array($role, [UserRole::Admin->value, UserRole::Karyawan->value], true), function (Builder $query) use ($role): void {
                $query->where('role', $role);
            })
            ->when($status === 'active', fn (Builder $query): Builder => $query->where('is_active', true))
            ->when($status === 'inactive', fn (Builder $query): Builder => $query->where('is_active', false))
            ->when($completeness === 'complete', function (Builder $query): void {
                $query->whereHas('profile', fn (Builder $p): Builder => $p->where('is_profile_complete', true));
            })
            ->when($completeness === 'incomplete', function (Builder $query): void {
                $query->where(function (Builder $sub): void {
                    $sub->whereDoesntHave('profile')
                        ->orWhereHas('profile', fn (Builder $p): Builder => $p->where('is_profile_complete', false));
                });
            })
            ->latest('id');
    }

    /**
     * @return array{total: int, complete: int, incomplete: int, inactive: int}
     */
    public function kpis(): array
    {
        $total = User::count();
        $complete = User::whereHas('profile', fn (Builder $p): Builder => $p->where('is_profile_complete', true))->count();
        $inactive = User::where('is_active', false)->count();

        return [
            'total' => $total,
            'complete' => $complete,
            'incomplete' => max(0, $total - $complete),
            'inactive' => $inactive,
        ];
    }
}
