<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Classes\Models\ClassBooking;
use App\Modules\Classes\Models\ClassSession;
use App\Modules\Classes\Models\ClassType;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Notifications\Channels\SmsSender;
use App\Modules\Notifications\Models\Announcement;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\RecordingSmsSender;
use Tests\TestCase;

final class MemberPortalTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private RecordingSmsSender $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = new RecordingSmsSender();
        $this->app->instance(SmsSender::class, $this->sms);

        $this->member = Member::query()->create([
            'code' => 'M-0001',
            'uuid' => 'portal-test-uuid',
            'first_name' => 'Νίκος',
            'last_name' => 'Παπαδόπουλος',
            'email' => 'nikos@portal.test',
            'phone' => '+30 697 123 4567',
            'status' => MemberStatus::Active,
            'joined_at' => today()->subMonths(2),
        ]);

        $plan = MembershipPlan::query()->create([
            'name' => 'Monthly Unlimited',
            'slug' => 'monthly-unlimited',
            'duration_days' => 30,
            'price_cents' => 4500,
            'is_active' => true,
        ]);

        Membership::query()->create([
            'member_id' => $this->member->id,
            'plan_id' => $plan->id,
            'status' => MembershipStatus::Active,
            'starts_at' => today()->subDays(5),
            'ends_at' => today()->addDays(25),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        ClassType::query()->create([
            'name' => 'Yoga',
            'slug' => 'yoga',
            'description' => 'Yoga flow',
            'color' => '#22c55e',
            'default_duration_minutes' => 60,
            'capacity' => 12,
            'is_active' => true,
        ]);

        ClassSession::query()->create([
            'class_type_id' => ClassType::query()->first()->id,
            'trainer_id' => null,
            'starts_at' => now()->addDays(2)->setTime(18, 0),
            'ends_at' => now()->addDays(2)->setTime(19, 0),
            'capacity' => 12,
            'status' => 'scheduled',
        ]);
    }

    #[Test]
    public function a_member_logs_in_with_a_phone_number_and_sms_code(): void
    {
        $this->postJson('/api/v1/portal/otp/request', ['phone' => '6971234567'])
            ->assertOk()
            ->assertJsonStructure(['data' => ['expires_in', 'resend_in', 'phone']]);

        $code = $this->sms->lastCode();
        $this->assertNotNull($code);

        $response = $this->postJson('/api/v1/portal/otp/verify', [
            'phone' => '6971234567',
            'code' => $code,
        ]);

        $response->assertOk()
            ->assertJsonStructure(['data' => ['token', 'token_type', 'expires_at', 'member' => ['id', 'name', 'phone', 'membership', 'account'], 'summary' => ['debt_cents']]]);

        $this->assertSame('Bearer', $response->json('data.token_type'));
        $this->assertSame('Monthly Unlimited', $response->json('data.member.membership.plan'));
        $this->assertTrue($response->json('data.member.account.phone_verified'));
        $this->assertNotEmpty($response->json('data.token'));
    }

    #[Test]
    public function a_bare_phone_login_is_rejected_when_sms_is_configured(): void
    {
        $this->app->make(\App\Modules\Settings\Services\SettingsService::class)->update(['portal.phone_otp' => true]);

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertStatus(401)
            ->assertJsonPath('code', 'portal_login_failed');
    }

    #[Test]
    public function production_keeps_pin_login_when_sms_otp_is_off(): void
    {
        $this->app['env'] = 'production';
        $this->assignPortalPin($this->member);

        $this->getJson('/api/v1/portal/config')
            ->assertOk()
            ->assertJsonPath('data.phone_otp', false);

        $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->assertOk()
            ->assertJsonStructure(['data' => ['token']]);
    }

    #[Test]
    public function otp_request_accepts_formatted_and_international_phone_variants(): void
    {
        foreach (['+30 697 123 4567', '697 123 4567', '306971234567'] as $variant) {
            $this->travel(61)->seconds();

            $this->postJson('/api/v1/portal/otp/request', ['phone' => $variant])->assertOk();
        }
    }

    #[Test]
    public function unknown_phone_numbers_are_rejected(): void
    {
        $this->postJson('/api/v1/portal/otp/request', ['phone' => '6900000000'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'portal_phone_unknown');
    }

    #[Test]
    public function blacklisted_members_cannot_use_the_portal(): void
    {
        $this->member->update(['status' => MemberStatus::Blacklisted]);

        $this->postJson('/api/v1/portal/otp/request', ['phone' => '6971234567'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'portal_member_blocked');
    }

    #[Test]
    public function an_incorrect_otp_is_rejected(): void
    {
        $this->postJson('/api/v1/portal/otp/request', ['phone' => '6971234567'])->assertOk();

        $this->postJson('/api/v1/portal/otp/verify', [
            'phone' => '6971234567',
            'code' => '000000',
        ])->assertStatus(422)->assertJsonPath('code', 'portal_otp_invalid');
    }

    #[Test]
    public function otp_requests_are_rate_limited(): void
    {
        $this->postJson('/api/v1/portal/otp/request', ['phone' => '6971234567'])->assertOk();

        $this->postJson('/api/v1/portal/otp/request', ['phone' => '6971234567'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'portal_otp_throttled');
    }

    #[Test]
    public function a_member_can_add_an_email_and_password_then_sign_in_with_email(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)->putJson('/api/v1/portal/me/credentials', [
            'email' => 'nikos@new.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
        ])
            ->assertOk()
            ->assertJsonPath('data.account.email', 'nikos@new.test')
            ->assertJsonPath('data.account.has_password', true);

        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'nikos@new.test',
            'password' => 'secret-password',
        ])->assertOk()->assertJsonPath('data.member.account.email', 'nikos@new.test');
    }

    #[Test]
    public function credentials_cannot_reuse_another_members_email(): void
    {
        Member::query()->create([
            'code' => 'M-0002',
            'uuid' => 'other-email-uuid',
            'first_name' => 'Ελένη',
            'last_name' => 'Αντωνίου',
            'email' => 'taken@portal.test',
            'phone' => '+30 694 567 8901',
            'status' => MemberStatus::Active,
            'joined_at' => today(),
        ]);

        $this->withToken($this->portalToken())
            ->putJson('/api/v1/portal/me/credentials', ['email' => 'taken@portal.test'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function a_member_can_reset_their_password_by_email(): void
    {
        Notification::fake();

        $token = $this->portalToken();
        $this->withToken($token)->putJson('/api/v1/portal/me/credentials', [
            'email' => 'nikos@portal.test',
            'password' => 'old-password',
            'password_confirmation' => 'old-password',
        ])->assertOk();

        $this->postJson('/api/v1/portal/password/forgot', ['email' => 'nikos@portal.test'])->assertOk();

        $resetToken = null;
        Notification::assertSentTo(
            $this->member->user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$resetToken): bool {
                $resetToken = $notification->token;

                return true;
            },
        );

        $this->assertNotNull($resetToken);

        $this->postJson('/api/v1/portal/password/reset', [
            'email' => 'nikos@portal.test',
            'token' => $resetToken,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->postJson('/api/v1/portal/login/email', [
            'email' => 'nikos@portal.test',
            'password' => 'new-password',
        ])->assertOk();
    }

    #[Test]
    public function a_member_can_view_their_profile_membership_and_debts(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.member.name', 'Νίκος Παπαδόπουλος')
            ->assertJsonPath('data.member.membership.plan', 'Monthly Unlimited')
            ->assertJsonPath('data.show_debts', false)
            ->assertJsonPath('data.debt_cents', 0);
    }

    #[Test]
    public function portal_debts_stay_hidden_until_the_owner_turns_them_on(): void
    {
        Invoice::query()->create([
            'number' => 'INV-PORTAL-0001',
            'member_id' => $this->member->id,
            'status' => 'issued',
            'issue_date' => today()->toDateString(),
            'due_date' => today()->addDays(7)->toDateString(),
            'subtotal_cents' => 16935,
            'vat_cents' => 4065,
            'total_cents' => 21000,
            'paid_cents' => 0,
        ]);

        $token = $this->portalToken();

        $this->withToken($token)->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.show_debts', false)
            ->assertJsonPath('data.debt_cents', 0)
            ->assertJsonPath('data.debt_overdue', false);

        $this->app->make(SettingsService::class)->update(['portal.show_debts' => true]);

        $this->withToken($token)->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.show_debts', true)
            ->assertJsonPath('data.debt_cents', 21000);
    }

    #[Test]
    public function a_member_can_browse_the_schedule_and_book_a_session(): void
    {
        $token = $this->portalToken();

        $schedule = $this->withToken($token)->getJson('/api/v1/portal/schedule');
        $schedule->assertOk();

        $sessionId = $schedule->json('data.0.id');
        $this->assertFalse($schedule->json('data.0.booked_by_me'));

        $this->withToken($token)->postJson('/api/v1/portal/bookings', ['session_id' => $sessionId])
            ->assertCreated()
            ->assertJsonPath('data.status', 'booked');

        // Re-fetch: the session is now flagged as booked by me.
        $this->withToken($token)->getJson('/api/v1/portal/schedule')
            ->assertOk()
            ->assertJsonPath('data.0.booked_by_me', true);

        // Duplicate booking is rejected (same rule as the staff app).
        $this->withToken($token)->postJson('/api/v1/portal/bookings', ['session_id' => $sessionId])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function a_member_can_cancel_their_own_booking(): void
    {
        $token = $this->portalToken();

        $sessionId = $this->withToken($token)->getJson('/api/v1/portal/schedule')->json('data.0.id');
        $bookingId = $this->withToken($token)->postJson('/api/v1/portal/bookings', ['session_id' => $sessionId])->json('data.id');

        $this->withToken($token)->deleteJson("/api/v1/portal/bookings/{$bookingId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    #[Test]
    public function a_member_cannot_cancel_someone_elses_booking(): void
    {
        $other = Member::query()->create([
            'code' => 'M-0002',
            'uuid' => 'other-uuid',
            'first_name' => 'Ελένη',
            'last_name' => 'Αντωνίου',
            'phone' => '+30 694 567 8901',
            'status' => MemberStatus::Active,
            'joined_at' => today(),
        ]);

        $sessionId = ClassSession::query()->first()->id;

        $booking = ClassBooking::query()->create([
            'class_session_id' => $sessionId,
            'member_id' => $other->id,
            'status' => 'booked',
            'booked_at' => now()->toDateTimeString(),
        ]);

        $this->withToken($this->portalToken())
            ->deleteJson('/api/v1/portal/bookings/'.$booking->id)
            ->assertForbidden();
    }

    #[Test]
    public function members_see_their_visit_history(): void
    {
        $this->member->visits()->create([
            'membership_id' => Membership::query()->first()->id,
            'method' => 'qr',
            'checked_in_at' => now()->subDay(),
        ]);

        $this->withToken($this->portalToken())->getJson('/api/v1/portal/visits')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.method', 'qr');
    }

    #[Test]
    public function members_see_only_the_ten_most_recent_visits(): void
    {
        $membershipId = Membership::query()->first()->id;

        for ($i = 0; $i < 12; $i++) {
            $this->member->visits()->create([
                'membership_id' => $membershipId,
                'method' => 'qr',
                'checked_in_at' => now()->subDays($i),
            ]);
        }

        $this->withToken($this->portalToken())->getJson('/api/v1/portal/visits')
            ->assertOk()
            ->assertJsonCount(10, 'data');
    }

    #[Test]
    public function members_see_their_monthly_visit_stats(): void
    {
        $membershipId = Membership::query()->first()->id;

        $this->member->visits()->create([
            'membership_id' => $membershipId,
            'method' => 'qr',
            'checked_in_at' => now()->startOfMonth()->addDay(),
        ]);
        $this->member->visits()->create([
            'membership_id' => $membershipId,
            'method' => 'manual',
            'checked_in_at' => now()->subMonth()->startOfMonth()->addDays(2),
        ]);

        $this->withToken($this->portalToken())->getJson('/api/v1/portal/visits/stats')
            ->assertOk()
            ->assertJsonCount(12, 'data.months')
            ->assertJsonPath('data.this_month', 1)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.months.11.count', 1)
            ->assertJsonPath('data.months.10.count', 1);
    }

    #[Test]
    public function members_see_only_member_audience_announcements(): void
    {
        Announcement::query()->create([
            'title' => 'Member news',
            'body' => 'Portal is live.',
            'audience' => 'members',
            'is_active' => true,
            'published_at' => now(),
        ]);
        Announcement::query()->create([
            'title' => 'Staff only',
            'body' => 'Internal.',
            'audience' => 'staff',
            'is_active' => true,
            'published_at' => now(),
        ]);

        $this->withToken($this->portalToken())->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Member news');
    }

    #[Test]
    public function staff_tokens_cannot_access_the_member_portal(): void
    {
        $user = User::query()->create([
            'email' => 'admin@portal.test',
            'password' => Hash::make('password'),
        ]);

        $staffToken = $user->createToken('staff', ['*'], now()->addDay())->plainTextToken;

        $this->withToken($staffToken)->getJson('/api/v1/portal/me')->assertForbidden();
    }

    #[Test]
    public function member_tokens_cannot_access_the_staff_api(): void
    {
        $token = $this->portalToken();

        // Unpermissioned staff endpoint...
        $this->withToken($token)->getJson('/api/v1/auth/me')->assertForbidden();

        // ...and a permissioned one.
        $this->withToken($token)->getJson('/api/v1/members')->assertForbidden();
    }

    #[Test]
    public function a_member_can_log_out_and_the_token_is_revoked(): void
    {
        $token = $this->portalToken();

        $this->withToken($token)->postJson('/api/v1/portal/logout')->assertOk();

        // The test RequestGuard caches the resolved user, so assert the
        // revoked token at the storage level (same pattern as the staff
        // logout test).
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $this->member->user_id,
        ]);
    }

    private function portalToken(): string
    {
        $this->postJson('/api/v1/portal/otp/request', ['phone' => '6971234567'])->assertOk();

        $code = $this->sms->lastCode();
        $this->assertNotNull($code);

        return $this->postJson('/api/v1/portal/otp/verify', [
            'phone' => '6971234567',
            'code' => $code,
        ])->assertOk()->json('data.token');
    }
}
