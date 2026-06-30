<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Department;
use App\Models\User;

class DepartmentPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->isHr();
    }

    public function view(User $user, Department $department): bool
    {
        return $user->isHr();
    }

    public function create(User $user): bool
    {
        return $user->isHr();
    }

    public function update(User $user, Department $department): bool
    {
        return $user->isHr();
    }

    public function delete(User $user, Department $department): bool
    {
        return $user->isHr();
    }
}
