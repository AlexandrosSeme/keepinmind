<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Portal sign-in methods (admin-configurable) and device tracking: the
 * customer portal registers every device that signs in, so one membership
 * used from a shared phone — or one phone used with two memberships — is
 * visible both to the member and to the staff member detail.
 */
final class PortalAuthDeviceTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private Member $other;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests exercise sign-in methods and device tracking. They sign
        // in repeatedly within one test, which the SMS resend cooldown is
        // designed to prevent; the OTP path itself is covered in
        // MemberPortalTest.
        $this->app->make(SettingsService::class)->update(['portal.phone_otp' => false]);

        $this->member = Member::query()->create([
            'code' => 'M-1001',
            'uuid' => 'device-test-member',
            'first_name' => 'Νίκος',
            'last_name' => 'Παπαδόπουλος',
            'email' => 'nikos@portal.test',
            'password' => 'secret-pass',
            'phone' => '+30 697 123 4567',
            'status' => MemberStatus::Active,
            'joined_at' => today()->subMonth(),
        ]);

        $this->other = Member::query()->create([
            'code' => 'M-1002',
            'uuid' => 'device-test-other',
            'first_name' => 'Ελένη',
            'last_name' => 'Αντωνίου',
            'email' => 'eleni@portal.test',
            'password' => 'secret-pass',
            'phone' => '+30 694 555 8800',
            'status' => MemberStatus::Active,
            'joined_at' => today(),
        ]);

        $this->assignPortalPin($this->member);
        $this->assignPortalPin($this->other);
    }

    // --- Public config --------------------------------------------------------

    #[Test]
    public function the_portal_config_lists_enabled_sign_in_methods(): void
    {
        $this->getJson('/api/v1/portal/config')
            ->assertOk()
            ->assertJsonPath('data.auth_methods.0', 'phone')
            ->assertJsonPath('data.auth_methods.1', 'email');
    }

    #[Test]
    public function the_config_reflects_admin_restrictions(): void
    {
        $this->app->make(SettingsService::class)->update(['portal.auth_methods' => 'email']);

        $this->getJson('/api/v1/portal/config')
            ->assertOk()
            ->assertJsonPath('data.auth_methods', ['email']);
    }

    // --- Email + password login ----------------------------------------------

    #[Test]
    public function a_member_logs_in_with_email_and_password(): void
    {
        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'nikos@portal.test',
            'password' => 'secret-pass',
        ])
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at', 'member' => ['id', 'name', 'email'], 'summary' => ['debt_cents']]])
            ->assertJsonPath('data.member.email', 'nikos@portal.test');
    }

    #[Test]
    public function email_login_is_case_insensitive(): void
    {
        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'NiKoS@PORTAL.test',
            'password' => 'secret-pass',
        ])->assertOk();
    }

    #[Test]
    public function email_login_rejects_a_wrong_password(): void
    {
        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'nikos@portal.test',
            'password' => 'wrong',
        ])
            ->assertStatus(401)
            ->assertJsonPath('code', 'portal_login_failed');
    }

    #[Test]
    public function email_login_rejects_members_without_a_password(): void
    {
        $this->other->user->update(['password' => null]);

        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'eleni@portal.test',
            'password' => 'secret-pass',
        ])
            ->assertStatus(401)
            ->assertJsonPath('code', 'portal_login_failed');
    }

    #[Test]
    public function a_corrupted_password_hash_is_invalid_credentials_not_a_500(): void
    {
        // Simulate a legacy/corrupted value written outside the hashed cast
        // (a raw query update bypasses Eloquent casts).
        \DB::table('users')->where('id', $this->member->user_id)->update(['password' => 'not-a-real-hash']);

        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'nikos@portal.test',
            'password' => 'secret-pass',
        ])
            ->assertStatus(401)
            ->assertJsonPath('code', 'portal_login_failed');
    }

    #[Test]
    public function blacklisted_members_cannot_use_email_login(): void
    {
        $this->member->update(['status' => MemberStatus::Blacklisted]);

        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'nikos@portal.test',
            'password' => 'secret-pass',
        ])->assertStatus(401);
    }

    #[Test]
    public function email_login_is_rejected_when_the_admin_disables_it(): void
    {
        $this->app->make(SettingsService::class)->update(['portal.auth_methods' => 'phone']);

        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'nikos@portal.test',
            'password' => 'secret-pass',
        ])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Sign-in with email is currently disabled. Use your phone number.');
    }

    #[Test]
    public function phone_login_is_rejected_when_the_admin_disables_it(): void
    {
        $this->app->make(SettingsService::class)->update(['portal.auth_methods' => 'email']);

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertStatus(401)
            ->assertJsonPath('message', 'Sign-in with phone number is currently disabled. Use your email and password.');
    }

    // --- Device tracking ------------------------------------------------------

    #[Test]
    public function phone_login_registers_the_sign_in_device(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1')
            ->postJson('/api/v1/portal/login', $this->portalPhoneLogin([
                'device_id' => 'device-uuid-alpha',
            ]))
            ->assertOk();

        $device = PortalDevice::query()->sole();

        $this->assertSame('device-uuid-alpha', $device->device_uuid);
        $this->assertSame('iOS', $device->platform);
        $this->assertSame('Safari', $device->browser);
        $this->assertSame('iPhone', $device->model);
        $this->assertSame('approved', $device->status);
        $this->assertNotNull($device->last_used_at);
    }

    #[Test]
    public function email_login_registers_the_sign_in_device(): void
    {
        $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0 Mobile Safari/537.36')
            ->postJson('/api/v1/portal/login/email', [
                'email' => 'nikos@portal.test',
                'password' => 'secret-pass',
                'device_id' => 'device-uuid-beta',
            ])
            ->assertOk();

        $device = PortalDevice::query()->sole();

        $this->assertSame('device-uuid-beta', $device->device_uuid);
        $this->assertSame('Android', $device->platform);
        $this->assertSame('Chrome', $device->browser);
        $this->assertSame('Google Pixel 8', $device->model);
    }

    #[Test]
    public function repeated_logins_update_the_same_device_instead_of_duplicating(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-uuid-alpha']))->assertOk();
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-uuid-alpha']))->assertOk();

        $this->assertSame(1, PortalDevice::query()->count());
    }

    #[Test]
    public function a_member_sees_their_devices_with_the_current_one_flagged(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-uuid-alpha']))->assertOk();
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-uuid-beta']))->assertOk();
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-uuid-gamma']))
            ->json('data.token');

        $response = $this->withToken($token)
            ->getJson('/api/v1/portal/devices?device_id=device-uuid-gamma')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        // Find entries by device_uuid — "last used" timestamps may share
        // the same second, so ordering cannot be asserted reliably.
        $byUuid = collect($response->json('data'))->keyBy('device_uuid');

        $this->assertTrue($byUuid['device-uuid-gamma']['is_current']);
        $this->assertFalse($byUuid['device-uuid-alpha']['is_current']);
        $this->assertFalse($byUuid['device-uuid-beta']['is_current']);
        $this->assertFalse($byUuid['device-uuid-gamma']['used_by_others']);
    }

    #[Test]
    public function one_device_used_by_two_memberships_is_flagged_for_both_sides(): void
    {
        // Two memberships sign in from the same device (shared phone at home).
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'shared-family-phone']))->assertOk();
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6945558800', 'device_id' => 'shared-family-phone']))->assertOk();

        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'shared-family-phone']))
            ->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/portal/devices?device_id=shared-family-phone')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.used_by_others', true);

        // Symmetric: the device row for the other membership also exists.
        $this->assertSame(2, PortalDevice::query()->where('device_uuid', 'shared-family-phone')->count());
    }

    #[Test]
    public function a_member_can_remove_another_device_which_revokes_its_token(): void
    {
        // Device A signs in, then device B (still signed in).
        $loginA = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-a']))->json('data.token');
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-b']))->assertOk();
        $tokenB = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'device-b']))->json('data.token');
        $this->approvePortalDevices($this->member);

        $deviceA = PortalDevice::query()->where('device_uuid', 'device-a')->sole();
        $tokenIdA = (int) explode('|', $loginA, 2)[0];

        $this->withToken($tokenB)
            ->deleteJson('/api/v1/portal/devices/'.$deviceA->id)
            ->assertOk();

        $this->assertDatabaseMissing('portal_devices', ['id' => $deviceA->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenIdA]);
    }

    #[Test]
    public function a_member_cannot_remove_another_members_device(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6945558800', 'device_id' => 'other-member-device']))->assertOk();
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'my-device']))
            ->json('data.token');
        $this->approvePortalDevices($this->member);

        $foreign = PortalDevice::query()->where('device_uuid', 'other-member-device')->sole();

        $this->withToken($token)
            ->deleteJson('/api/v1/portal/devices/'.$foreign->id)
            ->assertForbidden();

        $this->assertDatabaseHas('portal_devices', ['id' => $foreign->id]);
    }

    #[Test]
    public function device_ids_longer_than_64_chars_are_rejected(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin([
            'device_id' => str_repeat('x', 65),
        ]))->assertStatus(422);
    }

    // --- Staff visibility ------------------------------------------------------

    #[Test]
    public function staff_sees_portal_devices_on_the_member_detail(): void
    {
        // The member signs in from a phone shared with another membership.
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'shared-family-phone']))->assertOk();
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6945558800', 'device_id' => 'shared-family-phone']))->assertOk();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/members/'.$this->member->id)
            ->assertOk()
            ->assertJsonCount(1, 'data.portal_devices')
            ->assertJsonPath('data.portal_devices.0.used_by_others', true)
            ->assertJsonPath('data.portal_devices.0.other_members.0', 'Ελένη Αντωνίου');
    }

    #[Test]
    public function the_member_index_includes_portal_devices_for_staff_alerts(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'my-device']))->assertOk();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/members')
            ->assertOk();

        $row = collect($response->json('data'))->firstWhere('id', $this->member->id);
        $this->assertSame('approved', $row['portal_devices'][0]['status'] ?? null);
        $this->assertSame('first', $row['portal_devices'][0]['kind'] ?? null);
    }

    #[Test]
    public function the_member_index_still_loads_when_a_shared_device_belongs_to_a_deleted_member(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'shared-family-phone']))->assertOk();
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6945558800', 'device_id' => 'shared-family-phone']))->assertOk();

        $this->other->delete();

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/members')
            ->assertOk();

        $row = collect($response->json('data'))->firstWhere('id', $this->member->id);
        $this->assertTrue($row['portal_devices'][0]['used_by_others'] ?? false);
        $this->assertSame('Ελένη Αντωνίου', $row['portal_devices'][0]['other_members'][0] ?? null);
    }
}
