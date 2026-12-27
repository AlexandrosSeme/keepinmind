<?php

declare(strict_types=1);

namespace App\Modules\Portal\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PortalRegisterRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail): void {
                $digits = preg_replace('/\D/', '', (string) $value) ?? '';

                if (strlen($digits) < 10) {
                    $fail('Enter a valid phone number.');
                }
            }],
            'birth_date' => ['required', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'profession' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'area' => ['nullable', 'string', 'max:120'],
            'home_phone' => ['nullable', 'string', 'max:40', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value === null || trim((string) $value) === '') {
                    return;
                }

                $digits = preg_replace('/\D/', '', (string) $value) ?? '';

                if (strlen($digits) !== 10 && !(strlen($digits) === 12 && str_starts_with($digits, '30'))) {
                    $fail('Enter a valid phone number.');
                }
            }],
            'pin' => ['required', 'string', 'digits:4', 'confirmed'],
            'device_id' => ['required', 'string', 'max:64'],
            'device_model' => ['nullable', 'string', 'max:80'],
            'device_platform' => ['nullable', 'string', 'max:40'],
            'screen_width' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'screen_height' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'screen_dpr' => ['nullable', 'numeric', 'min:0.5', 'max:8'],
            'health' => ['required', 'array'],
            'health.conditions' => ['nullable', 'string', 'max:1000'],
            'health.chest' => ['required', 'boolean'],
            'health.breathing' => ['required', 'boolean'],
            'health.dizzy' => ['required', 'boolean'],
            'health.chest_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->boolean('health.chest') && ! $this->filled('health.cause')),
            ],
            'health.breathing_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->boolean('health.breathing') && ! $this->filled('health.cause')),
            ],
            'health.dizzy_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->boolean('health.dizzy') && ! $this->filled('health.cause')),
            ],
            'health.cause' => ['nullable', 'string', 'max:500'],
            'health.musculoskeletal' => ['required', 'boolean'],
            'health.musculoskeletal_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->boolean('health.musculoskeletal')),
            ],
            'health.medication' => ['required', 'boolean'],
            'health.medication_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->boolean('health.medication')),
            ],
            'health.hospital' => ['nullable', 'string', 'max:1000'],
            'health.exercise_allowed' => ['required', 'boolean'],
            'health.exercise_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->exists('health.exercise_allowed') && ! $this->boolean('health.exercise_allowed')),
            ],
            'health.other_note' => ['nullable', 'string', 'max:1000'],
            'consents' => ['required', 'array'],
            'consents.rules' => ['required', 'accepted'],
            'consents.declaration' => ['required', 'accepted'],
            'consents.contact' => ['sometimes', 'accepted'],
        ];
    }
}
