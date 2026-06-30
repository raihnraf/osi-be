<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['code' => 'IT', 'name' => 'Information Technology'],
            ['code' => 'HRD', 'name' => 'Human Resources'],
            ['code' => 'FIN', 'name' => 'Finance'],
            ['code' => 'OPS', 'name' => 'Operations'],
            ['code' => 'MKT', 'name' => 'Marketing'],
        ];

        foreach ($departments as $department) {
            Department::query()->updateOrCreate([
                'code' => $department['code'],
            ], $department);
        }
    }
}
