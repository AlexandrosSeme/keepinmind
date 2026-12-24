<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Member;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Member photos: staff upload/stream/remove from the dashboard, members
 * manage their own photo from the portal. Photos live on the private disk
 * and stream only through authenticated endpoints.
 */
final class MemberPhotoTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        // Photo management is unrelated to how a member signs in; the OTP
        // sign-in path is covered in MemberPortalTest.
        $this->app->make(SettingsService::class)->update(['portal.phone_otp' => false]);

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Γιώργος',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'phone' => '6901234567',
            'joined_at' => today()->toDateString(),
        ]);

        $this->assignPortalPin($this->member);
    }

    #[Test]
    public function staff_can_upload_and_stream_a_member_photo(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 480, 640),
            ])
            ->assertOk()
            ->assertJsonPath('data.has_photo', true);

        $path = $this->member->refresh()->photo_path;

        $this->assertNotNull($path);
        $this->assertStringStartsWith('member-photos/', $path);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->get("/api/v1/members/{$this->member->id}/photo")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    #[Test]
    public function uploading_a_new_photo_replaces_the_old_one(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('first.jpg', 100, 100),
            ])->assertOk();

        $firstPath = $this->member->refresh()->photo_path;

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('second.png', 100, 100),
            ])->assertOk();

        $secondPath = $this->member->refresh()->photo_path;

        $this->assertNotSame($firstPath, $secondPath);
        $this->assertFalse(\Illuminate\Support\Facades\Storage::disk('local')->exists($firstPath));
        $this->assertTrue(\Illuminate\Support\Facades\Storage::disk('local')->exists($secondPath));
    }

    #[Test]
    public function non_image_uploads_are_rejected(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->create('document.pdf', 64, 'application/pdf'),
            ])
            ->assertStatus(422);
    }

    #[Test]
    public function staff_can_remove_a_photo(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 100, 100),
            ])->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->delete("/api/v1/members/{$this->member->id}/photo")
            ->assertOk()
            ->assertJsonPath('data.has_photo', false);

        $this->assertDatabaseHas('members', ['id' => $this->member->id, 'photo_path' => null]);
    }

    #[Test]
    public function a_photo_request_for_a_member_without_one_returns_404(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->get("/api/v1/members/{$this->member->id}/photo")
            ->assertStatus(404);
    }

    #[Test]
    public function a_member_can_upload_their_own_photo_from_the_portal(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)
            ->post('/api/v1/portal/me/photo', [
                'photo' => UploadedFile::fake()->image('selfie.jpg', 320, 320),
            ])
            ->assertOk()
            ->assertJsonPath('data.has_photo', true);

        $this->withToken($token)
            ->get('/api/v1/portal/me/photo')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    #[Test]
    public function a_member_can_remove_their_own_photo_from_the_portal(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)
            ->post('/api/v1/portal/me/photo', [
                'photo' => UploadedFile::fake()->image('selfie.jpg', 320, 320),
            ])->assertOk();

        $this->withToken($token)
            ->delete('/api/v1/portal/me/photo')
            ->assertOk()
            ->assertJsonPath('data.has_photo', false);
    }

    #[Test]
    public function the_two_token_populations_stay_isolated_for_photos(): void
    {
        $portalToken = $this->portalToken();

        // Member token on the staff surface.
        $this->withToken($portalToken)
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('x.jpg', 50, 50),
            ])
            ->assertStatus(403);

        // Staff token on the portal surface.
        $this->actingAs($this->adminUser(), 'sanctum')
            ->get('/api/v1/portal/me/photo')
            ->assertStatus(403);
    }

    #[Test]
    public function photo_upload_requires_the_members_update_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['members.view']), 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 50, 50),
            ])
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
