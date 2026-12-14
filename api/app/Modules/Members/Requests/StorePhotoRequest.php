<?php

declare(strict_types=1);

namespace App\Modules\Members\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Photo upload payload. Authorization is deliberately permissive here and
 * enforced by route middleware instead (staff: members.update permission;
 * portal: the member may only touch their own photo endpoint).
 */
class StorePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
