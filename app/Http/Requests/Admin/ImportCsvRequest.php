<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The file is only read as text and never stored, so its name ending is enough to check here.
 */
class ImportCsvRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'file' => ['bail', 'required', 'file', 'extensions:csv', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'Choose a CSV file first.',
            'file.extensions' => 'The file must be a CSV. In Excel, use "Save As" and choose "CSV UTF-8".',
            'file.max' => 'The file may not be larger than 5 MB.',
        ];
    }
}
