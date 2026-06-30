<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    public function viewAny(User $user): bool
    {
        return $user->canViewEmployees();
    }

    public function view(User $user, Employee $employee): bool
    {
        return $user->canViewEmployees();
    }

    public function create(User $user): bool
    {
        return $user->isHr();
    }

    public function update(User $user, Employee $employee): bool
    {
        return $user->isHr();
    }

    public function delete(User $user, Employee $employee): bool
    {
        return $user->isHr();
    }

    public function export(User $user): bool
    {
        return $user->isHr();
    }
}
