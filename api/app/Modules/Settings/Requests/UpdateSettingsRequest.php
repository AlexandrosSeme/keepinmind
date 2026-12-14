<?php

declare(strict_types=1);

namespace App\Modules\Settings\Requests;

use App\Modules\Settings\Services\SettingsRegistry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('settings.manage');
    }

    /**
     * Setting keys are themselves dotted ("gym.name", "portal.auth_methods"),
     * but Laravel's validator resolves dotted rule keys as nested array
     * paths. Re-key the flat JSON body into nested arrays so the rules
     * (built from the same registry) can resolve each value.
     */
    protected function prepareForValidation(): void
    {
        $nested = [];

        foreach ($this->all() as $key => $value) {
            Arr::set($nested, (string) $key, $value);
        }

        $this->replace($nested);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [];
        foreach (SettingsRegistry::definitions() as $key => $definition) {
            $rules[$key] = $definition['validation'];
        }

        return $rules;
    }

    /**
     * The validated payload flattened back to the registry's dotted keys.
     *
     * @return array<string, mixed>
     */
    public function validatedSettings(): array
    {
        $flat = [];

        foreach ($this->validated() as $key => $value) {
            if (is_array($value)) {
                foreach ($value as $subKey => $subValue) {
                    $flat[$key.'.'.$subKey] = $subValue;
                }
            } else {
                $flat[$key] = $value;
            }
        }

        return $flat;
    }
}
