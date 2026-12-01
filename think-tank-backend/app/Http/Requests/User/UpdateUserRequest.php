<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $this->user()->can('update', $user);
    }

    public function rules(): array
    {
        $userId = $this->route('user')->id;
        $canManageUsers = $this->user()->can('edit users');

        return [
            'username' => ['sometimes', 'string', 'max:50', Rule::unique('users')->ignore($userId)],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users')->ignore($userId)],
            'first_name' => 'sometimes|string|max:100',
            'last_name' => 'sometimes|string|max:100',
            'bio' => 'nullable|string|max:1000',
            'specialization' => 'nullable|string|max:255',
            'role_id' => [
                'sometimes',
                'exists:roles,id',
                Rule::prohibitedIf(!$canManageUsers),
            ],
            'status' => [
                'sometimes',
                'in:active,inactive,suspended',
                Rule::prohibitedIf(!$canManageUsers),
            ],
        ];
    }
}