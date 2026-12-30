<?php

namespace Tests\Feature\Checkout;

use App\Mail\OrderPaidMail;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderMailTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipt_shows_the_order_and_escapes_names(): void
    {
        config(['mail.default' => 'array']);
        $order = Order::factory()->create([
            'customer_name' => '<b>Rahim</b> [win](https://evil.test)', 'subtotal' => 1200, 'discount' => 200, 'total' => 1000, 'coupon_code' => 'SAVE', 'paid_at' => now(),
        ]);
        Payment::factory()->for($order)->create(['method' => 'bKash', 'gateway_number' => 'GW-1']);
        Subscription::factory()->for($order)->create();
        $order->load(['user', 'payment', 'subscription']);

        $mail = new OrderPaidMail($order, isForAdmin: true);
        $mail->assertSeeInHtml('<table', false);
        $mail->assertSeeInOrderInHtml(['৳1,200', '৳200 (SAVE)', '৳1,000', 'bKash, GW-1']);
        $mail->assertDontSeeInHtml('<b>Rahim</b>', false);
        $mail->assertDontSeeInHtml('href="https://evil.test"', false);
        $mail->assertSeeInText($order->number);

        (new OrderPaidMail($order, isForAdmin: false))->assertSeeInHtml("/user/orders/{$order->number}")->assertDontSeeInHtml('Rahim');
    }
}
