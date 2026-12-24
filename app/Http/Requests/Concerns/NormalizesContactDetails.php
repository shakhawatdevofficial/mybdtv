<?php

namespace App\Http\Requests\Concerns;

use App\Support\PhoneNumber;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

trait NormalizesContactDetails
{
    /**
     * Store one spelling of each email and phone, so the same one cannot be registered twice.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }

        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => PhoneNumber::normalize($this->input('phone'))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function contactRules(?int $ignoreUserId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($ignoreUserId)],
            'phone' => ['required', 'string', 'regex:'.PhoneNumber::PATTERN, Rule::unique('users')->ignore($ignoreUserId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter an 11-digit Bangladeshi mobile number, for example 01712345678.',
        ];
    }
}
