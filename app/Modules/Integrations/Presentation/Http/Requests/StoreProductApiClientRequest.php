<?php

namespace App\Modules\Integrations\Presentation\Http\Requests;

use App\Models\User;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Laravel\Passport\Passport;

final class StoreProductApiClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof Product
            && $this->user() instanceof User
            && $this->user()->canAccessProduct($product->getKey())
            && $this->user()->canManageProduct($product->getKey());
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:160'],
            'scopes' => ['required', 'array', 'min:1'],
            'scopes.*' => ['string', Rule::in(Passport::scopeIds())],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ];
    }
}
