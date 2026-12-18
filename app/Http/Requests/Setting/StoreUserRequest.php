<?php

namespace App\Http\Requests\Setting;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rule;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.create');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            'branch_id' => ['nullable', 'exists:branches,id'],
            // Hanya Super Admin yang mengirim role; selain itu diabaikan oleh UserService
            'roles' => [$this->user()->can('users.assign-role') ? 'required' : 'nullable', 'array', 'max:1'],
            'roles.*' => [Rule::in(UserRole::names())],
            'is_active' => ['boolean'],
        ];
    }
}
