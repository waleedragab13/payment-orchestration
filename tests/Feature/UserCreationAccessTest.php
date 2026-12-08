<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Application\DTOs\CreateUserData;
use App\Modules\Identity\Application\UseCases\CreateUser;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserCreationAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        parent::tearDown();
    }

    public function test_user_creation_assigns_product_admin_membership_role_and_permissions(): void
    {
        $actor = $this->user('actor');
        $product = $this->product();
        $permission = Permission::query()->create(['name' => 'users.view', 'guard_name' => 'web']);

        $user = app(CreateUser::class)->execute(new CreateUserData(
            name: 'Product Administrator',
            email: 'created-admin@example.test',
            password: 'correct-password',
            accessType: 'product_admin',
            productId: $product->id,
            roleId: null,
            permissionIds: [$permission->id],
            actorId: $actor->id,
        ));

        $this->assertFalse($user->is_super_admin);
        $this->assertDatabaseHas('user_product_access', ['user_id' => $user->id, 'product_id' => $product->id, 'status' => 'active']);
        $this->assertDatabaseHas('roles', ['product_id' => $product->id, 'name' => 'product-admin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('model_has_permissions', ['product_id' => $product->id, 'permission_id' => $permission->id, 'model_id' => $user->id, 'model_type' => User::class]);
    }

    public function test_user_creation_can_create_platform_super_admin(): void
    {
        $actor = $this->user('actor');
        $actor->forceFill(['is_super_admin' => true])->save();
        $product = $this->product();

        $user = app(CreateUser::class)->execute(new CreateUserData(
            name: 'Platform Administrator',
            email: 'created-super-admin@example.test',
            password: 'correct-password',
            accessType: 'super_admin',
            productId: null,
            roleId: null,
            permissionIds: [],
            actorId: $actor->id,
        ));

        $this->assertTrue($user->is_super_admin);
        $this->assertDatabaseHas('roles', ['product_id' => null, 'name' => 'super-admin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('model_has_roles', ['product_id' => $product->id, 'model_id' => $user->id, 'model_type' => User::class]);
        $this->assertDatabaseMissing('user_product_access', ['user_id' => $user->id]);
    }

    public function test_super_admin_can_create_global_admin(): void
    {
        $actor = $this->user('super-actor');
        $actor->forceFill(['is_super_admin' => true])->save();
        $product = $this->product();

        $user = app(CreateUser::class)->execute(new CreateUserData(
            name: 'Global Administrator',
            email: 'created-global-admin@example.test',
            password: 'correct-password',
            accessType: 'platform_admin',
            productId: null,
            roleId: null,
            permissionIds: [],
            actorId: $actor->id,
        ));

        $this->assertTrue($user->is_admin);
        $this->assertTrue($user->hasPlatformAdminAccess());
        $this->assertTrue($user->canAccessProduct($product->id));
        $this->assertTrue($user->canManageProduct($product->id));
        $this->actingAs($user)->get(route('admin.gateway-accounts.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.users.index'))->assertOk();
        $this->assertDatabaseHas('roles', ['product_id' => null, 'name' => 'platform-admin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('model_has_roles', ['product_id' => $product->id, 'model_id' => $user->id, 'model_type' => User::class]);
        $this->assertDatabaseMissing('user_product_access', ['user_id' => $user->id]);
    }

    public function test_super_admin_can_create_security_and_operations_admins(): void
    {
        $actor = $this->user('global-role-actor');
        $actor->forceFill(['is_super_admin' => true])->save();
        $product = $this->product();

        foreach (['security_admin' => 'security-admin', 'operations_admin' => 'operations-admin'] as $accessType => $roleName) {
            $user = app(CreateUser::class)->execute(new CreateUserData(
                name: ucfirst(str_replace('_', ' ', $accessType)),
                email: $accessType.'@example.test',
                password: 'correct-password',
                accessType: $accessType,
                productId: null,
                roleId: null,
                permissionIds: [],
                actorId: $actor->id,
            ));

            $this->assertTrue($user->hasGlobalRole($roleName));
            $this->assertTrue($user->canAccessProduct($product->id));
            $this->assertDatabaseHas('roles', ['product_id' => null, 'name' => $roleName, 'guard_name' => 'web']);
        }
    }

    private function user(string $suffix): User
    {
        return User::query()->create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Creation '.$suffix,
            'email' => Str::uuid().'@example.test',
            'password' => 'correct-password',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    private function product(): Product
    {
        return Product::query()->create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Creation Product',
            'code' => 'creation-'.Str::lower(Str::random(8)),
            'status' => 'active',
        ]);
    }
}
