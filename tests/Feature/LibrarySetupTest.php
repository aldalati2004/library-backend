<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LibrarySetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_initializes_roles_and_preserves_custom_grants_on_repeat(): void
    {
        $key = config('app.key');
        $this->assertNotEmpty($key);
        $this->assertDatabaseCount('roles', 0);
        $this->artisan('library:initialize')->assertSuccessful();
        $this->assertEqualsCanonicalizing(['admin', 'librarian', 'member'], Role::pluck('name')->all());
        $this->postJson('/api/register', [
            'first_name' => 'سارة', 'last_name' => 'علي', 'phone' => '0912345678',
            'password' => 'Example123!', 'password_confirmation' => 'Example123!',
        ])->assertCreated()->assertJsonPath('user.full_name', 'سارة علي')
            ->assertJsonPath('user.role', 'member')->assertJsonMissingPath('user.password');

        $user = User::sole();
        $this->assertTrue($user->can('loans.create'));
        $this->assertTrue($user->can('books.view'));
        $this->assertFalse($user->can('books.create'));
        $role = Role::findByName('member', 'web');
        $role->givePermissionTo(Permission::create(['name' => 'custom.read', 'guard_name' => 'web']));
        $role->revokePermissionTo('reports.view-own');
        $count = Permission::count();

        $this->artisan('library:initialize')->assertSuccessful();
        $this->assertSame($key, config('app.key'));
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('permissions', $count);
        $this->assertTrue($user->refresh()->hasRole('member'));
        $this->assertTrue($user->can('custom.read'));
        $this->assertFalse($user->can('reports.view-own'));
    }
}
