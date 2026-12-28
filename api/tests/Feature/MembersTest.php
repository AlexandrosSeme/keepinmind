<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MembersTest extends TestCase
{
    use RefreshDatabase;

    private array $payload = [
        'first_name' => 'Γιώργος',
        'last_name' => 'Δοκιμαστικός',
        'email' => 'member@example.com',
        'phone' => '+30 69 1234567',
        'gender' => 'male',
    ];

    #[Test]
    public function an_admin_can_create_a_member_with_generated_codes(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/members', $this->payload)
            ->assertCreated()
            ->assertJsonPath('data.first_name', 'Γιώργος')
            ->assertJsonPath('data.status', 'active');

        $member = Member::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^M-\d{4}$/', $member->code);
        $this->assertNotNull($member->uuid);
        $this->assertSame($this->payload['email'], $member->email);
    }

    #[Test]
    public function member_validation_requires_names_and_a_valid_email(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/members', ['first_name' => '', 'email' => 'not-an-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['first_name', 'last_name', 'email']);
    }

    #[Test]
    public function members_are_paginated_searchable_and_filterable(): void
    {
        $admin = $this->adminUser();

        foreach (['Κώστας', 'Μαρία', 'Νίκος'] as $i => $first) {
            Member::query()->create([
                'uuid' => fake()->uuid(),
                'code' => sprintf('M-%04d', $i + 1),
                'first_name' => $first,
                'last_name' => 'Δοκιμή',
                'status' => $i === 2 ? 'inactive' : 'active',
                'joined_at' => today()->toDateString(),
            ]);
        }

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/members?search=Κώστας&status=active&sort=first_name&direction=asc&per_page=10')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total', 'per_page']]);

        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame('Κώστας', $response->json('data.0.first_name'));
    }

    #[Test]
    public function a_member_can_be_updated_and_card_assignment_is_unique(): void
    {
        $admin = $this->adminUser();
        $member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Old',
            'last_name' => 'Name',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/members/{$member->id}", [
                ...$this->payload,
                'email' => null,
                'card_number' => 'CARD-001',
            ])
            ->assertOk()
            ->assertJsonPath('data.card_number', 'CARD-001');

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/members/{$member->id}", [
                ...$this->payload,
                'email' => null,
                'card_number' => 'CARD-001',
                'home_phone' => '+302101234567',
            ])
            ->assertOk()
            ->assertJsonPath('data.home_phone', '+302101234567');

        // The same card cannot be assigned twice.
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/members', [
                ...$this->payload,
                'email' => 'other@example.com',
                'card_number' => 'CARD-001',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_error')
            ->assertJsonValidationErrors(['card_number']);
    }

    #[Test]
    public function a_member_with_a_live_membership_can_be_deleted(): void
    {
        $admin = $this->adminUser();

        $plan = \App\Modules\Memberships\Models\MembershipPlan::query()->create([
            'name' => 'Monthly', 'slug' => 'monthly', 'duration_days' => 30,
            'price_cents' => 4500, 'vat_rate' => 24.0, 'is_active' => true,
        ]);

        $member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Protected',
            'last_name' => 'Member',
            'email' => 'live-member@example.com',
            'phone' => '+30 69 7654321',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        $userId = $member->user_id;

        $membership = $member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(30)->toDateString(),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/members/{$member->id}")
            ->assertNoContent();

        $this->assertSoftDeleted('members', ['id' => $member->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseHas('memberships', [
            'id' => $membership->id,
            'status' => 'cancelled',
        ]);
    }

    #[Test]
    public function deleting_a_member_removes_the_login_so_the_email_can_be_used_again(): void
    {
        $admin = $this->adminUser();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/members', $this->payload)
            ->assertCreated()
            ->json('data.id');

        $userId = Member::query()->findOrFail($created)->user_id;

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/members/{$created}")
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $userId]);
        $this->assertDatabaseMissing('users', ['email' => $this->payload['email']]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/members', $this->payload)
            ->assertCreated()
            ->assertJsonPath('data.email', $this->payload['email']);
    }

    #[Test]
    public function a_leftover_soft_deleted_login_does_not_block_the_same_email(): void
    {
        $admin = $this->adminUser();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/members', $this->payload)
            ->assertCreated()
            ->json('data.id');

        $member = Member::query()->findOrFail($created);
        $userId = $member->user_id;
        $member->delete();
        $member->user()->withTrashed()->first()?->delete();

        $this->assertSoftDeleted('users', ['id' => $userId]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/members', $this->payload)
            ->assertCreated()
            ->assertJsonPath('data.email', $this->payload['email']);

        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    #[Test]
    public function a_user_without_permission_cannot_create_members(): void
    {
        $this->actingAs($this->userWithPermissions(['members.view']), 'sanctum')
            ->postJson('/api/v1/members', $this->payload)
            ->assertForbidden();
    }
}
