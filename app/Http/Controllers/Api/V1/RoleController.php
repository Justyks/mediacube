<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserRoleUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roleService,
        private readonly AnalyticsService $analyticsService,
    ) {
    }

    public function roles(): JsonResponse
    {
        return api_response([
            'roles' => $this->roleService->roles(),
        ]);
    }

    public function syncUserRoles(UserRoleUpdateRequest $request, User $user): JsonResponse
    {
        $roles = collect($request->validated('roles'))->unique()->values()->all();

        $updatedUser = $this->roleService->syncUserRoles($user, $roles);

        $this->analyticsService->flush();

        return api_response([
            'user' => UserResource::make($updatedUser),
        ]);
    }
}

