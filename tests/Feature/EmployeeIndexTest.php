<?php

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('returns paginated employees for authenticated users', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();

    Employee::factory()->count(3)->create([
        'department_id' => $department->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/employees?per_page=2');

    $response
        ->assertOk()
        ->assertJsonPath('message', 'Employees fetched successfully')
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure([
            'data' => [
                ['id', 'employee_code', 'first_name', 'last_name', 'email', 'department'],
            ],
            'links',
            'meta',
        ]);
});

it('filters employees by the search term', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();

    Employee::factory()->create([
        'employee_code' => 'EMP-99999',
        'first_name' => 'Alicia',
        'last_name' => 'Stone',
        'email' => 'alicia@example.com',
        'position' => 'Backend Engineer',
        'department_id' => $department->id,
    ]);

    Employee::factory()->create([
        'employee_code' => 'EMP-11111',
        'first_name' => 'Brian',
        'department_id' => $department->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/employees?search=Alicia');

    $response
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.employee_code', 'EMP-99999');
});

it('filters employees by full name search', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();

    Employee::factory()->create([
        'employee_code' => 'EMP-22222',
        'first_name' => 'Alicia',
        'last_name' => 'Stone',
        'email' => 'alicia.stone@example.com',
        'department_id' => $department->id,
    ]);

    Employee::factory()->create([
        'employee_code' => 'EMP-33333',
        'first_name' => 'Alicia',
        'last_name' => 'Hart',
        'email' => 'alicia.hart@example.com',
        'department_id' => $department->id,
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/employees?search=Alicia%20Stone')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.employee_code', 'EMP-22222');
});

it('allows viewer users to list employees', function (): void {
    $user = User::factory()->viewer()->create();
    $department = Department::factory()->create();

    Employee::factory()->create([
        'department_id' => $department->id,
    ]);

    Sanctum::actingAs($user);

    $this->getJson('/api/employees')
        ->assertOk()
        ->assertJsonPath('message', 'Employees fetched successfully')
        ->assertJsonCount(1, 'data');
});
