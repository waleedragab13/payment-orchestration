<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Application\UseCases\SetUserStatus;
use App\Modules\Products\Infrastructure\Persistence\Eloquent\Product;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserAccessManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        app(PermissionRegistrar::class)->setPermissionsTeamId(null);
        parent::tearDown();
    }

    public function test_product_admin_can_assign_and_revoke_user_role_and_permission(): void
    {
        // The existing feature-test bootstrap has a known CSRF 419 baseline issue.
        // This test targets controller/use-case authorization and pivot persistence.
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $actor = $this->user('admin');
        $target = $this->user('target');
        $product = $this->product();
        $actor->products()->attach($product->id, ['status' => 'active']);
        $target->products()->attach($product->id, ['status' => 'active']);

        app(PermissionRegistrar::class)->setPermissionsTeamId($product->id);
        $adminRole = Role::query()->create(['product_id' => $product->id, 'name' => 'product-admin', 'guard_name' => 'web']);
        $targetRole = Role::query()->create(['product_id' => $product->id, 'name' => 'finance', 'guard_name' => 'web']);
        $permission = Permission::query()->create(['name' => 'users.view', 'guard_name' => 'web']);
        $actor->assignRole($adminRole);

        $this->assertDatabaseHas('user_product_access', ['user_id' => $target->id, 'product_id' => $product->id, 'status' => 'active']);
        $this->assertTrue($target->fresh()->canAccessProduct($product->id));

        $this->actingAs($actor)
            ->get(route('admin.users.access.index', ['user' => $target->id]))
            ->assertOk();

        $this->actingAs($actor)
            ->post(route('admin.users.access.roles.assign', ['user' => $target->id]), [
                'product_id' => $product->id,
                'role_id' => $targetRole->id,
            ])
            ->assertSessionHas('status', 'Role assigned to user.');

        $this->assertDatabaseHas('model_has_roles', [
            'product_id' => $product->id,
            'role_id' => $targetRole->id,
            'model_id' => $target->id,
            'model_type' => User::class,
        ]);

        $this->actingAs($actor)
            ->post(route('admin.users.access.permissions.assign', ['user' => $target->id]), [
                'product_id' => $product->id,
                'permission_id' => $permission->id,
            ])
            ->assertSessionHas('status', 'Permission assigned to user.');

        $this->assertDatabaseHas('model_has_permissions', [
            'product_id' => $product->id,
            'permission_id' => $permission->id,
            'model_id' => $target->id,
            'model_type' => User::class,
        ]);

        $this->actingAs($actor)
            ->delete(route('admin.users.access.roles.revoke', ['user' => $target->id, 'product' => $product->id, 'role' => $targetRole->id]))
            ->assertSessionHas('status', 'Role removed from user.');

        $this->actingAs($actor)
            ->delete(route('admin.users.access.permissions.revoke', ['user' => $target->id, 'product' => $product->id, 'permission' => $permission->id]))
            ->assertSessionHas('status', 'Permission removed from user.');

        $this->assertDatabaseMissing('model_has_roles', [
            'product_id' => $product->id,
            'role_id' => $targetRole->id,
            'model_id' => $target->id,
            'model_type' => User::class,
        ]);
        $this->assertDatabaseMissing('model_has_permissions', [
            'product_id' => $product->id,
            'permission_id' => $permission->id,
            'model_id' => $target->id,
            'model_type' => User::class,
        ]);
    }

    public function test_last_active_super_admin_cannot_be_disabled(): void
    {
        $user = $this->user('last-super-admin');
        $user->forceFill(['is_super_admin' => true])->save();

        $this->expectException(ValidationException::class);

        app(SetUserStatus::class)->execute($user, false, $user->id);
    }

    private function user(string $suffix): User
    {
        return User::query()->create([
            'public_id' => (string) Str::ulid(),
            'name' => 'Access '.$suffix,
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
            'name' => 'Access Product',
            'code' => 'access-'.Str::lower(Str::random(8)),
            'status' => 'active',
        ]);
    }
}
