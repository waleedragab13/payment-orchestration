<?php

namespace App\Modules\PaymentGateways\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Audit\Infrastructure\Persistence\Eloquent\AuditLog;
use App\Modules\PaymentGateways\Domain\Services\GatewayAccountContext;
use App\Modules\PaymentGateways\Domain\Services\GatewayDiagnosticResult;
use App\Modules\PaymentGateways\Domain\Services\GatewayManifest;
use App\Modules\PaymentGateways\Domain\Services\GatewayRegistry;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentGatewayAccountRecord;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class AdminGatewayAccountController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function catalog(GatewayRegistry $gateways): Response
    {
        $this->authorizeGlobalPermission('gateways.view');
        $counts = DB::table('payment_gateway_accounts')
            ->join('payment_gateways', 'payment_gateways.id', '=', 'payment_gateway_accounts.payment_gateway_id')
            ->select('payment_gateways.code', DB::raw('count(*) as account_count'), DB::raw("sum(payment_gateway_accounts.status = 'active') as active_account_count"))
            ->groupBy('payment_gateways.code')
            ->get()
            ->keyBy('code');

        return Inertia::render('Admin/Gateways/Catalog', [
            'gateways' => collect($gateways->publicManifests())->map(function (array $manifest) use ($counts): array {
                $count = $counts->get($manifest['code']);

                return $manifest + [
                    'account_count' => (int) ($count?->account_count ?? 0),
                    'active_account_count' => (int) ($count?->active_account_count ?? 0),
                ];
            })->values(),
        ]);
    }

    public function index(Request $request, GatewayRegistry $gateways): Response
    {
        $this->authorize('viewAny', PaymentGatewayAccountRecord::class);
        $query = PaymentGatewayAccountRecord::query()->with('gateway');
        $query->when($request->string('q')->trim()->toString(), function ($builder, string $search): void {
            $builder->where(function ($nested) use ($search): void {
                $nested->where('display_name', 'like', '%'.$search.'%')
                    ->orWhere('merchant_reference', 'like', '%'.$search.'%')
                    ->orWhere('provider_account_identifier', 'like', '%'.$search.'%');
            });
        });
        $query->when($request->string('gateway')->toString(), fn ($builder, string $gateway) => $builder->whereHas('gateway', fn ($related) => $related->where('code', $gateway)));
        $query->when($request->string('environment')->toString(), fn ($builder, string $environment) => $builder->where('environment', $environment));
        $query->when($request->string('status')->toString(), fn ($builder, string $status) => $builder->where('status', $status));
        $query->when($request->integer('product_id'), fn ($builder, int $productId) => $builder->whereHas('productAssignments', fn ($related) => $related->where('product_id', $productId)->where('status', 'active')));

        $accounts = $query->orderBy('display_name')->orderBy('id')->paginate(25)->withQueryString();
        $accounts->setCollection($accounts->getCollection()->map(fn (PaymentGatewayAccountRecord $account): array => $this->publicAccount($account, $gateways->manifest((string) $account->gateway?->code))));

        return Inertia::render('Admin/GatewayAccounts/Index', [
            'accounts' => $accounts,
            'gateways' => $gateways->publicManifests(),
            'products' => Product::query()->active()->orderBy('name')->get(['id', 'name', 'code']),
            'currencies' => DB::table('currencies')->where('is_active', true)->orderBy('code')->get(['code', 'name', 'minor_units']),
            'filters' => $request->only(['q', 'gateway', 'environment', 'status', 'product_id']),
        ]);
    }

    public function show(PaymentGatewayAccountRecord $account, GatewayRegistry $gateways): Response
    {
        $this->authorize('view', $account);
        $account->loadMissing('gateway');
        $manifest = $gateways->manifest((string) $account->gateway?->code);

        return Inertia::render('Admin/GatewayAccounts/Show', [
            'account' => $this->publicAccount($account, $manifest),
            'gateway' => $manifest->toPublicArray(),
            'products' => Product::query()->active()->orderBy('name')->get(['id', 'name', 'code']),
            'currencies' => DB::table('currencies')->where('is_active', true)->orderBy('code')->get(['code', 'name', 'minor_units']),
            'audit_history' => AuditLog::query()->where(function ($query) use ($account): void {
                $query->where(function ($subject) use ($account): void {
                    $subject->where('subject_type', PaymentGatewayAccountRecord::class)->where('subject_id', (string) $account->getKey());
                })->orWhere(function ($target) use ($account): void {
                    $target->where('target_type', PaymentGatewayAccountRecord::class)->where('target_id', (string) $account->getKey());
                });
            })->latest('created_at')->limit(50)->get(['action', 'actor_id', 'product_id', 'metadata', 'created_at']),
        ]);
    }

    public function store(Request $request, GatewayRegistry $gateways): RedirectResponse
    {
        $this->authorize('create', PaymentGatewayAccountRecord::class);
        $data = $request->validate($this->baseRules($gateways, true));
        $manifest = $gateways->manifest((string) $data['gateway']);
        $credentials = $this->validatedManifestValues($request, $manifest, 'credentials', true);
        $configuration = $this->validatedManifestValues($request, $manifest, 'configuration', true);
        $accountId = $this->saveAccount($data, $manifest, $credentials, $configuration);
        $this->audit->record('gateway.account.created', PaymentGatewayAccountRecord::class, (string) $accountId, null, $this->safeAuditMetadata($data, $manifest));

        return redirect()->route('admin.gateway-accounts.show', $accountId)->with('status', $manifest->displayName.' account created. Credentials will not be displayed again.');
    }

    public function update(PaymentGatewayAccountRecord $account, Request $request, GatewayRegistry $gateways): RedirectResponse
    {
        $this->authorize('update', $account);
        $manifest = $gateways->manifest((string) $account->gateway?->code);
        $data = $request->validate($this->baseRules($gateways, false, $manifest));
        $incomingCredentials = $this->fieldValues($request, $manifest, 'credentials');
        foreach ($manifest->credentialSchema as $field) {
            if (($field['secret'] ?? false) === true && array_key_exists((string) $field['key'], $incomingCredentials) && $incomingCredentials[(string) $field['key']] !== '') {
                throw ValidationException::withMessages(['credentials.'.(string) $field['key'] => 'Use the explicit credential rotation action for secret fields.']);
            }
        }
        $credentials = $this->decrypt($account->credentials_encrypted);
        $configuration = $this->decrypt($account->configuration_encrypted);
        $configuration = array_replace($configuration, $this->validatedManifestValues($request, $manifest, 'configuration', false, $configuration));
        if ($data['region'] !== null && array_key_exists('region', $configuration)) {
            $configuration['region'] = $data['region'];
        }
        $safeCredentials = array_filter($incomingCredentials, function ($value, string $key) use ($manifest): bool {
            $field = collect($manifest->credentialSchema)->firstWhere('key', $key);

            return ($field['secret'] ?? false) !== true && $value !== null && $value !== '';
        }, ARRAY_FILTER_USE_BOTH);
        $credentials = array_replace($credentials, $safeCredentials);
        $this->validateMergedManifestValues($manifest, $credentials, $configuration);

        $account->forceFill([
            'display_name' => $data['display_name'],
            'provider_account_identifier' => $data['provider_account_identifier'],
            'merchant_reference' => $data['merchant_reference'] ?: $data['provider_account_identifier'],
            'environment' => $data['environment'],
            'region' => $data['region'] ?? null,
            'credentials_encrypted' => Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
            'configuration_encrypted' => Crypt::encryptString(json_encode($configuration, JSON_THROW_ON_ERROR)),
        ])->save();
        $this->audit->record('gateway.account.updated', PaymentGatewayAccountRecord::class, (string) $account->getKey(), null, $this->safeAuditMetadata($data, $manifest));

        return back()->with('status', 'Gateway account updated. Secret fields were preserved.');
    }

    public function assignments(PaymentGatewayAccountRecord $account, Request $request, GatewayRegistry $gateways): RedirectResponse
    {
        $this->authorize('assignProducts', $account);
        $data = $request->validate([
            'product_ids' => ['present', 'array'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'currencies' => ['present', 'array', 'min:1'],
            'currencies.*' => ['required', 'string', 'size:3', 'distinct', 'exists:currencies,code'],
        ]);
        $manifest = $gateways->manifest((string) $account->gateway?->code);
        $this->assertSupportedCurrencies($manifest, $data['currencies']);
        $productIds = array_map('intval', $data['product_ids']);
        DB::transaction(function () use ($account, $productIds, $data): void {
            DB::table('product_payment_gateway_accounts')->where('payment_gateway_account_id', $account->getKey())->update(['status' => 'inactive', 'updated_at' => now()]);
            foreach ($productIds as $productId) {
                DB::table('product_payment_gateway_accounts')->updateOrInsert(
                    ['product_id' => $productId, 'payment_gateway_account_id' => $account->getKey()],
                    ['status' => 'active', 'routing_priority' => 100, 'is_default' => false, 'created_at' => now(), 'updated_at' => now()],
                );
            }
            DB::table('gateway_account_currencies')->where('payment_gateway_account_id', $account->getKey())->delete();
            foreach ($data['currencies'] as $currency) {
                DB::table('gateway_account_currencies')->insert(['payment_gateway_account_id' => $account->getKey(), 'currency_code' => strtoupper($currency), 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        $this->audit->record('gateway.account.assignments_updated', PaymentGatewayAccountRecord::class, (string) $account->getKey(), null, ['product_count' => count($productIds), 'currencies' => array_values($data['currencies'])]);

        return back()->with('status', 'Gateway account product and currency assignments updated.');
    }

    public function rotate(PaymentGatewayAccountRecord $account, Request $request, GatewayRegistry $gateways): RedirectResponse
    {
        $this->authorize('rotateCredentials', $account);
        $manifest = $gateways->manifest((string) $account->gateway?->code);
        $data = $request->validate(['credential_key' => ['required', 'string'], 'credential_value' => ['required', 'string', 'max:1000']]);
        $key = (string) $data['credential_key'];
        $secretKeys = array_column(array_filter($manifest->credentialSchema, static fn (array $field): bool => ($field['secret'] ?? false) === true), 'key');
        abort_unless(in_array($key, $secretKeys, true), 422, 'A valid secret credential is required.');
        $credentials = $this->decrypt($account->credentials_encrypted);
        $account->forceFill([
            'previous_credentials_encrypted' => Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
            'previous_credentials_expires_at' => now()->addHours((int) config('payments.gateway_previous_credentials_grace_hours', 24)),
            'credentials_encrypted' => Crypt::encryptString(json_encode(array_replace($credentials, [$key => (string) $data['credential_value']]), JSON_THROW_ON_ERROR)),
        ])->save();
        $this->audit->record('gateway.account.credentials_rotated', PaymentGatewayAccountRecord::class, (string) $account->getKey(), null, ['credential_key' => $key, 'previous_credentials_grace_hours' => (int) config('payments.gateway_previous_credentials_grace_hours', 24)]);

        return back()->with('status', 'Credential rotated. Previous credentials remain available only for the configured in-flight grace period.');
    }

    public function status(PaymentGatewayAccountRecord $account, Request $request): RedirectResponse
    {
        $this->authorize('activate', $account);
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive', 'suspended'])]]);
        $account->forceFill(['status' => $data['status']])->save();
        $this->audit->record('gateway.account.status_changed', PaymentGatewayAccountRecord::class, (string) $account->getKey(), null, ['status' => $data['status']]);

        return back()->with('status', 'Gateway account status updated.');
    }

    public function diagnose(PaymentGatewayAccountRecord $account, GatewayRegistry $gateways): RedirectResponse
    {
        $this->authorize('runDiagnostics', $account);
        $manifest = $gateways->manifest((string) $account->gateway?->code);
        $result = $manifest->diagnostics?->diagnose($this->accountContext($account))
            ?? new GatewayDiagnosticResult('unsupported', 'This gateway does not expose a safe diagnostic capability.', [['key' => 'provider.diagnostics', 'status' => 'unsupported', 'message' => 'No safe provider diagnostic is registered.']]);
        $this->audit->record('gateway.account.diagnostics_run', PaymentGatewayAccountRecord::class, (string) $account->getKey(), null, ['status' => $result->status]);

        return back()->with('gateway_diagnostics', ['account_id' => $account->getKey(), ...$result->toArray()]);
    }

    /** @return array<string, mixed> */
    private function baseRules(GatewayRegistry $gateways, bool $create, ?GatewayManifest $manifest = null): array
    {
        $rules = [
            'gateway' => [$create ? 'required' : 'sometimes', 'string', Rule::in($gateways->hostedCheckoutCodes())],
            'display_name' => ['required', 'string', 'max:160'],
            'provider_account_identifier' => ['required', 'string', 'max:191'],
            'merchant_reference' => ['nullable', 'string', 'max:191'],
            'environment' => ['required', 'string', Rule::in(['sandbox', 'production'])],
            'region' => ['nullable', 'string', 'max:32'],
            'currencies' => [$create ? 'required' : 'sometimes', 'array', 'min:1'],
            'currencies.*' => ['required', 'string', 'size:3', 'distinct', 'exists:currencies,code'],
            'product_ids' => ['sometimes', 'array'],
            'product_ids.*' => ['integer', 'distinct', 'exists:products,id'],
            'credentials' => ['sometimes', 'array'],
            'configuration' => ['sometimes', 'array'],
        ];

        if ($manifest !== null) {
            $rules['gateway'] = ['sometimes', 'string', Rule::in([$manifest->code])];
        }

        return $rules;
    }

    /** @return array<string, mixed> */
    private function fieldValues(Request $request, GatewayManifest $manifest, string $group): array
    {
        $values = $request->input($group);
        $values = is_array($values) ? $values : [];
        $schema = $group === 'credentials' ? $manifest->credentialSchema : $manifest->configurationSchema;
        $allowed = array_column($schema, 'key');
        $unknown = array_diff(array_keys($values), $allowed);
        if ($unknown !== []) {
            throw ValidationException::withMessages([$group => 'Unknown gateway fields were supplied.']);
        }

        return array_filter($values, static fn ($value): bool => $value !== null && $value !== '');
    }

    /** @return array<string, mixed> */
    private function validatedManifestValues(Request $request, GatewayManifest $manifest, string $group, bool $required, array $existing = []): array
    {
        $values = array_replace($existing, $this->normalizeValues($manifest, $this->fieldValues($request, $manifest, $group), $group));
        $schema = $group === 'credentials' ? $manifest->credentialSchema : $manifest->configurationSchema;
        $rules = [];
        foreach ($schema as $field) {
            $key = (string) $field['key'];
            $rules[$key] = array_merge(['nullable'], is_array($field['validation'] ?? null) ? $field['validation'] : []);
            if (isset($field['options']) && array_key_exists($key, $values) && ! in_array($values[$key], $field['options'], true)) {
                throw ValidationException::withMessages([$group.'.'.$key => 'The selected gateway option is not supported.']);
            }
        }
        Validator::make($values, $rules)->validate();
        if ($required) {
            foreach ($schema as $field) {
                $key = (string) $field['key'];
                if (($field['required'] ?? false) === true && (! array_key_exists($key, $values) || $values[$key] === '' || $values[$key] === null)) {
                    throw ValidationException::withMessages([$group.'.'.$key => 'This gateway field is required.']);
                }
            }
        }

        return $values;
    }

    private function validateMergedManifestValues(GatewayManifest $manifest, array $credentials, array $configuration): void
    {
        $fake = new Request(['credentials' => $credentials, 'configuration' => $configuration]);
        $this->validatedManifestValues($fake, $manifest, 'credentials', true, $credentials);
        $this->validatedManifestValues($fake, $manifest, 'configuration', true, $configuration);
    }

    /** @return array<string, mixed> */
    private function normalizeValues(GatewayManifest $manifest, array $values, string $group): array
    {
        $schema = $group === 'credentials' ? $manifest->credentialSchema : $manifest->configurationSchema;
        foreach ($schema as $field) {
            $key = (string) $field['key'];
            if (! array_key_exists($key, $values)) {
                continue;
            }
            if (($field['type'] ?? '') === 'json' && is_string($values[$key])) {
                $decoded = json_decode($values[$key], true);
                if (! is_array($decoded)) {
                    throw ValidationException::withMessages([$group.'.'.$key => 'This field must contain valid JSON.']);
                }
                $values[$key] = $decoded;
            }
            if (($field['type'] ?? '') === 'list' && is_string($values[$key])) {
                $values[$key] = array_values(array_filter(array_map('trim', explode(',', $values[$key]))));
            }
            if (($field['type'] ?? '') === 'number' && is_numeric($values[$key])) {
                $values[$key] = (int) $values[$key];
            }
        }

        return $values;
    }

    private function saveAccount(array $data, GatewayManifest $manifest, array $credentials, array $configuration): int
    {
        $this->assertSupportedCurrencies($manifest, $data['currencies']);
        $accountId = DB::transaction(function () use ($data, $manifest, $credentials, $configuration): int {
            $gatewayId = DB::table('payment_gateways')->where('code', $manifest->code)->value('id');
            if ($gatewayId === null) {
                $gatewayId = DB::table('payment_gateways')->insertGetId([
                    'public_id' => (string) Str::ulid(), 'code' => $manifest->code, 'name' => $manifest->displayName,
                    'status' => 'active', 'capabilities' => json_encode($manifest->capabilities->values, JSON_THROW_ON_ERROR), 'metadata' => json_encode([], JSON_THROW_ON_ERROR),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $account = PaymentGatewayAccountRecord::query()->firstOrNew(['payment_gateway_id' => $gatewayId, 'merchant_reference' => $data['merchant_reference'] ?: $data['provider_account_identifier'], 'environment' => $data['environment']]);
            if (! $account->exists) {
                $account->public_id = (string) Str::ulid();
            }
            $account->forceFill([
                'display_name' => $data['display_name'], 'provider_account_identifier' => $data['provider_account_identifier'],
                'merchant_reference' => $data['merchant_reference'] ?: $data['provider_account_identifier'], 'region' => $data['region'] ?? ($configuration['region'] ?? null),
                'status' => 'active', 'credentials_encrypted' => Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
                'configuration_encrypted' => Crypt::encryptString(json_encode($configuration, JSON_THROW_ON_ERROR)),
            ])->save();
            $this->syncAssignments($account, array_map('intval', $data['product_ids'] ?? []), $data['currencies']);

            return (int) $account->getKey();
        });

        return $accountId;
    }

    private function syncAssignments(PaymentGatewayAccountRecord $account, array $productIds, array $currencies): void
    {
        DB::table('product_payment_gateway_accounts')->where('payment_gateway_account_id', $account->getKey())->update(['status' => 'inactive', 'updated_at' => now()]);
        foreach ($productIds as $productId) {
            DB::table('product_payment_gateway_accounts')->updateOrInsert(['product_id' => $productId, 'payment_gateway_account_id' => $account->getKey()], ['status' => 'active', 'routing_priority' => 100, 'is_default' => false, 'created_at' => now(), 'updated_at' => now()]);
        }
        DB::table('gateway_account_currencies')->where('payment_gateway_account_id', $account->getKey())->delete();
        foreach ($currencies as $currency) {
            DB::table('gateway_account_currencies')->insert(['payment_gateway_account_id' => $account->getKey(), 'currency_code' => strtoupper($currency), 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function assertSupportedCurrencies(GatewayManifest $manifest, array $currencies): void
    {
        $currencies = array_map('strtoupper', $currencies);
        $supported = array_map('strtoupper', $manifest->supportedCurrencies);
        if ($supported !== [] && array_diff($currencies, $supported) !== []) {
            throw ValidationException::withMessages(['currencies' => 'One or more currencies are not supported by this gateway.']);
        }
    }

    /** @return array<string, mixed> */
    private function publicAccount(PaymentGatewayAccountRecord $account, GatewayManifest $manifest): array
    {
        $credentials = $this->decrypt($account->credentials_encrypted);
        $configuration = $this->decrypt($account->configuration_encrypted);
        $safeConfiguration = [];
        foreach ($manifest->configurationSchema as $field) {
            $key = (string) $field['key'];
            if (($field['secret'] ?? false) !== true && array_key_exists($key, $configuration)) {
                $safeConfiguration[$key] = $configuration[$key];
            }
        }
        $products = DB::table('product_payment_gateway_accounts')->join('products', 'products.id', '=', 'product_payment_gateway_accounts.product_id')->where('payment_gateway_account_id', $account->getKey())->where('product_payment_gateway_accounts.status', 'active')->orderBy('products.name')->get(['products.id', 'products.name', 'products.code'])->values();

        return [
            'id' => $account->getKey(), 'display_name' => $account->display_name, 'gateway' => $account->gateway?->code, 'gateway_name' => $account->gateway?->name,
            'merchant_reference' => $account->merchant_reference, 'provider_account_identifier' => $account->provider_account_identifier,
            'environment' => $account->environment, 'region' => $account->region, 'status' => $account->status, 'configuration' => $safeConfiguration,
            'credential_status' => collect($manifest->credentialSchema)->mapWithKeys(fn (array $field): array => [(string) $field['key'] => array_key_exists((string) $field['key'], $credentials) && $credentials[(string) $field['key']] !== ''])->all(),
            'currencies' => DB::table('gateway_account_currencies')->where('payment_gateway_account_id', $account->getKey())->pluck('currency_code')->values()->all(),
            'products' => $products, 'created_at' => $account->created_at?->toISOString(), 'updated_at' => $account->updated_at?->toISOString(),
        ];
    }

    private function accountContext(PaymentGatewayAccountRecord $account): GatewayAccountContext
    {
        $account->loadMissing('gateway');

        return new GatewayAccountContext(
            id: (int) $account->getKey(),
            productId: null,
            gatewayCode: (string) $account->gateway?->code,
            environment: (string) $account->environment,
            credentials: $this->decrypt($account->credentials_encrypted),
            configuration: $this->decrypt($account->configuration_encrypted),
            previousCredentials: $account->previous_credentials_expires_at?->isFuture() === true
                ? $this->decrypt($account->previous_credentials_encrypted)
                : [],
        );
    }

    /** @return array<string, mixed> */
    private function safeAuditMetadata(array $data, GatewayManifest $manifest): array
    {
        return ['gateway' => $manifest->code, 'display_name' => $data['display_name'], 'provider_account_identifier' => $data['provider_account_identifier'], 'environment' => $data['environment'], 'region' => $data['region'] ?? null, 'currencies' => $data['currencies'] ?? []];
    }

    /** @return array<string, mixed> */
    private function decrypt(?string $encrypted): array
    {
        if (! is_string($encrypted) || $encrypted === '') {
            return [];
        }
        try {
            $decoded = json_decode(Crypt::decryptString($encrypted), true, 512, JSON_THROW_ON_ERROR);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable) {
            return [];
        }
    }

    private function authorizeGlobalPermission(string $permission): void
    {
        abort_unless(request()->user()?->hasGlobalPermission($permission), 403);
    }
}
