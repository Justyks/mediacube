<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Events\UserRegistered;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\JWTGuard;

class AuthService
{
    public function register(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $user->assignRole(RoleEnum::VIEWER->value);


        UserRegistered::dispatch($user);


        return $user;
    }

    public function login(array $credentials): array
    {
        $guard = $this->guard();

        if (
            !$token = $guard->attempt([
                'email' => $credentials['email'],
                'password' => $credentials['password'],
            ])
        ) {
            throw ValidationException::withMessages([
                'email' => ['Неверный e-mail или пароль.'],
            ]);
        }

        /** @var User $user */
        $user = $guard->user();

        if (!$user->hasVerifiedEmail()) {
            $guard->logout();

            throw ValidationException::withMessages([
                'email' => ['E-mail не подтвержден.'],
            ]);
        }

        return $this->formatTokenResponse($token, $user);
    }

    public function logout(): void
    {
        $guard = $this->guard();

        if ($guard->check()) {
            $guard->logout();
        }
    }

    public function refresh(): array
    {
        $guard = $this->guard();

        try {
            $token = $guard->refresh();
        } catch (\Throwable) {
            throw new AuthenticationException('Не удалось обновить токен.');
        }

        return $this->formatTokenResponse($token);
    }

    public function me(): User
    {
        /** @var User $user */
        $user = $this->guard()->user();

        return $user;
    }

    public function resendVerification(User $user): void
    {
        if ($user->hasVerifiedEmail()) {
            throw new AuthenticationException('Почта уже подтверждена.');
        }
        UserRegistered::dispatch($user);
    }

    public function verifyEmail(User $user): array
    {
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $token = $this->guard()->login($user);

        return $this->formatTokenResponse($token, $user);
    }

    private function formatTokenResponse(string $token, ?User $user = null): array
    {
        $guard = $this->guard();

        $user ??= $guard->user();

        if ($user instanceof User) {
            $user->load('roles');
        }

        return [
            'token' => $token,
            'token_type' => 'bearer',
            'expires_in' => $guard->factory()->getTTL() * 60,
            'user' => $user,
        ];
    }

    private function guard(): JWTGuard
    {
        /** @var JWTGuard $guard */
        $guard = Auth::guard('api');

        return $guard;
    }
}

