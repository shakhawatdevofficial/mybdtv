<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\ValidatesImage;
use App\Models\ChannelCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveChannelCategoryRequest extends FormRequest
{
    use ValidatesImage;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique(ChannelCategory::class)->ignore($this->route('channel_category'))],
            'is_active' => ['required', 'boolean'],
            'is_featured' => ['required', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            ...$this->imageRules('image'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->imageMessages('image');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['sort_order' => 'order'];
    }
}
