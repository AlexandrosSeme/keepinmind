<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Requests;

use App\Modules\Notifications\Support\AnnouncementAudience;
use App\Modules\Notifications\Support\AnnouncementHtml;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAnnouncementRequest extends FormRequest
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
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'body' => ['sometimes', 'required', 'string', 'max:20000'],
            'audience' => ['nullable', 'string', Rule::in([...AnnouncementAudience::KEYS, 'members', 'staff'])],
            'audiences' => ['nullable', 'array', 'min:1'],
            'audiences.*' => ['string', Rule::in(AnnouncementAudience::KEYS)],
            'published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->exists('body')) {
                return;
            }
            $body = $this->input('body');
            if (is_string($body) && AnnouncementHtml::plain(AnnouncementHtml::clean($body)) === '') {
                $validator->errors()->add('body', 'The announcement text is required.');
            }
        });
    }
}
