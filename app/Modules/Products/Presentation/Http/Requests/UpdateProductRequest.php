<?php

namespace App\Modules\Products\Presentation\Http\Requests;

use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($product = $this->route('product')) instanceof Product && $this->user()?->can('update', $product);
    }

    public function rules(): array
    {
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('products', 'code')->ignore($product?->id)],
            'description' => ['nullable', 'string'],
        ];
    }
}
