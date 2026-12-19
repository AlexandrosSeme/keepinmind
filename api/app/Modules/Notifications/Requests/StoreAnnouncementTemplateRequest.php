<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Requests;

use App\Modules\Notifications\Support\AnnouncementAudience;
use App\Modules\Notifications\Support\AnnouncementHtml;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAnnouncementTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('announcements.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:20000'],
            'audiences' => ['nullable', 'array'],
            'audiences.*' => ['string', Rule::in(AnnouncementAudience::KEYS)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $body = $this->input('body');
            if (is_string($body) && AnnouncementHtml::plain(AnnouncementHtml::clean($body)) === '') {
                $validator->errors()->add('body', 'The template text is required.');
            }
        });
    }
}
