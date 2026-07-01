<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    private const POSITIONS_BY_DEPT = [
        'IT' => [
            'IT Manager',
            'Senior Developer',
            'Web Developer',
            'IT Support Specialist',
            'System Administrator',
            'ERP Specialist',
            'Network Engineer',
            'IT Staff',
        ],
        'HRD' => [
            'HR Manager',
            'HR Supervisor',
            'HR Staff',
            'Recruitment Specialist',
            'Training & Development Officer',
            'Payroll Officer',
            'HR Administrator',
            'General Affairs Staff',
        ],
        'FIN' => [
            'Finance Manager',
            'Accounting Supervisor',
            'Senior Accountant',
            'Junior Accountant',
            'Finance Staff',
            'Tax Officer',
            'Treasury Staff',
            'Internal Auditor',
        ],
        'OPS' => [
            'Operations Manager',
            'Production Supervisor',
            'PPIC Staff',
            'Supply Chain Manager',
            'Logistics Coordinator',
            'Warehouse Supervisor',
            'Warehouse Staff',
            'Quality Control Inspector',
            'Maintenance Technician',
            'Machine Operator',
        ],
        'MKT' => [
            'Marketing Manager',
            'Brand Manager',
            'Marketing Supervisor',
            'Trade Marketing Supervisor',
            'Digital Marketing Specialist',
            'Graphic Designer',
            'Sales Manager',
            'Area Sales Supervisor',
            'Sales Representative',
            'Key Account Executive',
            'Merchandiser',
        ],
    ];

    public function definition(): array
    {
        return [
            'employee_code' => 'EMP-'.fake()->unique()->numerify('#####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08'.fake()->numerify('##########'),
            'department_id' => Department::factory(),
            'position' => '',
            'is_active' => fake()->boolean(85),
            'created_by' => null,
            'updated_by' => null,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Employee $employee): void {
            if ($employee->department_id) {
                $dept = Department::find($employee->department_id);
                if ($dept) {
                    $positions = self::POSITIONS_BY_DEPT[$dept->code] ?? self::POSITIONS_BY_DEPT['OPS'];
                    $employee->position = fake()->randomElement($positions);
                }
            }
        });
    }
}
