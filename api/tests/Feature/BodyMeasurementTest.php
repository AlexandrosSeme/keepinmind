<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\BodyMeasurement;
use App\Modules\Members\Models\Member;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Body measurements (progress tracking): staff record entries from the
 * dashboard, members self-log from the portal, both see the same trend.
 */
final class BodyMeasurementTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests cover measurement behaviour, not the sign-in flow. The
        // SMS-OTP login path has its own coverage in MemberPortalTest, so keep
        // the lightweight phone sign-in here.
        $this->app->make(SettingsService::class)->update(['portal.phone_otp' => false]);

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Μαρία',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'phone' => '6901234567',
            'joined_at' => today()->toDateString(),
        ]);

        $this->assignPortalPin($this->member);
    }

    #[Test]
    public function staff_can_record_a_measurement_for_a_member(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/v1/members/{$this->member->id}/measurements", [
                'measured_at' => today()->toDateString(),
                'weight_kg' => 78.5,
                'body_fat_pct' => 19.2,
                'muscle_mass_kg' => 34.1,
                'waist_cm' => 84.0,
                'notes' => 'Bioanalysis at reception',
            ])
            ->assertCreated()
            ->assertJsonPath('data.weight_kg', 78.5)
            ->assertJsonPath('data.body_fat_pct', 19.2)
            ->assertJsonPath('data.notes', 'Bioanalysis at reception');

        $this->assertDatabaseHas('body_measurements', [
            'member_id' => $this->member->id,
            'weight_kg' => 78.5,
        ]);
    }

    #[Test]
    public function a_measurement_needs_at_least_one_metric(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/v1/members/{$this->member->id}/measurements", [
                'measured_at' => today()->toDateString(),
                'notes' => 'Forgot the numbers',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');

        $this->assertDatabaseCount('body_measurements', 0);
    }

    #[Test]
    public function the_measurement_history_is_returned_oldest_first(): void
    {
        $admin = $this->adminUser();

        foreach ([12, 8, 4] as $daysAgo) {
            $this->actingAs($admin, 'sanctum')
                ->postJson("/api/v1/members/{$this->member->id}/measurements", [
                    'measured_at' => today()->subDays($daysAgo)->toDateString(),
                    'weight_kg' => 80 - $daysAgo,
                ])
                ->assertCreated();
        }

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/members/{$this->member->id}/measurements")
            ->assertOk()
            ->json('data');

        $this->assertCount(3, $response);
        $this->assertEquals(68.0, $response[0]['weight_kg']); // oldest first
        $this->assertEquals(76.0, $response[2]['weight_kg']);
    }

    #[Test]
    public function staff_can_delete_a_mistaken_entry(): void
    {
        $measurement = BodyMeasurement::query()->create([
            'member_id' => $this->member->id,
            'measured_at' => today()->toDateString(),
            'weight_kg' => 99.9,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/v1/measurements/{$measurement->id}")
            ->assertNoContent();

        $this->assertDatabaseCount('body_measurements', 0);
    }

    #[Test]
    public function validation_rejects_out_of_range_body_fat(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/v1/members/{$this->member->id}/measurements", [
                'body_fat_pct' => 95,
            ])
            ->assertStatus(422);
    }

    #[Test]
    public function a_member_can_log_their_own_measurement_from_the_portal(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)
            ->postJson('/api/v1/portal/measurements', [
                'weight_kg' => 62.3,
                'body_fat_pct' => 24.0,
            ])
            ->assertCreated()
            ->assertJsonPath('data.member_id', $this->member->id);

        $this->withToken($token)
            ->getJson('/api/v1/portal/measurements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.weight_kg', 62.3);
    }

    #[Test]
    public function portal_measurements_cannot_touch_other_members(): void
    {
        $other = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0002',
            'first_name' => 'Άλλος',
            'last_name' => 'Χρήστης',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        BodyMeasurement::query()->create([
            'member_id' => $other->id,
            'measured_at' => today()->toDateString(),
            'weight_kg' => 88.0,
        ]);

        // The portal surface only ever addresses the authenticated member.
        $this->withToken($this->portalToken())
            ->getJson('/api/v1/portal/measurements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function the_two_token_populations_stay_isolated_for_measurements(): void
    {
        // Member token on the staff surface.
        $this->withToken($this->portalToken())
            ->postJson("/api/v1/members/{$this->member->id}/measurements", ['weight_kg' => 70])
            ->assertStatus(403);

        // Staff token on the portal surface.
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/portal/measurements', ['weight_kg' => 70])
            ->assertStatus(403);
    }

    #[Test]
    public function recording_requires_the_members_update_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['members.view']), 'sanctum')
            ->postJson("/api/v1/members/{$this->member->id}/measurements", ['weight_kg' => 70])
            ->assertStatus(403);
    }

    private function portalToken(): string
    {
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6901234567']))
            ->assertOk()
            ->json('data.token');
        $this->approvePortalDevices();

        return $token;
    }
}
