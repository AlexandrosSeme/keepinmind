<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Staff\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class UsersTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function creating_a_staff_user_stores_the_name_on_the_staff_profile(): void
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::TRAINER],
            ['name' => 'Trainer', 'label' => 'Trainer'],
        );

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/users', [
                'email' => 'trainer@example.com',
                'password' => 'password1',
                'role_id' => $role->id,
                'name' => 'Νίκος Προπονητής',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Νίκος Προπονητής');

        $user = User::query()->where('email', 'trainer@example.com')->firstOrFail();

        $this->assertDatabaseHas('staff_members', [
            'user_id' => $user->id,
            'first_name' => 'Νίκος',
            'last_name' => 'Προπονητής',
        ]);
    }

    #[Test]
    public function listing_staff_users_returns_the_staff_profile_name(): void
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::TRAINER],
            ['name' => 'Trainer', 'label' => 'Trainer'],
        );
        $user = User::query()->create([
            'email' => 'named-trainer@example.com',
            'password' => 'password1',
            'role_id' => $role->id,
        ]);
        StaffMember::query()->create([
            'user_id' => $user->id,
            'first_name' => 'Νίκος',
            'last_name' => 'Προπονητής',
            'position' => 'trainer',
            'email' => $user->email,
            'is_active' => true,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonFragment([
                'email' => 'named-trainer@example.com',
                'name' => 'Νίκος Προπονητής',
            ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson("/api/v1/users/{$user->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Νίκος Προπονητής');
    }

    #[Test]
    public function updating_a_staff_user_changes_the_name_and_optional_password(): void
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::TRAINER],
            ['name' => 'Trainer', 'label' => 'Trainer'],
        );

        $id = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/users', [
                'email' => 'edit-trainer@example.com',
                'password' => 'password1',
                'role_id' => $role->id,
                'name' => 'Παλιό Όνομα',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/v1/users/{$id}", [
                'email' => 'edit-trainer@example.com',
                'role_id' => $role->id,
                'name' => 'Νέο Όνομα',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Νέο Όνομα');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonFragment([
                'email' => 'edit-trainer@example.com',
                'name' => 'Νέο Όνομα',
            ]);

        $this->assertDatabaseHas('staff_members', [
            'user_id' => $id,
            'first_name' => 'Νέο',
            'last_name' => 'Όνομα',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'edit-trainer@example.com',
            'password' => 'password1',
            'device_name' => 'phpunit',
        ])->assertOk();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->putJson("/api/v1/users/{$id}", [
                'email' => 'edit-trainer@example.com',
                'role_id' => $role->id,
                'name' => 'Νέο Όνομα',
                'password' => 'password2',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Νέο Όνομα');

        $this->postJson('/api/v1/auth/login', [
            'email' => 'edit-trainer@example.com',
            'password' => 'password1',
            'device_name' => 'phpunit',
        ])->assertUnauthorized();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'edit-trainer@example.com',
            'password' => 'password2',
            'device_name' => 'phpunit',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.name', 'Νέο Όνομα');
    }

    #[Test]
    public function deleting_a_staff_user_frees_the_email_for_a_new_account(): void
    {
        $admin = $this->adminUser();
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::RECEPTIONIST],
            ['name' => 'Receptionist', 'label' => 'Reception'],
        );

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'email' => 'reception@example.com',
                'password' => 'password1',
                'role_id' => $role->id,
                'name' => 'Μαρία Υποδοχή',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/users/{$id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['email' => 'reception@example.com']);
        $this->assertSame(0, StaffMember::withTrashed()->where('user_id', $id)->count());

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'email' => 'reception@example.com',
                'password' => 'password1',
                'role_id' => $role->id,
                'name' => 'Μαρία Υποδοχή',
            ])
            ->assertCreated();
    }

    #[Test]
    public function a_leftover_soft_deleted_staff_login_can_be_created_again(): void
    {
        $admin = $this->adminUser();
        $role = Role::query()->firstOrCreate(
            ['slug' => Role::RECEPTIONIST],
            ['name' => 'Receptionist', 'label' => 'Reception'],
        );

        $user = User::query()->create([
            'email' => 'leftover@example.com',
            'password' => 'password1',
            'role_id' => $role->id,
        ]);
        $user->delete();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/users', [
                'email' => 'leftover@example.com',
                'password' => 'password1',
                'role_id' => $role->id,
                'name' => 'Νέα Υποδοχή',
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Νέα Υποδοχή');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseHas('users', ['email' => 'leftover@example.com', 'deleted_at' => null]);
    }
}
