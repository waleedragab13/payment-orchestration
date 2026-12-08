<?php

namespace App\Modules\AccessControl\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product && $this->user()?->hasProductPermission($product->getKey(), 'roles.update') === true;
    }

    public function rules(): array
    {
        return ['name' => ['required', 'string', 'max:125', 'not_in:super-admin']];
    }
}
