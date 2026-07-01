<?php

declare(strict_types=1);

namespace App\Actions\Department;

use App\Exceptions\ApiConflictException;
use App\Models\Department;
use App\Models\Employee;

class DeleteDepartmentAction
{
    public function handle(Department $department): void
    {
        if (Employee::withTrashed()->where('department_id', $department->id)->exists()) {
            throw new ApiConflictException('Cannot delete department. There are employees assigned to it.');
        }

        $department->delete();
    }
}
