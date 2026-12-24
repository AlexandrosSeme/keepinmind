<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PortalPinAuthTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(SettingsService::class)->update(['portal.phone_otp' => false]);

        $this->member = Member::query()->create([
            'code' => 'M-2001',
            'uuid' => 'pin-test-member',
            'first_name' => 'Νίκος',
            'last_name' => 'Παπαδόπουλος',
            'phone' => '+30 697 123 4567',
            'status' => MemberStatus::Active,
            'joined_at' => today()->subMonth(),
        ]);
    }

    #[Test]
    public function phone_check_reports_whether_a_pin_is_set(): void
    {
        $this->postJson('/api/v1/portal/phone-check', ['phone' => '6971234567'])
            ->assertOk()
            ->assertJsonPath('data.registered', true)
            ->assertJsonPath('data.has_pin', false);

        $this->assignPortalPin($this->member);

        $this->postJson('/api/v1/portal/phone-check', ['phone' => '6971234567'])
            ->assertOk()
            ->assertJsonPath('data.has_pin', true);
    }

    #[Test]
    public function login_without_a_pin_asks_the_member_to_set_one(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertStatus(409)
            ->assertJsonPath('code', 'pin_setup_required');
    }

    #[Test]
    public function a_member_sets_a_pin_and_then_signs_in_with_it(): void
    {
        $this->postJson('/api/v1/portal/pin', [
            'phone' => '6971234567',
            'pin' => '2580',
            'pin_confirmation' => '2580',
            'device_id' => 'first-phone',
        ])->assertOk()->assertJsonPath('data.member.account.has_pin', true);

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertOk()
            ->assertJsonStructure(['data' => ['token']]);
    }

    #[Test]
    public function a_wrong_pin_is_rejected(): void
    {
        $this->assignPortalPin($this->member);

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['pin' => '0000']))
            ->assertStatus(401)
            ->assertJsonPath('code', 'portal_pin_invalid');
    }

    #[Test]
    public function five_wrong_pins_lock_the_membership(): void
    {
        $this->assignPortalPin($this->member);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['pin' => '0000']))
                ->assertStatus(401);
        }

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['pin' => '0000']))
            ->assertStatus(429)
            ->assertJsonPath('code', 'portal_pin_locked');

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertStatus(429);
    }

    #[Test]
    public function reception_can_reset_the_pin_and_the_member_sets_a_new_one(): void
    {
        $this->assignPortalPin($this->member);
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertOk()
            ->json('data.token');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/members/'.$this->member->id.'/portal-pin/reset')
            ->assertOk()
            ->assertJsonPath('data.has_portal_pin', false);

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/portal/me')->assertUnauthorized();

        $this->postJson('/api/v1/portal/pin', [
            'phone' => '6971234567',
            'pin' => '3690',
            'pin_confirmation' => '3690',
            'device_id' => 'first-phone',
        ])->assertOk();
    }

    #[Test]
    public function a_signed_in_member_can_change_the_pin(): void
    {
        $this->assignPortalPin($this->member);
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertOk()
            ->json('data.token');

        $this->withToken($token)->putJson('/api/v1/portal/me/pin', [
            'current_pin' => '2580',
            'pin' => '1470',
            'pin_confirmation' => '1470',
        ])->assertOk()->assertJsonPath('data.account.has_pin', true);

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['pin' => '1470']))
            ->assertOk();
    }
}
