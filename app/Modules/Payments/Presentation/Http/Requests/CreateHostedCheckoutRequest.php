<?php

namespace App\Modules\Payments\Presentation\Http\Requests;

use App\Modules\Integrations\Infrastructure\Persistence\Eloquent\ProductApiClient;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateHostedCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('integration.client') instanceof ProductApiClient;
    }

    public function rules(): array
    {
        return [
            'gateway' => ['required', 'string', Rule::in(app(GatewayRegistry::class)->hostedCheckoutCodes())],
            'environment' => ['nullable', 'string', Rule::in(['sandbox', 'production'])],
            'payment_method' => ['required', 'string', 'max:64'],
            'billing_data' => ['required', 'array'],
            'billing_data.first_name' => ['required', 'string', 'max:100'],
            'billing_data.last_name' => ['required', 'string', 'max:100'],
            'billing_data.email' => ['required', 'email', 'max:191'],
            'billing_data.phone_number' => ['required', 'string', 'max:32'],
            'billing_data.apartment' => ['required', 'string', 'max:100'],
            'billing_data.street' => ['required', 'string', 'max:191'],
            'billing_data.building' => ['required', 'string', 'max:100'],
            'billing_data.city' => ['required', 'string', 'max:100'],
            'billing_data.country' => ['required', 'string', 'max:3'],
            'billing_data.floor' => ['required', 'string', 'max:100'],
            'billing_data.state' => ['required', 'string', 'max:100'],
            'return_url' => ['nullable', 'url', 'max:2000'],
            'metadata' => ['sometimes', 'array'],
            'metadata.*' => ['string', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['payment_method' => strtolower((string) $this->input('payment_method'))]);
    }
}
