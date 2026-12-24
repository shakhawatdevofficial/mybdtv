<?php

namespace Database\Factories;

use App\Enums\ChannelPricing;
use App\Models\Channel;
use App\Models\ChannelCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Channel>
 */
class ChannelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'channel_category_id' => ChannelCategory::factory(),
            'name' => fake()->unique()->words(2, true),
            'stream_url' => 'https://stream.example.com/live.m3u8',
            'pricing' => ChannelPricing::Free,
        ];
    }
}
