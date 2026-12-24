<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\NormalizesContactDetails;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use NormalizesContactDetails;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->contactRules(),
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
