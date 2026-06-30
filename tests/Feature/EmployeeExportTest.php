<?php

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('exports filtered employees as csv', function (): void {
    $user = User::factory()->create();
    $department = Department::factory()->create([
        'code' => 'IT',
        'name' => 'Information Technology',
    ]);

    Employee::factory()->create([
        'employee_code' => 'EMP-55555',
        'first_name' => 'Nadia',
        'email' => 'nadia@example.com',
        'department_id' => $department->id,
    ]);

    Employee::factory()->create([
        'employee_code' => 'EMP-66666',
        'first_name' => 'Other',
        'email' => 'other@example.com',
        'department_id' => $department->id,
    ]);

    Sanctum::actingAs($user);

    $response = $this->get('/api/employees/export?search=Nadia');
    $content = $response->streamedContent();

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
    expect($content)->toContain('EMP-55555');
    expect($content)->not->toContain('EMP-66666');
});

it('forbids viewer users from exporting employees', function (): void {
    $user = User::factory()->viewer()->create();

    Sanctum::actingAs($user);

    $this->getJson('/api/employees/export')
        ->assertForbidden()
        ->assertJsonPath('message', 'This action is unauthorized.');
});
