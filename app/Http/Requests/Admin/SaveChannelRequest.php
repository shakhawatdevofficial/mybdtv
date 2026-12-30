<?php

namespace App\Http\Requests\Admin;

use App\Enums\ChannelPricing;
use App\Http\Requests\Concerns\ValidatesImage;
use App\Models\ChannelCategory;
use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveChannelRequest extends FormRequest
{
    use ValidatesImage;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'channel_category_id' => ['required', 'integer', Rule::exists(ChannelCategory::class, 'id')],
            'stream_url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'pricing' => ['required', Rule::enum(ChannelPricing::class)],
            'packages' => ['array'],
            'packages.*' => ['integer', 'distinct', Rule::exists(Package::class, 'id')],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            ...$this->imageRules('logo'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->imageMessages('logo'),
            'stream_url.url' => 'The streaming URL must be a full link that starts with http:// or https://.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['channel_category_id' => 'category', 'stream_url' => 'streaming URL', 'sort_order' => 'order', 'packages.*' => 'package'];
    }
}
