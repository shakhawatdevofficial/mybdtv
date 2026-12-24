<?php

namespace Database\Factories;

use App\Enums\MailEncryption;
use App\Models\MailSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MailSetting>
 */
class MailSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'host' => 'smtp.example.com',
            'port' => 465,
            'encryption' => MailEncryption::Ssl,
            'username' => 'info@example.com',
            'password' => 'smtp-secret',
            'from_address' => 'info@example.com',
            'from_name' => 'MyBDTV',
        ];
    }
}
