<?php

namespace App\Modules\AccessControl\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StorePermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPlatformAdminAccess() === true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:125', 'unique:permissions,name']];
    }
}
