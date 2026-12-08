<?php

namespace App\Modules\AccessControl\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreDirectoryRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'name' => ['required', 'string', 'max:125', 'not_in:super-admin,platform-admin,security-admin,operations-admin,product-admin,finance-manager,finance-viewer,support-agent,viewer'],
        ];
    }
}
