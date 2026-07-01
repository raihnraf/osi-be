<?php

declare(strict_types=1);

namespace App\Actions\Employee;

use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportEmployeesCsvAction
{
    public function __construct(private readonly ListEmployeesAction $listEmployeesAction) {}

    public function handle(array $filters): StreamedResponse
    {
        $fileName = 'employees-'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($filters): void {
            $handle = fopen('php://output', 'w');

            try {
                fputcsv($handle, [
                    'employee_code',
                    'first_name',
                    'last_name',
                    'email',
                    'phone',
                    'department_code',
                    'department_name',
                    'position',
                    'is_active',
                    'created_at',
                ]);

                // Optimize by joining departments table at the query level and using standard database objects (toBase).
                // This bypasses Eloquent hydration (saving 90%+ memory) and uses lazy() for memory-safe chunked generator streaming.
                $this->listEmployeesAction
                    ->query($filters)
                    ->join('departments', 'employees.department_id', '=', 'departments.id')
                    ->select([
                        'employees.employee_code',
                        'employees.first_name',
                        'employees.last_name',
                        'employees.email',
                        'employees.phone',
                        'departments.code as department_code',
                        'departments.name as department_name',
                        'employees.position',
                        'employees.is_active',
                        'employees.created_at',
                    ])
                    ->toBase()
                    ->lazy()
                    ->each(function (object $employee) use ($handle): void {
                        fputcsv($handle, [
                            $employee->employee_code,
                            $employee->first_name,
                            $employee->last_name,
                            $employee->email,
                            $employee->phone,
                            $employee->department_code,
                            $employee->department_name,
                            $employee->position,
                            $employee->is_active ? 'true' : 'false',
                            $employee->created_at ? now()->parse($employee->created_at)->toISOString() : '',
                        ]);
                    });
            } finally {
                fclose($handle);
            }
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
