<?php

declare(strict_types=1);

namespace App\Actions\Users;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteUserAction
{
    public function execute(User $actor, User $target): bool
    {
        if ($actor->id === $target->id) {
            return false;
        }

        $targetId = $target->id;

        return DB::transaction(function () use ($targetId): bool {
            $lockedTarget = User::whereKey($targetId)->lockForUpdate()->first();
            if ($lockedTarget === null) {
                return false;
            }

            if ($lockedTarget->isAdmin() && $lockedTarget->is_active) {
                $activeAdminCount = User::whereIn('role', UserRole::adminValues())
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->count();

                if ($activeAdminCount <= 1) {
                    return false;
                }
            }

            $lockedTarget->delete();

            DB::afterCommit(static function () use ($targetId): void {
                Storage::disk('local')->deleteDirectory("employees/{$targetId}");
            });

            return true;
        });
    }
}
