<?php

declare(strict_types=1);

namespace App\Modules\Members\Requests;

use App\Modules\Members\Models\Enums\CardStatus;
use App\Modules\Members\Models\Enums\MemberStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('members.create');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'phone' => ['nullable', 'string', 'max:40', Rule::unique('users', 'phone')->whereNull('deleted_at')],
            'home_phone' => ['nullable', 'string', 'max:40'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', Rule::enum(MemberStatus::class)],
            'card_status' => ['nullable', Rule::enum(CardStatus::class)],
            'joined_at' => ['nullable', 'date'],
            'card_number' => ['nullable', 'string', 'max:40', 'unique:members,card_number'],
            'password' => ['nullable', 'string', Password::min(8)],
        ];
    }
}
