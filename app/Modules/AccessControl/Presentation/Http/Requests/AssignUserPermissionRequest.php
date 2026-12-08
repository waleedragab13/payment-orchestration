<?php

namespace App\Modules\AccessControl\Presentation\Http\Requests;

use App\Modules\AccessControl\Domain\Services\PermissionCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class AssignUserPermissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'permission_id' => [
                'required',
                'integer',
                Rule::exists('permissions', 'id')->where(fn ($query) => $query
                    ->where('guard_name', 'web')
                    ->whereIn('name', array_column(PermissionCatalog::implemented(), 'name'))),
            ],
        ];
    }
}
