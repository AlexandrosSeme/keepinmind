<?php

declare(strict_types=1);

namespace App\Modules\Portal\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortalPinSetupRequest extends FormRequest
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
            'phone' => ['required', 'string', 'max:30'],
            'pin' => ['required', 'string', 'digits:4', 'confirmed'],
            'device_id' => ['required', 'string', 'max:64'],
            'device_model' => ['nullable', 'string', 'max:80'],
            'device_platform' => ['nullable', 'string', 'max:40'],
            'screen_width' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'screen_height' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'screen_dpr' => ['nullable', 'numeric', 'min:0.5', 'max:8'],
        ];
    }
}
