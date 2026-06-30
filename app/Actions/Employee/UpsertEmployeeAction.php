<?php

declare(strict_types=1);

namespace App\Actions\Employee;

use App\Models\Employee;
use App\Models\User;

class UpsertEmployeeAction
{
    public function store(array $attributes, User $actor): Employee
    {
        $employee = new Employee($attributes);
        $employee->created_by = $actor->id;
        $employee->updated_by = $actor->id;
        $employee->save();

        return $employee->load('department');
    }

    public function update(Employee $employee, array $attributes, User $actor): Employee
    {
        $employee->fill($attributes);
        $employee->updated_by = $actor->id;
        $employee->save();

        return $employee->load('department');
    }
}
