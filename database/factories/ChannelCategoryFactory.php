<?php

namespace Database\Factories;

use App\Models\ChannelCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChannelCategory>
 */
class ChannelCategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
        ];
    }
}
