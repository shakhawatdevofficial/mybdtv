<?php

namespace Database\Factories;

use App\Models\MoneybagSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MoneybagSetting>
 */
class MoneybagSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'base_url' => 'https://api-test.moneybag.com.bd/api/v2',
            'api_key' => 'test-moneybag-key',
            'is_active' => true,
        ];
    }
}
