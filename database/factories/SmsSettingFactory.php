<?php

namespace Database\Factories;

use App\Models\SmsSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsSetting>
 */
class SmsSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'base_url' => 'https://sms.example.com',
            'sid' => 'MyBDTV',
            'api_token' => 'test-sms-token',
            'is_active' => true,
        ];
    }
}
