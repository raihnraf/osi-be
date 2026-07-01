<?php

declare(strict_types=1);

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('rejects unauthenticated access to the departments endpoint', function (): void {
    $this->getJson('/api/departments')
        ->assertUnauthorized()
        ->assertJsonPath('message', 'Unauthenticated.');
});

it('returns a list of departments for authenticated users', function (): void {
    $user = User::factory()->create();
    Department::factory()->create(['code' => 'HRD', 'name' => 'Human Resources']);
    Department::factory()->create(['code' => 'ITD', 'name' => 'IT Department']);

    Sanctum::actingAs($user);

    $response = $this->getJson('/api/departments');

    $response
        ->assertOk()
        ->assertJsonPath('message', 'Departments fetched successfully')
        ->assertJsonCount(2, 'data')
        ->assertJsonStructure([
            'data' => [
                ['id', 'code', 'name', 'created_at', 'updated_at'],
            ],
        ]);
});

it('returns an empty department list when no departments exist', function (): void {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/departments')
        ->assertOk()
        ->assertJsonPath('message', 'Departments fetched successfully')
        ->assertJsonCount(0, 'data');
});

it('allows viewer users to list departments', function (): void {
    $user = User::factory()->viewer()->create();
    Department::factory()->create(['code' => 'HRD', 'name' => 'Human Resources']);

    Sanctum::actingAs($user);

    $this->getJson('/api/departments')
        ->assertOk()
        ->assertJsonPath('message', 'Departments fetched successfully')
        ->assertJsonCount(1, 'data');
});

it('shows a single department for authenticated users', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create([
        'code' => 'FIN',
        'name' => 'Finance',
    ]);

    Sanctum::actingAs($user);

    $this->getJson("/api/departments/{$department->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Department fetched successfully')
        ->assertJsonPath('data.id', $department->id)
        ->assertJsonPath('data.code', 'FIN')
        ->assertJsonPath('data.name', 'Finance')
        ->assertJsonStructure([
            'message',
            'data' => ['id', 'code', 'name', 'created_at', 'updated_at'],
        ]);
});

it('allows authenticated users to create a department', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $response = $this->postJson('/api/departments', [
        'code' => 'MKT',
        'name' => 'Marketing',
    ]);

    $response
        ->assertStatus(201)
        ->assertJsonPath('message', 'Department created successfully')
        ->assertJsonPath('data.code', 'MKT')
        ->assertJsonPath('data.name', 'Marketing')
        ->assertJsonStructure([
            'message',
            'data' => ['id', 'code', 'name', 'created_at', 'updated_at'],
        ]);

    $this->assertDatabaseHas('departments', [
        'code' => 'MKT',
        'name' => 'Marketing',
    ]);
});

it('validates department creation', function (): void {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    // Code is required, unique
    Department::factory()->create(['code' => 'HRD']);

    $response = $this->postJson('/api/departments', [
        'code' => 'HRD',
        'name' => '',
    ]);

    $response
        ->assertStatus(422)
        ->assertJsonValidationErrors(['code', 'name'])
        ->assertJsonPath('errors.code.0', 'The code has already been taken.')
        ->assertJsonPath('errors.name.0', 'The name field is required.');
});

it('allows authenticated users to update a department', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create(['code' => 'HRD', 'name' => 'Human Resources']);

    Sanctum::actingAs($user);

    $response = $this->putJson("/api/departments/{$department->id}", [
        'code' => 'HRD-NEW',
        'name' => 'HR Operations',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('message', 'Department updated successfully')
        ->assertJsonPath('data.code', 'HRD-NEW')
        ->assertJsonPath('data.name', 'HR Operations')
        ->assertJsonStructure([
            'message',
            'data' => ['id', 'code', 'name', 'created_at', 'updated_at'],
        ]);

    $this->assertDatabaseHas('departments', [
        'id' => $department->id,
        'code' => 'HRD-NEW',
        'name' => 'HR Operations',
    ]);
});

it('allows updating a department without changing its code', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create(['code' => 'OPS', 'name' => 'Operations']);

    Sanctum::actingAs($user);

    $this->putJson("/api/departments/{$department->id}", [
        'code' => 'OPS',
        'name' => 'Operations Excellence',
    ])
        ->assertOk()
        ->assertJsonPath('data.code', 'OPS')
        ->assertJsonPath('data.name', 'Operations Excellence');
});

it('validates unique department code when updating a department', function (): void {
    $user = User::factory()->create();
    Department::factory()->create(['code' => 'HRD']);
    $department = Department::factory()->create(['code' => 'FIN']);

    Sanctum::actingAs($user);

    $this->putJson("/api/departments/{$department->id}", [
        'code' => 'HRD',
        'name' => 'Finance',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['code']);
});

it('returns not found for an unknown department', function (): void {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/departments/00000000-0000-0000-0000-000000000000')
        ->assertNotFound()
        ->assertJsonPath('message', 'Resource not found.');
});

it('returns not found for an invalid department uuid route', function (): void {
    $user = User::factory()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/departments/not-a-uuid')
        ->assertNotFound()
        ->assertJsonPath('message', 'Resource not found.');
});

it('allows authenticated users to delete a department without employees', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();

    Sanctum::actingAs($user);

    $response = $this->deleteJson("/api/departments/{$department->id}");

    $response
        ->assertOk()
        ->assertJsonPath('message', 'Department deleted successfully');

    $this->assertDatabaseMissing('departments', [
        'id' => $department->id,
    ]);
});

it('does not allow deleting a department that has active employees', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();
    Employee::factory()->create(['department_id' => $department->id]);

    Sanctum::actingAs($user);

    $response = $this->deleteJson("/api/departments/{$department->id}");

    $response
        ->assertStatus(409)
        ->assertJsonPath('message', 'Cannot delete department. There are employees assigned to it.');

    $this->assertDatabaseHas('departments', [
        'id' => $department->id,
    ]);
});

it('does not allow deleting a department that only has soft deleted employees', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create();
    $employee = Employee::factory()->create(['department_id' => $department->id]);

    $employee->delete();

    Sanctum::actingAs($user);

    $this->deleteJson("/api/departments/{$department->id}")
        ->assertStatus(409)
        ->assertJsonPath('message', 'Cannot delete department. There are employees assigned to it.');

    $this->assertDatabaseHas('departments', [
        'id' => $department->id,
    ]);
});
