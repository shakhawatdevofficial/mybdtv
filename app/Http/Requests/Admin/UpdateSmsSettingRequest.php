<?php

namespace App\Http\Requests\Admin;

use App\Models\SmsSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateSmsSettingRequest extends FormRequest
{
    /**
     * Accept a full address copied from GenNet's documentation, such as https://sms.example.com/api/v3/send-sms.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['base_url' => rtrim(Str::before($this->string('base_url')->trim()->toString(), '/api/v3'), '/')]);
    }

    /**
     * Only a named public server is accepted, never an IP address or this server itself.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'base_url' => ['required', 'string', 'max:255', 'regex:~\Ahttps://([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}(:\d{2,5})?\z~i'],
            'sid' => ['required', 'string', 'max:20'],
            'api_token' => [Rule::requiredIf($this->needsToken()), 'nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'base_url.regex' => 'Enter the address of the SMS server, for example https://sms.example.com.',
            'api_token.required' => 'Enter the API token. It is needed again whenever the API address changes.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['base_url' => 'API address', 'sid' => 'sender ID', 'api_token' => 'API token'];
    }

    /**
     * The saved token must never be sent to a different server than the one it was entered for.
     */
    private function needsToken(): bool
    {
        $setting = SmsSetting::current();

        return $setting === null || Str::lower($this->input('base_url')) !== Str::lower($setting->base_url);
    }
}
