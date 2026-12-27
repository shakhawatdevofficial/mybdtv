<?php

namespace App\Http\Requests\Support;

use Illuminate\Foundation\Http\FormRequest;

/**
 * A message with up to five screenshots, from either side of a ticket.
 */
class PostMessageRequest extends FormRequest
{
    public const int MAX_IMAGES = 5;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:5000'],
            'images' => ['nullable', 'array', 'list', 'max:'.self::MAX_IMAGES],
            'images.*' => ['bail', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=20,min_height=20,max_width=5000,max_height=5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'images.max' => 'You can add up to '.self::MAX_IMAGES.' images.',
            'images.*.mimes' => 'Images must be JPG, PNG or WebP.',
            'images.*.max' => 'An image may not be larger than 2 MB.',
            'images.*.dimensions' => 'An image must be between 20 and 5000 pixels wide and high.',
            'images.*.uploaded' => 'An image could not be uploaded. Please try a smaller one.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['body' => 'message'];
    }
}
