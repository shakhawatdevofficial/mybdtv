<?php

namespace App\Http\Requests\Admin;

use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetChannelPackagesRequest extends FormRequest
{
    /**
     * The channels are either chosen one by one, or all that match the filters of the list.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'is_all' => ['required', 'boolean'],
            'channels' => ['exclude_if:is_all,true', 'required', 'array', 'max:5000'],
            'channels.*' => ['integer'],
            'mode' => ['required', Rule::in(['add', 'remove', 'replace'])],
            'packages' => ['required_unless:mode,replace', 'array'],
            'packages.*' => ['integer', Rule::exists(Package::class, 'id')],
            'make_paid' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'packages.required_unless' => 'Choose at least one package.',
            'channels.required' => 'Choose at least one channel.',
        ];
    }
}
