<?php

namespace App\Http\Requests\Admin;

use App\Models\MoneybagSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateMoneybagSettingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['base_url' => rtrim($this->string('base_url')->toString(), '/')]);
    }

    /**
     * The address is limited to Moneybag's own domain, so the key can never be sent anywhere else.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'base_url' => ['required', 'string', 'max:255', 'regex:~\Ahttps://([a-z0-9-]+\.)*moneybag\.com\.bd(/[a-z0-9_-]+)*\z~i'],
            'api_key' => [Rule::requiredIf($this->needsKey()), 'nullable', 'string', 'max:255', 'regex:/\A[\x21-\x7E]+\z/'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'base_url.regex' => 'Enter a Moneybag address that starts with https:// and is on moneybag.com.bd.',
            'api_key.required' => 'Enter the merchant API key. It is needed again whenever the base URL changes.',
            'api_key.regex' => 'The merchant API key cannot contain spaces or special letters.',
        ];
    }

    /**
     * Sandbox and live have their own keys, so the saved one cannot be reused for another address.
     */
    private function needsKey(): bool
    {
        $setting = MoneybagSetting::current();

        return $setting === null || Str::lower($this->input('base_url')) !== Str::lower($setting->base_url);
    }
}
