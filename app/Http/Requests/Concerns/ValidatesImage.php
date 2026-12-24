<?php

namespace App\Http\Requests\Concerns;

trait ValidatesImage
{
    /**
     * An optional new image, or a request to remove the current one.
     *
     * @return array<string, list<mixed>>
     */
    protected function imageRules(string $field): array
    {
        return [
            $field => [
                'bail', 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048',
                'dimensions:min_width=50,min_height=50,max_width=5000,max_height=5000',
            ],
            "remove_{$field}" => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function imageMessages(string $field): array
    {
        return [
            "{$field}.mimes" => "The {$field} must be a JPG, PNG or WebP image.",
            "{$field}.max" => "The {$field} may not be larger than 2 MB.",
            "{$field}.dimensions" => "The {$field} must be between 50 and 5000 pixels wide and high.",
        ];
    }
}
