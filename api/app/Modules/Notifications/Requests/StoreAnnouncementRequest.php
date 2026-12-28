<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Requests;

use App\Modules\Notifications\Support\AnnouncementAudience;
use App\Modules\Notifications\Support\AnnouncementHtml;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAnnouncementRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:20000'],
            'audience' => ['nullable', 'string', Rule::in([...AnnouncementAudience::KEYS, 'members', 'staff'])],
            'audiences' => ['nullable', 'array', 'min:1'],
            'audiences.*' => ['string', Rule::in(AnnouncementAudience::KEYS)],
            'published' => ['boolean'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $body = $this->input('body');
            if (is_string($body) && AnnouncementHtml::plain(AnnouncementHtml::clean($body)) === '') {
                $validator->errors()->add('body', 'The announcement text is required.');
            }

            $starts = $this->input('published_at') ?: now()->toDateTimeString();
            $ends = $this->input('expires_at');
            if (is_string($ends) && $ends !== '' && strtotime($ends) <= strtotime((string) $starts)) {
                $validator->errors()->add('expires_at', 'The end must be after the start.');
            }
            if (is_string($ends) && $ends !== '' && strtotime($ends) <= time()) {
                $validator->errors()->add('expires_at', 'The end must be in the future.');
            }
        });
    }
}
