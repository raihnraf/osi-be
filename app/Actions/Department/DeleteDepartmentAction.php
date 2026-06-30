<?php

declare(strict_types=1);

namespace App\Actions\Department;

use App\Exceptions\ApiConflictException;
use App\Models\Department;

class DeleteDepartmentAction
{
    public function handle(Department $department): void
    {
        if ($department->employees()->withTrashed()->exists()) {
            throw new ApiConflictException('Cannot delete department. There are employees assigned to it.');
        }

        $department->delete();
    }
}
