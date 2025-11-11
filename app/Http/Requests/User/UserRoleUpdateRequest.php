<?php

namespace App\Http\Requests\User;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRoleUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $authUser = $this->user();

        if (!$authUser || !$authUser->hasRole(RoleEnum::ADMIN->value)) {
            return false;
        }

        $targetUser = $this->route('user');

        if ($authUser->is($targetUser)) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $availableRoles = array_map(
            static fn (RoleEnum $role) => $role->value,
            RoleEnum::cases()
        );

        return [
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['string', 'distinct', Rule::in($availableRoles)],
        ];
    }
}


