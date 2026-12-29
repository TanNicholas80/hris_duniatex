<?php

declare(strict_types=1);

namespace App\Policies;

use App\Enums\ProfileSection;
use App\Models\User;
use App\Support\RolePermissionMatrix;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->isAdmin();
    }

    public function toggleActive(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->id !== $target->id;
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $actor->id !== $target->id;
    }

    public function viewProfile(User $actor, User $target): bool
    {
        return $actor->isAdmin() || $actor->id === $target->id;
    }

    public function updateProfile(User $actor, User $target): bool
    {
        return $actor->isAdmin() || $actor->id === $target->id;
    }

    public function viewSection(User $actor, User $target, string $section): bool
    {
        return ($actor->isAdmin() || $actor->id === $target->id)
            && RolePermissionMatrix::can($actor->role, $section, 'read');
    }

    public function updateSection(User $actor, User $target, string $section): bool
    {
        return ($actor->isAdmin() || $actor->id === $target->id)
            && RolePermissionMatrix::canEdit($actor->role, $section);
    }

    public function uploadIdentityDocuments(User $actor, User $target): bool
    {
        return ($actor->isAdmin() || $actor->id === $target->id)
            && RolePermissionMatrix::can($actor->role, ProfileSection::Identity, 'upload');
    }

    public function createFamilyMember(User $actor, User $target): bool
    {
        return ($actor->isAdmin() || $actor->id === $target->id)
            && RolePermissionMatrix::can($actor->role, ProfileSection::Family, 'create');
    }

    public function viewDocument(User $actor, User $target): bool
    {
        return ($actor->isAdmin() || $actor->id === $target->id)
            && RolePermissionMatrix::can($actor->role, ProfileSection::Identity, 'read');
    }
}
