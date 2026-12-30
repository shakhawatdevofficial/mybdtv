<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'order_id' => Order::factory(),
            'package_id' => Package::factory(),
            'package_name' => 'Basic',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonths(3),
        ];
    }
}
