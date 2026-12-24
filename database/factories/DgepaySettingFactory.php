<?php

namespace Database\Factories;

use App\Models\DgepaySetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DgepaySetting>
 */
class DgepaySettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'base_url' => 'https://api-test.dgepay.net/dipon/v3',
            'client_id' => 'test-client',
            'client_secret' => 'test-client-secret',
            'api_key' => 'test-api-key',
            'is_active' => true,
        ];
    }
}
