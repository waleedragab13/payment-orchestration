<?php

namespace App\Modules\Payments\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StorePaymentIntentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['idempotency_key' => $this->header('Idempotency-Key')]);
    }

    public function authorize(): bool
    {
        return $this->attributes->get('integration.client') !== null;
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'string', 'min:8', 'max:191'],
            'source_subdomain' => ['required', 'string', 'max:63', 'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/i'],
            'external_reference' => ['required', 'string', 'max:191'],
            'amount' => ['required', 'string', 'regex:/^-?\d+(?:\.\d{1,4})?$/'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'metadata' => ['nullable', 'array', 'max:50'],
            'metadata.*' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, mixed> */
    public function canonicalPayload(): array
    {
        return [
            'source_subdomain' => strtolower($this->string('source_subdomain')->toString()),
            'external_reference' => $this->string('external_reference')->toString(),
            'amount' => $this->string('amount')->toString(),
            'currency' => $this->string('currency')->toString(),
            'description' => $this->input('description'),
            'metadata' => $this->input('metadata', []),
        ];
    }

    public function idempotencyKey(): string
    {
        return $this->string('idempotency_key')->toString();
    }
}
