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
}
