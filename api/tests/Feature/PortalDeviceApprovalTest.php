<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PortalDeviceApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::query()->create([
            'code' => 'M-2001',
            'uuid' => 'approval-member',
            'first_name' => 'Νίκος',
            'last_name' => 'Παπαδόπουλος',
            'phone' => '+30 697 123 4567',
            'status' => MemberStatus::Active,
            'joined_at' => today()->subMonth(),
        ]);

        $this->assignPortalPin($this->member);
    }

    #[Test]
    public function a_first_phone_opens_the_entry_qr_without_waiting_for_reception(): void
    {
        $login = $this->withHeader(
            'User-Agent',
            'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1',
        )->postJson('/api/v1/portal/login', $this->portalPhoneLogin([
            'device_id' => 'new-iphone',
            'device_model' => 'iPhone16,1',
        ]))->assertOk();

        $login->assertJsonPath('data.device.status', 'approved')
            ->assertJsonPath('data.device.kind', 'first')
            ->assertJsonPath('data.device.label', 'iPhone 15 Pro · Safari');

        $token = $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.device.status', 'approved');

        $this->withToken($token)
            ->getJson('/api/v1/portal/qr-token')
            ->assertOk();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/portal-devices/pending')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function a_first_phone_already_waiting_is_trusted_on_the_next_portal_load(): void
    {
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'waiting-phone']))
            ->assertOk()
            ->json('data.token');

        PortalDevice::query()->update([
            'status' => PortalDevice::STATUS_PENDING,
            'approved_at' => null,
            'approved_by' => null,
        ]);

        $this->withToken($token)
            ->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.device.status', 'approved')
            ->assertJsonPath('data.device.kind', 'first');

        $this->withToken($token)
            ->getJson('/api/v1/portal/qr-token')
            ->assertOk();
    }

    #[Test]
    public function a_second_phone_cannot_open_the_portal_until_it_is_approved(): void
    {
        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'first-phone']))
            ->assertOk()
            ->assertJsonPath('data.device.status', 'approved');

        $token = $this->withHeader(
            'User-Agent',
            'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/121.0 Mobile Safari/537.36',
        )->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'second-phone']))
            ->assertOk()
            ->assertJsonPath('data.device.status', 'pending')
            ->assertJsonPath('data.device.kind', 'extra')
            ->assertJsonPath('data.device.model', 'Google Pixel 8')
            ->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/portal/visits')
            ->assertForbidden()
            ->assertJsonPath('code', 'device_pending');
    }

    #[Test]
    public function reception_can_reject_a_phone_and_the_member_must_sign_in_again(): void
    {
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'rejected-phone']))
            ->assertOk()
            ->json('data.token');

        $device = PortalDevice::query()->sole();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/members/'.$this->member->id.'/portal-devices/'.$device->id.'/reject')
            ->assertOk()
            ->assertJsonPath('data.portal_devices.0.status', 'rejected');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/portal/me')->assertUnauthorized();

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['device_id' => 'rejected-phone']))
            ->assertOk()
            ->assertJsonPath('data.device.status', 'pending');
    }
}
