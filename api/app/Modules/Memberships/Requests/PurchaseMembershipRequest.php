<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('memberships.create');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')],
            'plan_id' => ['nullable', 'integer', Rule::exists('membership_plans', 'id')],
            'starts_at' => ['nullable', 'date', 'required_without:plan_id'],
            'ends_at' => ['nullable', 'date', 'required_without:plan_id'],
        ];
    }
}
