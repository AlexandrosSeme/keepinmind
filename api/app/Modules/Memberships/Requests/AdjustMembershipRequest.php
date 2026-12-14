<?php

declare(strict_types=1);

namespace App\Modules\Memberships\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjustMembershipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('memberships.update');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ends_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
