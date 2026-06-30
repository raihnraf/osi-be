<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Employee\ExportEmployeesCsvAction;
use App\Actions\Employee\ListEmployeesAction;
use App\Actions\Employee\UpsertEmployeeAction;
use App\Http\Requests\EmployeeExportRequest;
use App\Http\Requests\EmployeeIndexRequest;
use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly ListEmployeesAction $listEmployeesAction,
        private readonly ExportEmployeesCsvAction $exportEmployeesCsvAction,
        private readonly UpsertEmployeeAction $upsertEmployeeAction,
    ) {
        $this->authorizeResource(Employee::class, 'employee');
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = $this->upsertEmployeeAction->store($request->validated(), $request->user());

        return (new EmployeeResource($employee))
            ->additional(['message' => 'Employee created successfully'])
            ->response()
            ->setStatusCode(201);
    }

    public function index(EmployeeIndexRequest $request): AnonymousResourceCollection
    {
        $employees = $this->listEmployeesAction->paginate($request->filters());

        return EmployeeResource::collection($employees)->additional([
            'message' => 'Employees fetched successfully',
        ]);
    }

    public function export(EmployeeExportRequest $request): StreamedResponse
    {
        $this->authorize('export', Employee::class);

        return $this->exportEmployeesCsvAction->handle($request->filters());
    }

    public function show(Employee $employee): EmployeeResource
    {
        $employee->load('department');

        return (new EmployeeResource($employee))->additional([
            'message' => 'Employee fetched successfully',
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): EmployeeResource
    {
        $employee = $this->upsertEmployeeAction->update($employee, $request->validated(), $request->user());

        return (new EmployeeResource($employee))->additional([
            'message' => 'Employee updated successfully',
        ]);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $employee->delete();

        return ApiResponse::message('Employee deleted successfully');
    }
}
