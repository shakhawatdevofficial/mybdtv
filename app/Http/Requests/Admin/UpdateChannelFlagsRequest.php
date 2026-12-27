<?php

namespace App\Http\Requests\Admin;

use App\Enums\ChannelPricing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Turns one switch of a channel, category or package on or off, straight from the list. Only channels have pricing.
 */
class UpdateChannelFlagsRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $isChannel = $this->route('channel') !== null;

        return [
            'is_active' => ['required_without_all:is_featured,pricing', 'boolean'],
            'is_featured' => ['boolean'],
            'pricing' => [Rule::excludeIf(! $isChannel), Rule::enum(ChannelPricing::class)],
        ];
    }
}
