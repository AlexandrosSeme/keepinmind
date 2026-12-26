<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use App\Modules\Analytics\Models\AppPageView;
use App\Modules\Analytics\Support\UserAgentParser;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;

class PageViewService
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function record(Request $request, array $payload): AppPageView
    {
        $userAgent = substr((string) $request->userAgent(), 0, 512);
        $parsed = UserAgentParser::parse($userAgent);
        $actor = $this->actor($request);

        return AppPageView::query()->create([
            'session_key' => $payload['session_key'],
            'actor_kind' => $actor['kind'],
            'user_id' => $actor['user_id'],
            'member_id' => $actor['member_id'],
            'actor_name' => $actor['name'],
            'actor_email' => $actor['email'],
            'actor_phone' => $actor['phone'],
            'actor_role' => $actor['role'],
            'member_code' => $actor['member_code'],
            'actor_profile' => $actor['profile'],
            'path' => $payload['path'],
            'query' => null,
            'title' => $payload['title'] ?? null,
            'referrer' => parse_url($payload['referrer'] ?? '', PHP_URL_HOST) ?: null,
            'hostname' => $payload['hostname'] ?? null,
            'language' => $payload['language'] ?? null,
            'timezone' => $payload['timezone'] ?? null,
            'screen' => $payload['screen'] ?? null,
            'viewport' => $payload['viewport'] ?? null,
            'pixel_ratio' => $payload['pixel_ratio'] ?? null,
            'device' => $parsed['device'],
            'os' => $parsed['os'],
            'browser' => $parsed['browser'],
            'touch' => (bool) ($payload['touch'] ?? false),
            'standalone' => (bool) ($payload['standalone'] ?? false),
            'ip' => $request->ip(),
            'user_agent' => $userAgent !== '' ? $userAgent : null,
            'created_at' => now(),
        ]);
    }

    /**
     * @return array{
     *     kind: string,
     *     user_id: int|null,
     *     member_id: int|null,
     *     name: string|null,
     *     email: string|null,
     *     phone: string|null,
     *     role: string|null,
     *     member_code: string|null,
     *     profile: array<string, mixed>|null
     * }
     */
    private function actor(Request $request): array
    {
        $user = auth('sanctum')->user();

        if (! $user instanceof User) {
            return [
                'kind' => 'guest',
                'user_id' => null,
                'member_id' => null,
                'name' => null,
                'email' => null,
                'phone' => null,
                'role' => null,
                'member_code' => null,
                'profile' => null,
            ];
        }

        $user->loadMissing(['role', 'staffMember', 'member.user']);

        if ($user->role?->slug === Role::MEMBER) {
            $member = $user->member;

            return [
                'kind' => 'member',
                'user_id' => $user->id,
                'member_id' => $member?->id,
                'name' => $member ? trim($member->first_name.' '.$member->last_name) : $user->name,
                'email' => $member?->email ?? $user->email,
                'phone' => $member?->phone ?? $user->phone,
                'role' => 'member',
                'member_code' => $member?->code,
                'profile' => $this->memberProfile($user, $member),
            ];
        }

        $staff = $user->staffMember;
        $name = $staff
            ? trim($staff->first_name.' '.$staff->last_name)
            : ($user->name ?: $user->email);

        return [
            'kind' => 'staff',
            'user_id' => $user->id,
            'member_id' => null,
            'name' => $name !== '' ? $name : $user->email,
            'email' => $user->email,
            'phone' => $staff?->phone ?? $user->phone,
            'role' => $user->role?->slug,
            'member_code' => null,
            'profile' => $this->staffProfile($user, $staff),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function memberProfile(User $user, mixed $member): array
    {
        return [
            'user_id' => $user->id,
            'member_id' => $member?->id,
            'code' => $member?->code,
            'first_name' => $member?->first_name,
            'last_name' => $member?->last_name,
            'email' => $member?->email ?? $user->email,
            'phone' => $member?->phone ?? $user->phone,
            'home_phone' => $member?->home_phone,
            'status' => $member?->status?->value ?? $member?->status,
            'card_status' => $member?->card_status?->value ?? $member?->card_status,
            'gender' => $member?->gender,
            'birth_date' => $member?->birth_date?->toDateString(),
            'joined_at' => $member?->joined_at?->toDateString(),
            'address' => $member?->address,
            'email_enabled' => $member?->email_enabled,
            'is_active' => $user->is_active,
            'last_sign_in_at' => $user->last_sign_in_at?->toIso8601String(),
            'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function staffProfile(User $user, mixed $staff): array
    {
        return [
            'user_id' => $user->id,
            'email' => $user->email,
            'phone' => $staff?->phone ?? $user->phone,
            'role' => $user->role?->slug,
            'is_active' => $user->is_active,
            'last_sign_in_at' => $user->last_sign_in_at?->toIso8601String(),
            'first_name' => $staff?->first_name,
            'last_name' => $staff?->last_name,
            'position' => $staff?->position?->value ?? $staff?->position,
            'specialty' => $staff?->specialty,
            'hired_at' => $staff?->hired_at?->toDateString(),
            'staff_active' => $staff?->is_active,
            'staff_email' => $staff?->email,
        ];
    }
}
