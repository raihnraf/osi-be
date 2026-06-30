<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::post('/departments', [DepartmentController::class, 'store']);
    Route::get('/departments/{department}', [DepartmentController::class, 'show'])->whereUuid('department');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->whereUuid('department');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->whereUuid('department');

    Route::post('/employees', [EmployeeController::class, 'store']);
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::get('/employees/export', [EmployeeController::class, 'export']);
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->whereUuid('employee');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->whereUuid('employee');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->whereUuid('employee');
});
