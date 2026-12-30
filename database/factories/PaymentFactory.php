<?php

namespace Database\Factories;

use App\Enums\PaymentGateway;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'gateway' => PaymentGateway::Dgepay,
            'transaction_id' => fake()->unique()->numerify('MB#################'),
            'amount' => 200,
        ];
    }
}
