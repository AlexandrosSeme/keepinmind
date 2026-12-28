<?php

declare(strict_types=1);

namespace App\Modules\Portal\Controllers;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Shared\Http\Controllers\Controller;
use App\Modules\Identity\Models\User;
use App\Modules\Members\Models\Member;
use App\Modules\Members\Services\MemberService;
use App\Modules\Portal\Requests\PortalCredentialsRequest;
use App\Modules\Portal\Requests\PortalEmailLoginRequest;
use App\Modules\Portal\Requests\PortalForgotPasswordRequest;
use App\Modules\Portal\Requests\PortalLoginRequest;
use App\Modules\Portal\Requests\PortalOtpRequestRequest;
use App\Modules\Portal\Requests\PortalOtpVerifyRequest;
use App\Modules\Portal\Requests\PortalPhoneCheckRequest;
use App\Modules\Portal\Requests\PortalPinChangeRequest;
use App\Modules\Portal\Requests\PortalPinSetupRequest;
use App\Modules\Portal\Requests\PortalRegisterRequest;
use App\Modules\Portal\Models\PortalDevice;
use App\Modules\Portal\Requests\PortalResetPasswordRequest;
use App\Modules\Portal\Resources\PortalMemberResource;
use App\Modules\Portal\Services\PortalAuthService;
use App\Modules\Portal\Services\PortalOtpService;
use App\Modules\Portal\Services\PortalService;
use App\Modules\Settings\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PortalAuthController extends Controller
{
    public function __construct(
        private readonly PortalAuthService $auth,
        private readonly PortalService $portal,
        private readonly PortalOtpService $otp,
        private readonly MemberService $members,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Phone-only member login. When SMS is configured this endpoint refuses
     * to issue a token: the member must use the OTP endpoints below.
     *
     * @throws \App\Modules\Portal\Exceptions\PortalLoginException
     */
    /**
     * Door signup for a person who is not on the imported list. No SMS and
     * no package: the portal opens, the scanner still refuses entry.
     */
    public function register(PortalRegisterRequest $request): JsonResponse
    {
        try {
            /** @var array<string, mixed> $health */
            $health = $request->validated('health');
            $chestNote = (bool) $health['chest'] ? trim((string) ($health['chest_note'] ?? '')) : '';
            $breathingNote = (bool) $health['breathing'] ? trim((string) ($health['breathing_note'] ?? '')) : '';
            $dizzyNote = (bool) $health['dizzy'] ? trim((string) ($health['dizzy_note'] ?? '')) : '';
            $cause = trim((string) ($health['cause'] ?? ''));
            if ($cause === '') {
                $cause = implode(' · ', array_values(array_filter([$chestNote, $breathingNote, $dizzyNote])));
            }
            $address = trim(implode(', ', array_filter([
                $request->filled('address') ? $request->string('address')->toString() : null,
                $request->filled('area') ? $request->string('area')->toString() : null,
            ])));
            $member = $this->members->registerWalkIn(
                $request->string('first_name')->toString(),
                $request->string('last_name')->toString(),
                $request->string('phone')->toString(),
                CarbonImmutable::parse($request->string('birth_date')->toString()),
                $request->filled('email') ? $request->string('email')->toString() : null,
                [
                    'profile' => [
                        'profession' => $request->filled('profession')
                            ? trim($request->string('profession')->toString())
                            : '',
                    ],
                    'health' => [
                        'conditions' => trim((string) ($health['conditions'] ?? '')),
                        'chest' => (bool) $health['chest'],
                        'breathing' => (bool) $health['breathing'],
                        'dizzy' => (bool) $health['dizzy'],
                        'chest_note' => $chestNote,
                        'breathing_note' => $breathingNote,
                        'dizzy_note' => $dizzyNote,
                        'cause' => $cause,
                        'musculoskeletal' => (bool) $health['musculoskeletal'],
                        'musculoskeletal_note' => (bool) $health['musculoskeletal']
                            ? trim((string) ($health['musculoskeletal_note'] ?? ''))
                            : '',
                        'medication' => (bool) $health['medication'],
                        'medication_note' => (bool) $health['medication']
                            ? trim((string) ($health['medication_note'] ?? ''))
                            : '',
                        'hospital' => trim((string) ($health['hospital'] ?? '')),
                        'exercise_allowed' => (bool) $health['exercise_allowed'],
                        'exercise_note' => (bool) $health['exercise_allowed']
                            ? ''
                            : trim((string) ($health['exercise_note'] ?? '')),
                        'other_note' => trim((string) ($health['other_note'] ?? '')),
                        'answered_at' => now()->toIso8601String(),
                    ],
                    'consents' => [
                        'rules' => true,
                        'declaration' => true,
                        'contact' => true,
                        'accepted_at' => now()->toIso8601String(),
                        'version' => 'colosseum-2026-12-24',
                    ],
                ],
                $address !== '' ? $address : null,
                $request->filled('home_phone') ? $request->string('home_phone')->toString() : null,
            );
        } catch (DomainRuleViolationException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'code' => 'already_registered',
            ], 409);
        }

        $this->auth->assignPin($member, $request->string('pin')->toString());
        $result = $this->auth->startSession($member);
        $device = $this->auth->registerDevice($result['member'], $request->input('device_id'), $request, (int) $result['token_model']->id);
        if ($device !== null) {
            $this->auth->approveSignupDevice($device);
        }

        return response()->json(['data' => $this->loginPayload($result, $device)], 201);
    }

    /**
     * Lets the registration form stop at the first step when the mobile
     * number is already on the member list. Does not issue a token.
     */
    public function phoneCheck(PortalPhoneCheckRequest $request): JsonResponse
    {
        $phone = $request->string('phone')->toString();
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (strlen($digits) < 10) {
            return response()->json([
                'message' => 'Enter a valid phone number.',
                'code' => 'validation_error',
                'errors' => ['phone' => ['Enter a valid phone number.']],
            ], 422);
        }

        return response()->json([
            'data' => $this->auth->phoneStatus($phone),
        ]);
    }

    public function login(PortalLoginRequest $request): JsonResponse
    {
        $result = $this->auth->login(
            $request->string('phone')->toString(),
            $request->string('pin')->toString(),
        );
        $device = $this->auth->registerDevice($result['member'], $request->input('device_id'), $request, (int) $result['token_model']->id);

        return response()->json(['data' => $this->loginPayload($result, $device)]);
    }

    /**
     * First visit: the member chooses a 4-digit PIN, then the portal opens.
     *
     * @throws \App\Modules\Portal\Exceptions\PortalLoginException
     * @throws \App\Modules\Portal\Exceptions\PortalPinException
     */
    public function setupPin(PortalPinSetupRequest $request): JsonResponse
    {
        $result = $this->auth->setupPin(
            $request->string('phone')->toString(),
            $request->string('pin')->toString(),
        );
        $device = $this->auth->registerDevice($result['member'], $request->input('device_id'), $request, (int) $result['token_model']->id);

        return response()->json(['data' => $this->loginPayload($result, $device)]);
    }

    /**
     * Signed-in member changes the portal PIN.
     *
     * @throws \App\Modules\Portal\Exceptions\PortalPinException
     */
    public function changePin(PortalPinChangeRequest $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $this->auth->changePin(
            $member,
            $request->string('current_pin')->toString(),
            $request->string('pin')->toString(),
        );

        $member->loadMissing('user');

        return response()->json([
            'data' => [
                'account' => $this->auth->accountState($member),
            ],
        ]);
    }

    /**
     * Email + password member login (enabled per admin setting).
     *
     * @throws \App\Modules\Portal\Exceptions\PortalLoginException
     */
    public function loginEmail(PortalEmailLoginRequest $request): JsonResponse
    {
        $result = $this->auth->loginWithEmail(
            $request->string('email')->toString(),
            (string) $request->string('password'),
        );
        $device = $this->auth->registerDevice($result['member'], $request->input('device_id'), $request, (int) $result['token_model']->id);

        return response()->json(['data' => $this->loginPayload($result, $device)]);
    }

    /**
     * Step 1 of phone sign-in: send a 6-digit code to the registered number.
     */
    public function requestOtp(PortalOtpRequestRequest $request): JsonResponse
    {
        $result = $this->otp->request(
            $request->string('phone')->toString(),
            $request,
        );

        return response()->json(['data' => $result]);
    }

    /**
     * Step 2 of phone sign-in: verify the code and issue the portal token.
     */
    public function verifyOtp(PortalOtpVerifyRequest $request): JsonResponse
    {
        $result = $this->auth->loginWithOtp(
            $request->string('phone')->toString(),
            $request->string('code')->toString(),
        );

        $device = $this->auth->registerDevice($result['member'], $request->input('device_id'), $request, (int) $result['token_model']->id);

        return response()->json(['data' => $this->loginPayload($result, $device)]);
    }

    /**
     * Adds/changes the email + password of the signed-in member.
     */
    public function credentials(PortalCredentialsRequest $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $this->auth->updateCredentials($member, [
            'email' => $request->exists('email') ? $request->input('email') : null,
            'password' => $request->input('password'),
            'current_password' => $request->input('current_password'),
        ]);

        $member->loadMissing('user');

        return response()->json([
            'data' => [
                'account' => $this->auth->accountState($member),
            ],
        ]);
    }

    /** Let the member opt in/out of transactional emails. */
    public function emailPreferences(Request $request): JsonResponse
    {
        /** @var Member $member */
        $member = $request->user();

        $data = $request->validate([
            'email_enabled' => ['required', 'boolean'],
        ]);

        $enabled = (bool) $data['email_enabled'];
        $member->forceFill([
            'email_enabled' => $enabled,
            'email_opted_out_at' => $enabled ? null : now(),
        ])->save();

        return $this->ok([
            'email_enabled' => $enabled,
            'email_opted_out_at' => $member->email_opted_out_at?->toIso8601String(),
        ]);
    }

    /**
     * Sends a password-reset link to a member's email address.
     */
    public function forgotPassword(PortalForgotPasswordRequest $request): JsonResponse
    {
        $message = $this->auth->sendPasswordResetLink($request->string('email')->toString());

        return $this->message($message);
    }

    /**
     * Completes a portal password reset from the emailed token.
     */
    public function resetPassword(PortalResetPasswordRequest $request): JsonResponse
    {
        $this->auth->resetPassword(
            $request->string('email')->toString(),
            $request->string('token')->toString(),
            $request->string('password')->toString(),
        );

        return $this->message('Password has been reset successfully.');
    }

    /**
     * Public login-page bootstrap: which sign-in methods the admin has
     * enabled, so the portal renders the right form(s).
     */
    public function config(): JsonResponse
    {
        $allowed = $this->auth->allowedMethods();

        $methods = array_values(array_filter([
            $allowed['phone'] ? 'phone' : null,
            $allowed['email'] ? 'email' : null,
        ]));

        return response()->json([
            'data' => [
                'auth_methods' => $methods === [] ? ['phone'] : $methods,
                'phone_otp' => $this->otp->otpRequired(),
                'sms_available' => $this->otp->smsConfigured(),
                'expiring_soon_days' => \App\Modules\Memberships\Support\ExpiringSoon::days(),
                'gym' => [
                    'name' => (string) $this->settings->get('gym.name'),
                    'address' => (string) $this->settings->get('gym.address'),
                    'phone' => (string) $this->settings->get('gym.phone'),
                    'email' => (string) $this->settings->get('gym.email'),
                ],
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->attributes->get('portal_user');

        if ($user instanceof User) {
            $this->auth->logout($user);
        }

        return $this->message('Logged out successfully.');
    }

    /**
     * @param  array{member: Member, token: string, token_type?: string, expires_at: ?string}  $result
     * @return array<string, mixed>
     */
    private function loginPayload(array $result, ?PortalDevice $device = null): array
    {
        $member = $result['member'];
        $member->loadMissing(['user', 'currentMembership.plan']);

        $summary = $this->portal->summary($member);

        return [
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'expires_at' => $result['expires_at'],
            'member' => (new PortalMemberResource($member->loadCount('visits')))->resolve(),
            'device' => $this->auth->devicePayload($device),
            'summary' => [
                'show_debts' => $summary['show_debts'],
                'debt_cents' => $summary['debt_cents'],
                'debt_overdue' => $summary['debt_overdue'],
            ],
        ];
    }
}
