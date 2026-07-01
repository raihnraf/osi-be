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
        // Viewers can read departments (e.g. to display department name alongside employees)
        return $user->canViewEmployees();
    }

    public function view(User $user, Department $department): bool
    {
        return $user->canViewEmployees();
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
