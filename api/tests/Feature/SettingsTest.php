<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Settings\Services\SettingsRegistry;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * The settings surface: grouped GET for the admin panel and a single PUT
 * that persists the whole flat, dotted-key payload the frontend sends.
 */
final class SettingsTest extends TestCase
{
    use RefreshDatabase;

    /** The full flat draft the settings form submits. */
    private function fullDraft(array $overrides = []): array
    {
        $draft = [];

        foreach (SettingsRegistry::definitions() as $key => $definition) {
            $draft[$key] = $definition['default'];
        }

        return array_merge($draft, $overrides);
    }

    #[Test]
    public function an_admin_can_read_the_grouped_settings(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/settings')
            ->assertOk()
            ->assertJsonPath('data.gym.0.key', 'gym.name')
            ->assertJsonPath('data.portal.0.key', 'portal.auth_methods')
            ->assertJsonPath('data.portal.0.value', 'both');
    }

    #[Test]
    public function an_admin_can_update_the_whole_settings_payload_with_dotted_keys(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson('/api/v1/settings', $this->fullDraft([
                'gym.name' => 'MELOS Iron Paradise',
                'portal.auth_methods' => 'phone',
            ]))
            ->assertOk()
            ->assertJsonPath('data.gym.0.value', 'MELOS Iron Paradise');

        $service = $this->app->make(SettingsService::class);

        $this->assertSame('MELOS Iron Paradise', $service->get('gym.name'));
        $this->assertSame('phone', $service->get('portal.auth_methods'));
    }

    #[Test]
    public function a_settings_change_updates_the_portal_sign_in_config(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson('/api/v1/settings', $this->fullDraft(['portal.auth_methods' => 'email']))
            ->assertOk();

        $this->getJson('/api/v1/portal/config')
            ->assertOk()
            ->assertJsonPath('data.auth_methods', ['email']);
    }

    #[Test]
    public function invalid_auth_methods_values_are_rejected(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson('/api/v1/settings', $this->fullDraft(['portal.auth_methods' => 'carrier-pigeon']))
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_error');
    }

    #[Test]
    public function staff_without_the_settings_permission_cannot_update(): void
    {
        $this->actingAs($this->userWithPermissions(['members.view']), 'sanctum')
            ->putJson('/api/v1/settings', $this->fullDraft())
            ->assertForbidden();
    }

    #[Test]
    public function a_manager_with_settings_manage_can_update_gym_details(): void
    {
        $this->actingAs($this->userWithPermissions(['settings.manage'], 'manager-settings@melos.local'), 'sanctum')
            ->putJson('/api/v1/settings', $this->fullDraft([
                'gym.name' => 'MELOS Kifisia',
                'gym.phone' => '2106536082',
                'memberships.expiring_soon_days' => 10,
            ]))
            ->assertOk()
            ->assertJsonPath('data.gym.0.value', 'MELOS Kifisia');

        $this->getJson('/api/v1/portal/config')
            ->assertOk()
            ->assertJsonPath('data.gym.name', 'MELOS Kifisia')
            ->assertJsonPath('data.gym.phone', '2106536082')
            ->assertJsonPath('data.expiring_soon_days', 10);
    }

    #[Test]
    public function a_manager_can_turn_portal_debts_on(): void
    {
        $this->actingAs($this->userWithPermissions(['settings.manage'], 'owner-settings@melos.local'), 'sanctum')
            ->putJson('/api/v1/settings', $this->fullDraft([
                'portal.show_debts' => true,
            ]))
            ->assertOk();

        $this->assertTrue(
            $this->app->make(SettingsService::class)->getBool('portal.show_debts'),
        );
    }

    #[Test]
    public function optional_rules_can_be_disabled(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson('/api/v1/settings', $this->fullDraft([
                'memberships.expiring_soon_enabled' => false,
                'attendance.grace_period_enabled' => false,
                'attendance.capacity_limit_enabled' => false,
                'classes.cancel_cutoff_enabled' => false,
            ]))
            ->assertOk();

        $service = $this->app->make(SettingsService::class);

        $this->assertFalse($service->getBool('memberships.expiring_soon_enabled'));
        $this->assertFalse($service->getBool('attendance.grace_period_enabled'));
        $this->assertFalse($service->getBool('attendance.capacity_limit_enabled'));
        $this->assertFalse($service->getBool('classes.cancel_cutoff_enabled'));
        $this->assertSame(0, \App\Modules\Memberships\Support\ExpiringSoon::days());
    }
}
