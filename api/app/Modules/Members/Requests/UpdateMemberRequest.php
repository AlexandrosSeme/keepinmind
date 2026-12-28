<?php

declare(strict_types=1);

namespace App\Modules\Members\Requests;

use App\Modules\Members\Models\Enums\CardStatus;
use App\Modules\Members\Models\Enums\MemberStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('members.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $member = $this->route('member');
        $userId = $member?->user_id;

        return [
            'first_name' => ['sometimes', 'required', 'string', 'max:120'],
            'last_name' => ['sometimes', 'required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('users', 'phone')->ignore($userId)->whereNull('deleted_at')],
            'home_phone' => ['nullable', 'string', 'max:40'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::enum(MemberStatus::class)],
            'card_status' => ['nullable', Rule::enum(CardStatus::class)],
            'joined_at' => ['nullable', 'date'],
            'card_number' => ['nullable', 'string', 'max:40', Rule::unique('members', 'card_number')->ignore($member?->id)],
            'password' => ['nullable', 'string', Password::min(8)],
        ];
    }
}
