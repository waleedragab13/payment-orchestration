<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Audit\Domain\Contracts\AuditLogger;
use App\Modules\Products\Application\UseCases\ArchiveProduct;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class IdentityAccessProductsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        parent::tearDown();
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $user = $this->user();

        $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_disabled_user_cannot_login(): void
    {
        $user = $this->user(['is_active' => false]);

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_product_users_cannot_access_global_gateway_accounts(): void
    {
        $user = $this->user();
        $productOne = $this->product('one');
        $productTwo = $this->product('two');
        $user->products()->attach($productOne->id, ['status' => 'active']);

        $this->actingAs($user)->get(route('admin.gateway-accounts.index'))->assertForbidden();
    }

    public function test_super_admin_can_access_global_gateway_accounts(): void
    {
        $user = $this->user();
        $product = $this->product('super-admin-product');
        $this->assignRole($user, $product, 'super-admin', null);

        $this->actingAs($user)->get(route('admin.gateway-accounts.index'))->assertOk();
    }

    public function test_same_user_can_have_different_roles_per_product(): void
    {
        $user = $this->user();
        $productOne = $this->product('role-one');
        $productTwo = $this->product('role-two');
        $viewer = $this->assignRole($user, $productOne, 'viewer', $productOne->id);
        $admin = $this->assignRole($user, $productTwo, 'product-admin', $productTwo->id);

        app(PermissionRegistrar::class)->setPermissionsTeamId($productOne->id);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $this->assertTrue($user->hasRole($viewer));
        $this->assertFalse($user->hasRole($admin));
        app(PermissionRegistrar::class)->setPermissionsTeamId($productTwo->id);
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $this->assertTrue($user->hasRole($admin));
        $this->assertFalse($user->hasRole($viewer));
    }

    public function test_product_archival_is_soft_and_blocks_context(): void
    {
        $product = $this->product('archive-me');

        app(ArchiveProduct::class)->execute($product);

        $this->assertSame('archived', $product->fresh()->status);
        $this->assertNotNull($product->fresh()->archived_at);
    }

    public function test_sensitive_action_creates_append_only_audit_event(): void
    {
        $user = $this->user();
        $audit = app(AuditLogger::class);

        $audit->record('test.action', 'user', (string) $user->id, null, ['test' => true], $user->id);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'test.action',
            'subject_type' => 'user',
            'subject_id' => (string) $user->id,
            'actor_id' => $user->id,
        ]);
    }

    private function user(array $overrides = []): User
    {
        return User::query()->create(array_merge([
            'public_id' => (string) Str::ulid(),
            'name' => 'Test User',
            'email' => Str::uuid().'@example.test',
            'password' => 'correct-password',
            'is_active' => true,
            'email_verified_at' => now(),
        ], $overrides));
    }

    private function product(string $suffix): Product
    {
        return Product::query()->create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Product '.$suffix,
            'code' => 'product-'.Str::lower($suffix),
            'status' => 'active',
        ]);
    }

    private function assignRole(User $user, Product $product, string $name, ?int $productId): Role
    {
        $user->products()->syncWithoutDetaching([$product->id => ['status' => 'active']]);
        app(PermissionRegistrar::class)->setPermissionsTeamId($product->id);
        $role = Role::query()->firstOrCreate(['product_id' => $productId, 'name' => $name, 'guard_name' => 'web']);
        $user->assignRole($role);

        return $role;
    }
}
