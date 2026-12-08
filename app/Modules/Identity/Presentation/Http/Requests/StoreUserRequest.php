<?php

namespace App\Modules\Identity\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasUserAdministrationAccess() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
            'access_type' => ['required', 'string', 'in:super_admin,platform_admin,security_admin,operations_admin,product_admin,custom_role'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ];
    }
}
