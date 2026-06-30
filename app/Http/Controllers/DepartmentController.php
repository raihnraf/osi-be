<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Department\DeleteDepartmentAction;
use App\Actions\Department\ListDepartmentsAction;
use App\Actions\Department\UpsertDepartmentAction;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\UpdateDepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DepartmentController extends Controller
{
    public function __construct(
        private readonly ListDepartmentsAction $listDepartmentsAction,
        private readonly UpsertDepartmentAction $upsertDepartmentAction,
        private readonly DeleteDepartmentAction $deleteDepartmentAction,
    ) {
        $this->authorizeResource(Department::class, 'department');
    }

    public function index(): AnonymousResourceCollection
    {
        $departments = $this->listDepartmentsAction->handle();

        return DepartmentResource::collection($departments)->additional([
            'message' => 'Departments fetched successfully',
        ]);
    }

    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $department = $this->upsertDepartmentAction->store($request->validated());

        return (new DepartmentResource($department))
            ->additional(['message' => 'Department created successfully'])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Department $department): DepartmentResource
    {
        return (new DepartmentResource($department))->additional([
            'message' => 'Department fetched successfully',
        ]);
    }

    public function update(UpdateDepartmentRequest $request, Department $department): DepartmentResource
    {
        $department = $this->upsertDepartmentAction->update($department, $request->validated());

        return (new DepartmentResource($department))->additional([
            'message' => 'Department updated successfully',
        ]);
    }

    public function destroy(Department $department): JsonResponse
    {
        $this->deleteDepartmentAction->handle($department);

        return ApiResponse::message('Department deleted successfully');
    }
}
