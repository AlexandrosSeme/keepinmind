<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Member;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Rotating entry QR tokens (portal only). A portal token is short-lived and
 * HMAC-signed, so a photo or screenshot of a member's QR screen stops working
 * within minutes. A door scan accepts only that token.
 */
final class QrTokenTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        // Rotating tokens are unrelated to the sign-in method; OTP login is
        // covered in MemberPortalTest.
        $this->app->make(SettingsService::class)->update(['portal.phone_otp' => false]);

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Ελένη',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'phone' => '6901234567',
            'joined_at' => today()->toDateString(),
        ]);

        $this->assignPortalPin($this->member);
    }

    #[Test]
    public function a_portal_member_receives_a_rotating_token(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)
            ->getJson('/api/v1/portal/qr-token')
            ->assertOk()
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'ttl_seconds']])
            ->assertJsonPath('data.ttl_seconds', (int) config('attendance.qr_token_ttl'))
            ->assertJson(fn ($json) => $json->where('data.token', fn (string $value) => str_starts_with($value, 'MEL1.'))
                ->etc());
    }

    #[Test]
    public function a_fresh_rotating_token_checks_in(): void
    {
        $this->grantActiveMembership();

        $qr = $this->withToken($this->portalToken())
            ->getJson('/api/v1/portal/qr-token')
            ->json('data.token');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $qr, 'method' => 'qr'])
            ->assertCreated()
            ->assertJsonPath('data.member.name', 'Ελένη Δοκιμή')
            ->assertJsonPath('data.method', 'qr');

        $this->assertDatabaseHas('visits', [
            'member_id' => $this->member->id,
            'method' => 'qr',
        ]);

        $this->assertDatabaseHas('entrance_logs', [
            'member_id' => $this->member->id,
            'member_name' => 'Ελένη Δοκιμή',
            'validation_status' => 'valid',
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/entrance-logs?from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.0.member_name', 'Ελένη Δοκιμή');
    }

    #[Test]
    public function an_expired_rotating_token_is_rejected(): void
    {
        $this->grantActiveMembership();

        $qr = $this->withToken($this->portalToken())
            ->getJson('/api/v1/portal/qr-token')
            ->json('data.token');

        // Outlive the token's TTL (default 120s).
        $this->travel((int) config('attendance.qr_token_ttl') + 1)->seconds();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $qr, 'method' => 'qr'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');

        $this->assertDatabaseHas('entrance_logs', [
            'member_id' => $this->member->id,
            'member_name' => 'Ελένη Δοκιμή',
            'validation_status' => 'invalid',
        ]);
    }

    #[Test]
    public function a_tampered_rotating_token_is_rejected(): void
    {
        $this->grantActiveMembership();

        $qr = $this->withToken($this->portalToken())
            ->getJson('/api/v1/portal/qr-token')
            ->json('data.token');

        // Flip the signature's last character.
        $tampered = substr($qr, 0, -1).(str_ends_with($qr, 'A') ? 'B' : 'A');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $tampered, 'method' => 'qr'])
            ->assertStatus(422);
    }

    #[Test]
    public function garbage_with_the_token_prefix_is_rejected(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'MEL1.not-a-real-token', 'method' => 'qr'])
            ->assertStatus(422);
    }

    #[Test]
    public function a_permanent_code_is_rejected_on_a_door_scan(): void
    {
        $this->grantActiveMembership();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'qr'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $this->member->uuid, 'method' => 'qr'])
            ->assertStatus(422);

        $this->assertDatabaseCount('visits', 0);
        $this->assertDatabaseHas('entrance_logs', [
            'validation_status' => 'invalid',
            'entrance_type' => 'qr_scan',
        ]);

        // Reception can still check the same member in by hand.
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated();
    }

    #[Test]
    public function staff_tokens_cannot_fetch_a_portal_qr_token(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/portal/qr-token')
            ->assertStatus(403);
    }

    #[Test]
    public function portal_tokens_cannot_check_members_in(): void
    {
        $this->grantActiveMembership();

        $this->withToken($this->portalToken())
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'qr'])
            ->assertStatus(403);
    }

    // --- Helpers -----------------------------------------------------------------

    private function portalToken(): string
    {
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6901234567']))
            ->assertOk()
            ->json('data.token');
        $this->approvePortalDevices();

        return $token;
    }

    private function grantActiveMembership(): void
    {
        $plan = \App\Modules\Memberships\Models\MembershipPlan::query()->create([
            'name' => 'Monthly', 'slug' => 'monthly', 'duration_days' => 30,
            'price_cents' => 4500, 'vat_rate' => 24.0, 'is_active' => true,
        ]);

        $this->member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(29)->toDateString(),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);
    }
}
