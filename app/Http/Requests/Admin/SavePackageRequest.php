<?php

namespace App\Http\Requests\Admin;

use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePackageRequest extends FormRequest
{
    /**
     * Rows that were left empty are not features.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('features'))) {
            $this->merge(['features' => array_values(array_filter($this->input('features'), fn (mixed $feature): bool => $feature !== null))]);
        }
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(Package::class)->ignore($this->route('package'))],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:0', 'max:1000000'],
            'months' => ['required', 'integer', 'min:1', 'max:60'],
            'channel_count' => ['required', 'integer', 'min:1', 'max:100000'],
            'device_count' => ['required', 'integer', 'min:1', 'max:100'],
            'features' => ['array', 'max:15'],
            'features.*' => ['string', 'max:80', 'distinct:ignore_case'],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['sort_order' => 'order', 'channel_count' => 'channels', 'device_count' => 'devices', 'features.*' => 'feature'];
    }
}
