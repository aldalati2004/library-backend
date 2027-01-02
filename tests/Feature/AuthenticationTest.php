<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_users_can_login_and_old_tokens_stay_revoked(): void
    {
        $user = $this->libraryUser();
        $credentials = ['phone' => $user->phone, 'password' => 'Example123!'];
        $token = $this->postJson('/api/login', $credentials)->assertOk()
            ->assertJsonPath('user.full_name', 'Sam Reader')->assertJsonPath('token_type', 'Bearer')
            ->assertJsonMissingPath('user.password')->assertJsonMissingPath('user.remember_token')
            ->json('access_token');
        $this->asToken($token)->getJson('/api/user')->assertOk();

        $user->status = 'disabled';
        $user->save();
        $this->assertSame(0, $user->tokens()->count());
        $this->postJson('/api/login', $credentials)->assertUnauthorized()
            ->assertExactJson(['message' => 'Invalid credentials']);
        $this->asToken($token)->getJson('/api/user')->assertUnauthorized();

        $legacy = $user->createToken('legacy')->plainTextToken;
        $this->asToken($legacy)->getJson('/api/user')->assertUnauthorized();
        $user->status = 'active';
        $user->save();
        $this->asToken($token)->getJson('/api/user')->assertUnauthorized();
        $this->asToken($legacy)->getJson('/api/user')->assertUnauthorized();
        $fresh = $this->postJson('/api/login', $credentials)->assertOk()->json('access_token');
        $this->asToken($fresh)->postJson('/api/logout')->assertOk();
        $this->asToken($fresh)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_failed_attempts_follow_phone_across_ips_and_expire(): void
    {
        $user = $this->libraryUser();
        $data = ['phone' => $user->phone, 'password' => 'wrong'];
        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "192.0.2.$i"])
                ->postJson('/api/login', $data)->assertUnauthorized();
        }
        $data['password'] = 'Example123!';
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->postJson('/api/login', $data)->assertTooManyRequests()->assertHeader('Retry-After');
        $this->travel(61)->seconds();
        $this->postJson('/api/login', $data)->assertOk();
    }

    public function test_ip_limit_covers_unique_phones_and_invalid_requests(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/api/login', ['phone' => sprintf('09%08d', $i), 'password' => 'wrong'])
                ->assertUnauthorized();
        }
        $this->postJson('/api/login')->assertTooManyRequests()->assertHeader('Retry-After');
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.2'])
            ->postJson('/api/login')->assertUnprocessable();
    }
}
