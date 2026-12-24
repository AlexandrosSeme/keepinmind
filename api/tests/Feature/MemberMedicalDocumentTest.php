<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MemberMedicalDocumentTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0091',
            'first_name' => 'Μαρίνα',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'phone' => '6901234591',
            'joined_at' => today()->toDateString(),
        ]);
    }

    #[Test]
    public function staff_can_store_a_compressed_doctor_note_and_stream_it(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/medical-document", [
                'pages' => [UploadedFile::fake()->image('certificate.png', 2400, 3200)],
            ])
            ->assertOk()
            ->assertJsonPath('data.medical_document_pages', 1);

        $paths = $this->member->refresh()->medical_document;
        $this->assertIsArray($paths);
        $this->assertCount(1, $paths);
        $this->assertStringStartsWith('member-notes/', $paths[0]);
        $this->assertStringEndsWith('.jpg', $paths[0]);
        $this->assertTrue(Storage::disk('local')->exists($paths[0]));

        $bytes = Storage::disk('local')->get($paths[0]);
        $this->assertNotFalse($bytes);
        $size = getimagesizefromstring((string) $bytes);
        $this->assertIsArray($size);
        $this->assertLessThanOrEqual(800, max($size[0], $size[1]));
        $this->assertLessThan(200 * 1024, strlen((string) $bytes));

        $this->actingAs($this->adminUser(), 'sanctum')
            ->get("/api/v1/members/{$this->member->id}/medical-document/1")
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');
    }

    protected function tearDown(): void
    {
        $paths = $this->member->refresh()->medical_document;
        if (is_array($paths)) {
            foreach ($paths as $path) {
                if (is_string($path)) {
                    Storage::disk('local')->delete($path);
                }
            }
        }

        parent::tearDown();
    }

    #[Test]
    public function a_pdf_upload_is_rejected_so_the_original_file_is_not_stored(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->post("/api/v1/members/{$this->member->id}/medical-document", [
                'pages' => [UploadedFile::fake()->create('certificate.pdf', 800, 'application/pdf')],
            ])
            ->assertStatus(422);

        $this->assertNull($this->member->refresh()->medical_document);
    }
}
