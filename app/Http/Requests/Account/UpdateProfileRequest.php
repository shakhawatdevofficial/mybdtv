<?php

namespace App\Http\Requests\Account;

use App\Http\Requests\Concerns\NormalizesContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use NormalizesContactDetails;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->contactRules($this->user()->id),
            'current_password' => [
                Rule::when($this->changesSignInDetails(), ['required', 'string', 'current_password'], ['nullable']),
            ],
        ];
    }

    /**
     * Email and phone are both used to sign in, so changing them can take over an account.
     */
    private function changesSignInDetails(): bool
    {
        return $this->input('email') !== $this->user()->email
            || $this->input('phone') !== $this->user()->phone;
    }
}
