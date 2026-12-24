<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePageViewRequest extends FormRequest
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
            'session_key' => ['required', 'uuid'],
            'path' => ['required', 'string', 'max:255'],
            'query' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:160'],
            'referrer' => ['nullable', 'string', 'max:255'],
            'hostname' => ['nullable', 'string', 'max:120'],
            'language' => ['nullable', 'string', 'max:20'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'screen' => ['nullable', 'string', 'max:24'],
            'viewport' => ['nullable', 'string', 'max:24'],
            'pixel_ratio' => ['nullable', 'numeric', 'min:0.5', 'max:8'],
            'touch' => ['nullable', 'boolean'],
            'standalone' => ['nullable', 'boolean'],
        ];
    }
}
