<?php

namespace App\Http\Requests\Admin\Settings;

use App\Http\Requests\ApiFormRequest;
use App\Services\Settings\SettingService;

/**
 * Settings are sent nested by group, e.g. {"support": {"phone": "0911..."}, "requests": {"max_attachments": 5}},
 * which maps directly onto the dotted setting keys. Only the keys sent are validated and saved.
 */
class UpdateSettingsRequest extends ApiFormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['support.phone', 'support.whatsapp'] as $key) {
            $value = data_get($this->all(), $key);

            if (is_string($value) && $value !== '') {
                $input = $this->all();
                data_set($input, $key, self::normalizePhone($value));
                $this->replace($input);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return collect(SettingService::DEFINITIONS)
            ->map(fn (array $definition) => ['sometimes', ...$definition['rules']])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return collect(SettingService::DEFINITIONS)->map(fn (array $definition) => $definition['description'])->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...parent::messages(),
            'support.phone.regex' => 'رقم هاتف الدعم غير صالح.',
            'support.whatsapp.regex' => 'رقم واتساب الدعم غير صالح.',
        ];
    }
}
