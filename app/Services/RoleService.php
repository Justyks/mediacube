<?php

namespace App\Services;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class RoleService
{
    private const ROLES_CACHE_KEY = 'meta:roles';
    private const CACHE_TTL_MINUTES = 60;

    public function roles(): array
    {
        return Cache::remember(
            self::ROLES_CACHE_KEY,
            now()->addMinutes(self::CACHE_TTL_MINUTES),
            function () {
                $labels = RoleEnum::labels();

                return collect(RoleEnum::cases())->map(function (RoleEnum $role) use ($labels) {
                    return [
                        'value' => $role->value,
                        'label' => $labels[$role->value] ?? $role->value,
                    ];
                })->values()->all();
            }
        );
    }

    public function syncUserRoles(User $user, array $roles): User
    {
        $normalizedRoles = collect($roles)
            ->map(static fn (RoleEnum|string $role) => $role instanceof RoleEnum ? $role->value : $role)
            ->unique()
            ->values()
            ->all();

        $user->syncRoles($normalizedRoles);

        return $user->load('roles');
    }

    public function flushRolesCache(): void
    {
        Cache::forget(self::ROLES_CACHE_KEY);
    }
}


