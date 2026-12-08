<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\PaymentGateways\Infrastructure\Persistence\Eloquent\PaymentGatewayAccountRecord;
use App\Modules\PaymentGateways\Infrastructure\Services\GatewayAccountResolver;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

final class GatewayAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        parent::tearDown();
    }

    public function test_global_admin_can_create_an_engaz_account_without_returning_secrets(): void
    {
        $admin = $this->admin();
        $product = $this->product('catalog');
        $this->currency('EGP');

        $response = $this->actingAs($admin)->post(route('admin.gateway-accounts.store'), $this->paytabsPayload($product));

        $response->assertRedirect();
        $account = PaymentGatewayAccountRecord::query()->firstOrFail();
        $this->assertDatabaseHas('product_payment_gateway_accounts', ['product_id' => $product->id, 'payment_gateway_account_id' => $account->id, 'status' => 'active']);
        $this->assertDatabaseHas('gateway_account_currencies', ['payment_gateway_account_id' => $account->id, 'currency_code' => 'EGP']);
        $this->assertNotSame('server-key-test', $account->credentials_encrypted);
        $this->assertStringNotContainsString('server-key-test', $account->credentials_encrypted);

        $show = $this->actingAs($admin)->get(route('admin.gateway-accounts.show', $account));
        $show->assertOk()->assertDontSee('server-key-test');
        $this->assertDatabaseHas('audit_logs', ['action' => 'gateway.account.created', 'subject_type' => PaymentGatewayAccountRecord::class, 'subject_id' => (string) $account->id]);
    }

    public function test_product_admin_cannot_view_or_manage_engaz_gateway_accounts(): void
    {
        $user = $this->user();
        $product = $this->product('restricted');
        $user->products()->attach($product->id, ['status' => 'active']);
        app(PermissionRegistrar::class)->setPermissionsTeamId($product->id);
        $role = Role::query()->firstOrCreate(['name' => 'product-admin', 'guard_name' => 'web', 'product_id' => $product->id]);
        $user->assignRole($role);
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);

        $this->actingAs($user)->get(route('admin.gateway-accounts.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.gateways.index'))->assertForbidden();
    }

    public function test_rotation_keeps_previous_secret_available_only_in_the_grace_window(): void
    {
        $admin = $this->admin();
        $product = $this->product('rotation');
        $this->currency('EGP');
        $this->actingAs($admin)->post(route('admin.gateway-accounts.store'), $this->paytabsPayload($product, 'old-server-key'))->assertRedirect();
        $account = PaymentGatewayAccountRecord::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.gateway-accounts.rotate', $account), [
            'credential_key' => 'server_key',
            'credential_value' => 'new-server-key',
        ])->assertRedirect();

        $context = app(GatewayAccountResolver::class)->resolveForProduct($product->id, 'paytabs', 'EGP');
        $this->assertSame('new-server-key', $context->credentials['server_key']);
        $this->assertSame('old-server-key', $context->previousCredentials['server_key']);
        $this->assertNotNull($account->fresh()->previous_credentials_expires_at);
    }

    public function test_resolver_uses_environment_and_stable_id_tie_breaking(): void
    {
        $product = $this->product('routing');
        $this->currency('EGP');
        $first = $this->account($product, 'sandbox', 'first', 0);
        $second = $this->account($product, 'sandbox', 'second', 0);
        $production = $this->account($product, 'production', 'production', 0);

        $resolved = app(GatewayAccountResolver::class)->resolveForProduct($product->id, 'paytabs', 'EGP');
        $this->assertSame($first->id, $resolved->id);
        $this->assertSame($production->id, app(GatewayAccountResolver::class)->resolveForProduct($product->id, 'paytabs', 'EGP', 'production')->id);
        $this->assertNotSame($second->id, $resolved->id);
    }

    public function test_diagnostics_are_safe_and_do_not_require_a_product_assignment(): void
    {
        $admin = $this->admin();
        $this->currency('EGP');
        $account = $this->account(null, 'sandbox', 'unassigned', 100, false);

        $response = $this->actingAs($admin)->post(route('admin.gateway-accounts.diagnose', $account));

        $response->assertRedirect()->assertSessionHas('gateway_diagnostics.status', 'partial');
        $this->assertDatabaseHas('audit_logs', ['action' => 'gateway.account.diagnostics_run', 'subject_id' => (string) $account->id]);
    }

    /** @return array<string, mixed> */
    private function paytabsPayload(Product $product, string $serverKey = 'server-key-test'): array
    {
        return [
            'gateway' => 'paytabs',
            'display_name' => 'Primary PayTabs',
            'provider_account_identifier' => 'paytabs-'.$product->code,
            'merchant_reference' => 'merchant-'.$product->code,
            'environment' => 'sandbox',
            'region' => 'EGY',
            'currencies' => ['EGP'],
            'product_ids' => [$product->id],
            'credentials' => ['server_key' => $serverKey],
            'configuration' => ['profile_id' => 123456, 'region' => 'EGY', 'payment_methods' => ['card']],
        ];
    }

    private function account(?Product $product, string $environment, string $suffix, int $priority, bool $assigned = true): PaymentGatewayAccountRecord
    {
        $gatewayId = DB::table('payment_gateways')->where('code', 'paytabs')->value('id');
        if ($gatewayId === null) {
            $gatewayId = DB::table('payment_gateways')->insertGetId(['public_id' => (string) Str::ulid(), 'code' => 'paytabs', 'name' => 'PayTabs', 'status' => 'active', 'capabilities' => json_encode(['hosted_checkout']), 'metadata' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]);
        }
        $account = PaymentGatewayAccountRecord::query()->create([
            'public_id' => (string) Str::ulid(),
            'payment_gateway_id' => $gatewayId,
            'display_name' => 'Account '.$suffix,
            'provider_account_identifier' => 'provider-'.$suffix,
            'merchant_reference' => 'merchant-'.$suffix,
            'environment' => $environment,
            'status' => 'active',
            'credentials_encrypted' => Crypt::encryptString(json_encode(['server_key' => $suffix.'-secret'], JSON_THROW_ON_ERROR)),
            'configuration_encrypted' => Crypt::encryptString(json_encode(['profile_id' => 123456, 'region' => 'EGY', 'payment_methods' => ['card']], JSON_THROW_ON_ERROR)),
        ]);
        DB::table('gateway_account_currencies')->insert(['payment_gateway_account_id' => $account->id, 'currency_code' => 'EGP', 'created_at' => now(), 'updated_at' => now()]);
        if ($assigned && $product !== null) {
            DB::table('product_payment_gateway_accounts')->insert(['product_id' => $product->id, 'payment_gateway_account_id' => $account->id, 'routing_priority' => $priority, 'is_default' => false, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }

        return $account;
    }

    private function admin(): User
    {
        return $this->user(['is_admin' => true]);
    }

    private function user(array $overrides = []): User
    {
        return User::query()->create(array_merge(['public_id' => (string) Str::ulid(), 'name' => 'Gateway User', 'email' => Str::uuid().'@example.test', 'password' => 'correct-password', 'is_active' => true, 'email_verified_at' => now()], $overrides));
    }

    private function product(string $suffix): Product
    {
        return Product::query()->create(['public_id' => (string) Str::ulid(), 'name' => 'Gateway Product '.$suffix, 'code' => 'gateway-'.$suffix.'-'.Str::lower(Str::random(4)), 'status' => 'active']);
    }

    private function currency(string $code): void
    {
        DB::table('currencies')->updateOrInsert(['code' => $code], ['name' => 'Egyptian Pound', 'symbol' => 'E£', 'minor_units' => 2, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
    }
}
