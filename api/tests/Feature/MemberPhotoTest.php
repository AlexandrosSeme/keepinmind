<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Member;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Member photos: staff upload/stream/remove from the dashboard. Photos live
 * on the private disk and stream only through authenticated staff endpoints.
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
        $this->assertStringEndsWith('.jpg', $path);

        $bytes = Storage::disk('local')->get($path);
        $this->assertNotFalse($bytes);
        $size = getimagesizefromstring((string) $bytes);
        $this->assertIsArray($size);
        $this->assertLessThanOrEqual(480, max($size[0], $size[1]));
        $this->assertLessThan(150 * 1024, strlen((string) $bytes));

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
    public function a_large_photo_is_stored_as_a_small_jpeg(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('phone.jpg', 2400, 3200),
            ])
            ->assertOk();

        $path = $this->member->refresh()->photo_path;
        $bytes = Storage::disk('local')->get($path);
        $size = getimagesizefromstring((string) $bytes);

        $this->assertIsArray($size);
        $this->assertLessThanOrEqual(480, max($size[0], $size[1]));
        $this->assertLessThan(150 * 1024, strlen((string) $bytes));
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
    public function a_member_cannot_manage_photos_from_the_portal(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)
            ->post('/api/v1/portal/me/photo', [
                'photo' => UploadedFile::fake()->image('selfie.jpg', 320, 320),
            ])
            ->assertNotFound();

        $this->withToken($token)
            ->get('/api/v1/portal/me/photo')
            ->assertNotFound();

        $this->withToken($token)
            ->delete('/api/v1/portal/me/photo')
            ->assertNotFound();
    }

    #[Test]
    public function a_member_token_cannot_use_the_staff_photo_endpoints(): void
    {
        $portalToken = $this->portalToken();

        $this->withToken($portalToken)
            ->post("/api/v1/members/{$this->member->id}/photo", [
                'photo' => UploadedFile::fake()->image('x.jpg', 50, 50),
            ])
            ->assertStatus(403);

        $this->withToken($portalToken)
            ->get("/api/v1/members/{$this->member->id}/photo")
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
