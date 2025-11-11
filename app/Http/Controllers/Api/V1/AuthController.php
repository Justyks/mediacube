<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResendVerificationRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService)
    {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated())->load('roles');

        return api_response([
            'user' => UserResource::make($user),
        ], 201);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $data = $this->authService->login($request->validated());

        return api_response([
            'token' => $data['token'],
            'token_type' => $data['token_type'],
            'expires_in' => $data['expires_in'],
            'user' => UserResource::make($data['user']->loadMissing('roles')),
        ]);
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return api_response([
            'message' => 'Вы вышли из системы.',
        ]);
    }

    public function refresh(): JsonResponse
    {
        $data = $this->authService->refresh();

        return api_response([
            'token' => $data['token'],
            'token_type' => $data['token_type'],
            'expires_in' => $data['expires_in'],
            'user' => UserResource::make($data['user']->loadMissing('roles')),
        ]);
    }

    public function me(): JsonResponse
    {
        return api_response(UserResource::make($this->authService->me()->load('roles')));
    }

    public function verifyEmail(Request $request, int $id, string $hash): JsonResponse
    {
        if (!$request->hasValidSignature()) {
            return api_error('Неверная или просроченная ссылка подтверждения.', 422);
        }

        $user = User::findOrFail($id);

        if (!hash_equals($hash, sha1($user->getEmailForVerification()))) {
            throw ValidationException::withMessages([
                'email' => ['Некорректная ссылка подтверждения.'],
            ]);
        }

        $data = $this->authService->verifyEmail($user);

        return api_response([
            'token' => $data['token'],
            'token_type' => $data['token_type'],
            'expires_in' => $data['expires_in'],
            'user' => UserResource::make($data['user']->loadMissing('roles')),
        ]);
    }

    public function resendVerification(ResendVerificationRequest $request): JsonResponse
    {
        $email = $request->email;

        $user = User::where('email', $email)->first();

        if (!$user) {
            return api_error('Пользователь не найден.', 404);
        }

        $this->authService->resendVerification($user);

        return api_response([
            'message' => 'Письмо с подтверждением отправлено повторно.',
        ]);
    }
}

