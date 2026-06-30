<?php

declare(strict_types=1);

namespace App\Actions\Department;

use App\Models\Department;
use Illuminate\Database\Eloquent\Collection;

class ListDepartmentsAction
{
    public function handle(): Collection
    {
        return Department::query()->orderBy('name')->get();
    }
}
