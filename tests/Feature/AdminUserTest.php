<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_revokes_only_the_target_users_tokens_and_changes_password(): void
    {
        $admin = $this->libraryUser('admin');
        $user = $this->libraryUser();
        $token = $user->createToken('device')->plainTextToken;
        $user->createToken('other-device');
        $user->remember_token = 'remember';
        $user->save();

        $this->asUser($admin)->postJson("/api/admin/users/{$user->id}/reset-password", [
            'password' => 'Replaced123!', 'password_confirmation' => 'Replaced123!',
        ])->assertOk();
        $this->assertNull($user->refresh()->remember_token);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(1, $admin->tokens()->count());
        $this->asToken($token)->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/login', ['phone' => $user->phone, 'password' => 'Example123!'])->assertUnauthorized();
        $this->postJson('/api/login', ['phone' => $user->phone, 'password' => 'Replaced123!'])->assertOk();
    }

    public function test_user_validation_matches_schema_and_unique_rules_ignore_only_current_user(): void
    {
        $admin = $this->libraryUser('admin');
        $this->asUser($admin);
        $url = '/api/admin/users';
        $create = [
            'first_name' => str_repeat('a', 100), 'last_name' => 'Reader', 'phone' => '0912345678',
            'email' => 'new@example.org', 'password' => 'Example123!', 'password_confirmation' => 'Example123!',
        ];
        $bad = ['first_name' => str_repeat('b', 101), 'last_name' => str_repeat('c', 101), 'preferred_language' => null];
        $this->postJson($url, $bad + $create)->assertUnprocessable()->assertJsonValidationErrors(array_keys($bad));
        $id = $this->postJson($url, $create)->assertCreated()->assertJsonPath('user.preferred_language', 'ar')->json('user.id');
        $this->putJson("$url/$id", $bad)->assertUnprocessable()->assertJsonValidationErrors(array_keys($bad));
        $this->putJson("$url/$id", ['phone' => $create['phone'], 'email' => $create['email']])->assertOk();
        $this->putJson("$url/$id", ['phone' => $admin->phone, 'email' => $admin->email])
            ->assertUnprocessable()->assertJsonValidationErrors(['phone', 'email']);
        $this->putJson("$url/invalid", ['phone' => $create['phone']])->assertNotFound();
        $this->assertSame($create['phone'], User::findOrFail($id)->phone);
    }
}
