<?php

namespace App\Http\Requests\Admin;

use App\Enums\MailEncryption;
use App\Models\MailSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMailSettingRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'host' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/iD'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::enum(MailEncryption::class)],
            'username' => ['required', 'string', 'max:255'],
            'password' => [Rule::requiredIf($this->needsPassword()), 'nullable', 'string', 'max:255'],
            'from_address' => ['required', 'string', 'email', 'max:255'],
            'from_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'host.regex' => 'Enter only the server name, for example mail.example.com.',
            'password.required' => 'Enter the password. It is needed again whenever the server or username changes.',
        ];
    }

    /**
     * The saved password must never be sent to a different server than the one it was entered for.
     */
    private function needsPassword(): bool
    {
        $setting = MailSetting::current();

        return $setting === null
            || $this->input('host') !== $setting->host
            || $this->input('username') !== $setting->username;
    }
}
