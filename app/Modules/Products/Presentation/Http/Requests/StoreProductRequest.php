<?php

namespace App\Modules\Products\Presentation\Http\Requests;

use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Http\FormRequest;

final class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:products,code'],
            'description' => ['nullable', 'string'],
        ];
    }
}
