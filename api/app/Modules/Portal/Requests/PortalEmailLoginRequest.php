<?php

declare(strict_types=1);

namespace App\Modules\Portal\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortalEmailLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_id' => ['nullable', 'string', 'max:64'],
            'device_model' => ['nullable', 'string', 'max:80'],
            'device_platform' => ['nullable', 'string', 'max:40'],
            'screen_width' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'screen_height' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'screen_dpr' => ['nullable', 'numeric', 'min:0.5', 'max:8'],
        ];
    }
}
