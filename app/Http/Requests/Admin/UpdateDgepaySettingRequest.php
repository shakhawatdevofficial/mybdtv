<?php

namespace App\Http\Requests\Admin;

use App\Models\DgepaySetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateDgepaySettingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['base_url' => rtrim($this->string('base_url')->toString(), '/')]);
    }

    /**
     * The address is limited to Dgepay's own domain, so the credentials can never be sent anywhere else.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $secret = [Rule::requiredIf($this->needsSecrets()), 'nullable', 'string', 'max:255'];

        return [
            'base_url' => ['required', 'string', 'max:255', 'regex:~\Ahttps://([a-z0-9-]+\.)*dgepay\.net(/[a-z0-9_-]+)*\z~i'],
            'client_id' => ['required', 'string', 'max:255'],
            'client_secret' => $secret,
            'api_key' => $secret,
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $needed = 'It is needed again whenever the base URL or client ID changes.';

        return [
            'base_url.regex' => 'Enter a Dgepay address that starts with https:// and is on dgepay.net.',
            'client_secret.required' => 'Enter the client secret key. '.$needed,
            'api_key.required' => 'Enter the client API key. '.$needed,
        ];
    }

    /**
     * Sandbox and live accounts have their own keys, so the saved ones cannot be reused for another account.
     */
    private function needsSecrets(): bool
    {
        $setting = DgepaySetting::current();

        return $setting === null
            || Str::lower($this->input('base_url')) !== Str::lower($setting->base_url)
            || $this->input('client_id') !== $setting->client_id;
    }
}
