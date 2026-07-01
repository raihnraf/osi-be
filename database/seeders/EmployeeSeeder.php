<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $departmentIds = Department::query()->pluck('id')->all();
        $admin = User::query()->where('email', 'admin@ptouji.co.id')->first();

        if ($departmentIds === []) {
            return;
        }

        Employee::factory()
            ->count(50)
            ->state(fn (): array => [
                'department_id' => fake()->randomElement($departmentIds),
                'created_by' => $admin?->id,
                'updated_by' => $admin?->id,
            ])
            ->create();
    }
}
