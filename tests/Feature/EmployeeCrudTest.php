<?php

use App\Actions\Employee\UpsertEmployeeAction;
use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Laravel\Sanctum\Sanctum;

it('creates an employee', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/employees', [
        'employee_code' => 'EMP-70001',
        'first_name' => 'Rina',
        'last_name' => 'Putri',
        'email' => 'rina.putri@example.com',
        'phone' => '08123456789',
        'department_id' => $department->id,
        'position' => 'HR Specialist',
        'is_active' => true,
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('message', 'Employee created successfully')
        ->assertJsonPath('data.employee_code', 'EMP-70001')
        ->assertJsonPath('data.department.id', $department->id);

    $this->assertDatabaseHas('employees', [
        'employee_code' => 'EMP-70001',
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);
});

it('shows a single employee', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
    ]);

    Sanctum::actingAs($user);

    $this->getJson("/api/employees/{$employee->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Employee fetched successfully')
        ->assertJsonPath('data.id', $employee->id);
});

it('updates an employee', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();
    $employee = Employee::factory()->create([
        'department_id' => $department->id,
        'created_by' => $user->id,
        'updated_by' => $user->id,
    ]);

    Sanctum::actingAs($user);

    $this->putJson("/api/employees/{$employee->id}", [
        'employee_code' => $employee->employee_code,
        'first_name' => 'Updated',
        'last_name' => $employee->last_name,
        'email' => $employee->email,
        'phone' => $employee->phone,
        'department_id' => $department->id,
        'position' => 'Engineering Manager',
        'is_active' => false,
    ])
        ->assertOk()
        ->assertJsonPath('message', 'Employee updated successfully')
        ->assertJsonPath('data.first_name', 'Updated')
        ->assertJsonPath('data.position', 'Engineering Manager')
        ->assertJsonPath('data.is_active', false);

    $this->assertDatabaseHas('employees', [
        'id' => $employee->id,
        'first_name' => 'Updated',
        'position' => 'Engineering Manager',
        'updated_by' => $user->id,
    ]);
});

it('soft deletes an employee', function (): void {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    Sanctum::actingAs($user);

    $this->deleteJson("/api/employees/{$employee->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Employee deleted successfully');

    $this->assertSoftDeleted('employees', [
        'id' => $employee->id,
    ]);
});

it('validates required fields when creating an employee', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/employees', []);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'employee_code',
            'first_name',
            'last_name',
            'email',
            'department_id',
            'position',
        ]);
});

it('validates unique constraints for email and employee_code on create', function (): void {
    $user = User::factory()->create();
    $existingEmployee = Employee::factory()->create([
        'employee_code' => 'EMP-UNIQUE',
        'email' => 'unique@example.com',
    ]);
    $department = Department::factory()->create();

    Sanctum::actingAs($user);

    $response = $this->postJson('/api/employees', [
        'employee_code' => 'EMP-UNIQUE',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'unique@example.com',
        'department_id' => $department->id,
        'position' => 'Developer',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['employee_code', 'email']);
});

it('validates department_id must exist in departments table', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/employees', [
        'employee_code' => 'EMP-NEW',
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'new@example.com',
        'department_id' => '00000000-0000-0000-0000-000000000000', // Non-existent UUID
        'position' => 'Developer',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['department_id']);
});

it('validates input fields when updating an employee', function (): void {
    $user = User::factory()->create();
    $employee = Employee::factory()->create();

    Sanctum::actingAs($user);

    $response = $this->putJson("/api/employees/{$employee->id}", [
        'employee_code' => '',
        'first_name' => '',
        'last_name' => '',
        'email' => 'invalid-email',
        'department_id' => 'not-a-uuid',
        'position' => '',
        'is_active' => 'not-a-boolean',
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors([
            'employee_code',
            'first_name',
            'last_name',
            'email',
            'department_id',
            'position',
            'is_active',
        ]);
});

it('forbids viewer users from creating an employee', function (): void {
    $user = User::factory()->viewer()->create();
    $department = Department::factory()->create();

    Sanctum::actingAs($user);

    $this->postJson('/api/employees', [
        'employee_code' => 'EMP-ROLE-1',
        'first_name' => 'View',
        'last_name' => 'Only',
        'email' => 'viewer-only@example.com',
        'department_id' => $department->id,
        'position' => 'Observer',
    ])
        ->assertForbidden()
        ->assertJsonPath('message', 'This action is unauthorized.');
});

it('returns conflict when a duplicate employee write slips past validation', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();

    Sanctum::actingAs($user);

    $pdoException = new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'EMP-70001' for key 'employees_employee_code_unique'");
    $pdoException->errorInfo = [
        '23000',
        1062,
        "Duplicate entry 'EMP-70001' for key 'employees_employee_code_unique'",
    ];

    $exception = new UniqueConstraintViolationException(
        'mysql',
        'insert into `employees` (`employee_code`) values (?)',
        ['EMP-70001'],
        $pdoException,
    );

    $mock = mock(UpsertEmployeeAction::class);
    $mock->shouldReceive('store')->once()->andThrow($exception);
    $this->app->instance(UpsertEmployeeAction::class, $mock);

    $this->postJson('/api/employees', [
        'employee_code' => 'EMP-70001',
        'first_name' => 'Rina',
        'last_name' => 'Putri',
        'email' => 'rina.putri@example.com',
        'phone' => '08123456789',
        'department_id' => $department->id,
        'position' => 'HR Specialist',
        'is_active' => true,
    ])
        ->assertStatus(409)
        ->assertJsonPath('message', 'A record with the same unique value already exists.');
});
