<?php

declare(strict_types=1);

namespace App\Actions\Department;

use App\Models\Department;

class UpsertDepartmentAction
{
    public function store(array $attributes): Department
    {
        return Department::query()->create($attributes);
    }

    public function update(Department $department, array $attributes): Department
    {
        $department->update($attributes);

        return $department->refresh();
    }
}
