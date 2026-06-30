<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Auth\LoginUserAction;
use App\Actions\Auth\LogoutUserAction;
use App\Http\Requests\LoginRequest;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly LoginUserAction $loginUserAction,
        private readonly LogoutUserAction $logoutUserAction,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $payload = $this->loginUserAction->handle($request->validated(), (string) $request->userAgent());

        return ApiResponse::success($payload, 'Login successful');
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $user ? [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'created_at' => $user->created_at?->toISOString(),
        ] : null;

        return ApiResponse::success($data, 'Authenticated user fetched successfully');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->logoutUserAction->handle($request);

        return ApiResponse::message('Logout successful');
    }
}
