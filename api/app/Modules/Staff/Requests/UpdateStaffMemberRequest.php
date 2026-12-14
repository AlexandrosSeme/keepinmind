<?php

declare(strict_types=1);

namespace App\Modules\Staff\Requests;

use App\Modules\Staff\Models\Enums\StaffPosition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('staff.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $staffId = $this->route('staff_member')?->id;

        return [
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id'), Rule::unique('staff_members', 'user_id')->ignore($staffId)],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'position' => ['required', Rule::enum(StaffPosition::class)],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'hired_at' => ['nullable', 'date'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
