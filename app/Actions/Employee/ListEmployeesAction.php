<?php

declare(strict_types=1);

namespace App\Actions\Employee;

use App\Http\Requests\EmployeeIndexRequest;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class ListEmployeesAction
{
    public function query(array $filters): Builder
    {
        $query = Employee::query()->with('department');

        if ($search = $filters['search'] ?? null) {
            $query->where(function (Builder $builder) use ($search): void {
                $like = "%{$search}%";

                $builder
                    ->where('employees.employee_code', 'like', $like)
                    ->orWhere('employees.first_name', 'like', $like)
                    ->orWhere('employees.last_name', 'like', $like)
                    ->orWhere('employees.email', 'like', $like)
                    ->orWhere('employees.position', 'like', $like);
            });
        }

        if ($departmentId = $filters['department_id'] ?? null) {
            $query->where('employees.department_id', $departmentId);
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('employees.is_active', $filters['is_active']);
        }

        $sort = in_array($filters['sort'] ?? null, EmployeeIndexRequest::ALLOWED_SORTS, true)
            ? $filters['sort']
            : 'created_at';

        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy("employees.{$sort}", $direction)->orderBy('employees.id');
    }

    public function paginate(array $filters): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);

        return $this->query($filters)->paginate($perPage)->withQueryString();
    }
}
