<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Role/permission boundaries across the whole API surface.
 */
final class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_receptionist_can_create_members_but_not_manage_users(): void
    {
        $receptionist = $this->userWithPermissions(['members.view', 'members.create']);

        $this->actingAs($receptionist, 'sanctum')
            ->postJson('/api/v1/members', [
                'first_name' => 'Νέο',
                'last_name' => 'Μέλος',
                'status' => 'active',
            ])
            ->assertCreated();

        $this->actingAs($receptionist, 'sanctum')
            ->postJson('/api/v1/users', [
                'email' => 'x@example.com',
                'password' => 'password',
                'role_id' => 1,
            ])
            ->assertForbidden();
    }

    #[Test]
    public function a_seeded_trainer_has_the_same_permissions_as_a_manager(): void
    {
        $this->seed(\Database\Seeders\PermissionSeeder::class);

        $trainerRole = \App\Modules\Identity\Models\Role::query()->where('slug', 'trainer')->firstOrFail();
        $managerRole = \App\Modules\Identity\Models\Role::query()->where('slug', 'manager')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            $managerRole->permissions()->pluck('slug')->all(),
            $trainerRole->permissions()->pluck('slug')->all(),
        );

        $trainer = User::query()->create([
            'email' => 'seeded-trainer@melos.local',
            'password' => 'password',
            'role_id' => $trainerRole->id,
        ]);

        $member = \App\Modules\Members\Models\Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0002',
            'first_name' => 'Target',
            'last_name' => 'Member',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        $this->actingAs($trainer, 'sanctum')
            ->putJson("/api/v1/members/{$member->id}", [
                'first_name' => 'Updated',
                'last_name' => 'Member',
            ])
            ->assertOk()
            ->assertJsonPath('data.first_name', 'Updated');
    }

    #[Test]
    public function a_trainer_cannot_record_payments_or_delete_members(): void
    {
        $trainer = $this->userWithPermissions(['members.view', 'classes.view']);

        $member = \App\Modules\Members\Models\Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Target',
            'last_name' => 'Member',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        $this->actingAs($trainer, 'sanctum')
            ->postJson('/api/v1/payments', [
                'member_id' => $member->id,
                'amount' => 10,
                'method' => 'cash',
            ])
            ->assertForbidden();

        $this->actingAs($trainer, 'sanctum')
            ->deleteJson("/api/v1/members/{$member->id}")
            ->assertForbidden();
    }

    #[Test]
    public function settings_and_reports_are_restricted(): void
    {
        $receptionist = $this->userWithPermissions(['dashboard.view']);

        $this->actingAs($receptionist, 'sanctum')
            ->getJson('/api/v1/settings')
            ->assertForbidden();

        $this->actingAs($receptionist, 'sanctum')
            ->getJson('/api/v1/reports/revenue')
            ->assertForbidden();

        $this->actingAs($receptionist, 'sanctum')
            ->getJson('/api/v1/dashboard')
            ->assertOk();
    }

    #[Test]
    public function unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/members')->assertUnauthorized();
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/settings')->assertUnauthorized();
    }

    #[Test]
    public function an_admin_can_manage_everything(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/dashboard')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/members')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/reports/revenue')->assertOk();
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/settings')->assertOk();
    }

    #[Test]
    public function notifications_are_private_to_their_owner(): void
    {
        $admin = $this->adminUser();

        $other = User::query()->create([
            'email' => 'other@melos.local',
            'password' => 'password',
        ]);

        $otherNotificationId = \App\Modules\Notifications\Models\InAppNotification::query()->create([
            'user_id' => $other->id,
            'type' => 'test',
            'title' => 'Private',
            'body' => 'Hello',
        ])->id;

        // Marking someone else's notification as read is rejected (404).
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/notifications/{$otherNotificationId}/read")
            ->assertStatus(404);
    }
}
