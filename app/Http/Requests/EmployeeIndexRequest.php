<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmployeeIndexRequest extends FormRequest
{
    public const ALLOWED_SORTS = [
        'employee_code',
        'first_name',
        'email',
        'created_at',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'uuid', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'in:'.implode(',', self::ALLOWED_SORTS)],
            'direction' => ['nullable', 'in:asc,desc'],
        ];
    }

    public function filters(): array
    {
        $search = trim((string) $this->input('search', ''));

        return [
            'search' => $search !== '' ? $search : null,
            'department_id' => $this->input('department_id'),
            'is_active' => $this->has('is_active') ? $this->boolean('is_active') : null,
            'per_page' => min((int) $this->input('per_page', 15), 100),
            'sort' => $this->input('sort', 'created_at'),
            'direction' => $this->input('direction', 'desc'),
        ];
    }
}
