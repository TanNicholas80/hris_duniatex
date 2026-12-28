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

        if ($target->isAdmin() && $target->is_active) {
            $activeAdminCount = User::where('role', UserRole::Admin)
                ->where('is_active', true)
                ->count();

            if ($activeAdminCount <= 1) {
                return false;
            }
        }

        $targetId = $target->id;

        DB::transaction(function () use ($target): void {
            $target->delete();
        });

        Storage::disk('local')->deleteDirectory("employees/{$targetId}");

        return true;
    }
}
