<?php

declare(strict_types=1);

namespace App\Modules\Classes\Requests;

use App\Modules\Classes\Models\Enums\SessionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('classes.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_type_id' => [
                'nullable',
                'integer',
                Rule::exists('class_types', 'id'),
                Rule::requiredIf(fn (): bool => $this->input('type', SessionType::Class_->value) === SessionType::Class_->value),
            ],
            'type' => ['nullable', Rule::enum(SessionType::class)],
            'title' => [
                'nullable',
                'string',
                'max:160',
                Rule::requiredIf(fn (): bool => $this->input('type', SessionType::Class_->value) !== SessionType::Class_->value),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'trainer_id' => ['nullable', 'integer', Rule::exists('staff_members', 'id')],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:200'],
            'room' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
