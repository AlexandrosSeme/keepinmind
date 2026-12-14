<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_user_can_login_and_receive_a_bearer_token(): void
    {
        $user = User::query()->create([
            'email' => 'front@melos.local',
            'password' => Hash::make('password'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'front@melos.local',
            'password' => 'password',
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'front@melos.local')
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'user' => ['id', 'name', 'email', 'role', 'is_active']]]);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertNotNull($response->json('data.expires_at'));
    }

    #[Test]
    public function invalid_credentials_are_rejected_with_401(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'ghost@melos.local',
            'password' => 'wrong',
            'device_name' => 'phpunit',
        ])->assertUnauthorized()
            ->assertJsonPath('code', 'invalid_credentials');
    }

    #[Test]
    public function login_validates_its_payload(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password', 'device_name']);
    }

    #[Test]
    public function an_inactive_account_cannot_login(): void
    {
        User::query()->create([
            'email' => 'disabled@melos.local',
            'password' => 'password',
            'is_active' => false,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'disabled@melos.local',
            'password' => 'password',
            'device_name' => 'phpunit',
        ])->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function protected_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'unauthenticated');
    }

    #[Test]
    public function logout_revokes_the_current_token(): void
    {
        $user = $this->adminUser();

        $token = $user->createToken('phpunit')->plainTextToken;

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        // The token row is gone, so any new request cycle cannot use it.
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    #[Test]
    public function a_revoked_token_cannot_authenticate(): void
    {
        $user = $this->adminUser();

        $newAccessToken = $user->createToken('phpunit');
        $newAccessToken->accessToken->delete();

        $this->withToken($newAccessToken->plainTextToken)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    #[Test]
    public function the_password_can_be_changed_and_other_tokens_are_revoked(): void
    {
        $user = User::query()->create([
            'email' => 'changer@melos.local',
            'password' => Hash::make('old-password'),
        ]);

        $keptToken = $user->createToken('kept')->plainTextToken;
        $otherToken = $user->createToken('other')->plainTextToken;

        $this->withToken($keptToken)->putJson('/api/v1/auth/password', [
            'current_password' => 'old-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertOk();

        // Every token except the one performing the change was revoked.
        $this->assertDatabaseCount('personal_access_tokens', 1);
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'kept']);

        // The old password no longer works.
        $this->postJson('/api/v1/auth/login', [
            'email' => 'changer@melos.local',
            'password' => 'old-password',
            'device_name' => 'phpunit',
        ])->assertUnauthorized();
    }

    #[Test]
    public function forgot_password_does_not_reveal_registered_emails(): void
    {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'unknown@nowhere.test'])
            ->assertOk()
            ->assertJsonMissing(['exists']);
    }
}
