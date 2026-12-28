<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class EmployeeProfilePolicy
{
    public function view(User $actor, User $target): bool
    {
        return $actor->isAdmin() || $actor->id === $target->id;
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isAdmin() || $actor->id === $target->id;
    }

    public function viewDocument(User $actor, User $target): bool
    {
        return $actor->isAdmin() || $actor->id === $target->id;
    }
}
