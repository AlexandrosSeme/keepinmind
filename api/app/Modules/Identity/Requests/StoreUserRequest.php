<?php

declare(strict_types=1);

namespace App\Modules\Identity\Requests;

use App\Modules\Identity\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();
        if (! $actor?->hasPermission('users.manage')) {
            return false;
        }

        return $actor->isAdmin() || ! $this->targetsAdminRole();
    }

    private function targetsAdminRole(): bool
    {
        $adminId = Role::query()->where('slug', Role::ADMIN)->value('id');

        return $adminId !== null && (int) $this->input('role_id') === (int) $adminId;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->whereNull('deleted_at')],
            'name' => ['nullable', 'string', 'max:160'],
            'password' => ['required', Password::min(8)],
            'role_id' => [
                'required',
                'integer',
                Rule::exists('roles', 'id')->where(fn ($query) => $query->where('slug', '!=', Role::MEMBER)),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'is_active' => ['boolean'],
        ];
    }
}
