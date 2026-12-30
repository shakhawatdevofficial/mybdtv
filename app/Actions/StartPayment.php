<?php

namespace App\Actions;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use RuntimeException;

class StartPayment
{
    /**
     * Get the address of the page where the customer pays for the order.
     *
     * @throws RuntimeException with a message that is safe to show to the customer.
     */
    public function handle(Order $order, PaymentGateway $gateway): string
    {
        /** @var Payment $payment */
        $payment = $order->payment()->create([
            'gateway' => $gateway,
            'transaction_id' => 'MB'.now()->format('ymdHis').random_int(10000, 99999),
            'amount' => $order->total,
        ]);

        try {
            $started = $gateway->client()->startPayment($payment->setRelation('order', $order));
        } catch (RuntimeException $exception) {
            report($exception);
            $payment->update(['status' => PaymentStatus::Failed, 'note' => $exception->getMessage()]);
            $order->update(['status' => PaymentStatus::Failed]);

            $advice = count(PaymentGateway::availableFor($order->total)) > 1 ? 'Please choose another way to pay' : 'Please try again in a few minutes';

            throw new RuntimeException("{$gateway->label()} could not open its payment page. You have not been charged. {$advice}.", previous: $exception);
        }

        $payment->update(['transaction_id' => $started['transaction_id']]);

        return $started['url'];
    }
}
