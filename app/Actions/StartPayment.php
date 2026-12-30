<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Support\DgepayClient;
use RuntimeException;

class StartPayment
{
    /**
     * Get the address of the Dgepay page where the customer pays for the order.
     *
     * @throws RuntimeException with a message that is safe to show to the customer.
     */
    public function handle(Order $order): string
    {
        /** @var Payment $payment */
        $payment = $order->payment()->create([
            'transaction_id' => 'MB'.now()->format('ymdHis').random_int(10000, 99999),
            'amount' => $order->total,
        ]);

        try {
            $started = DgepayClient::forPayments()->initiatePayment(
                transactionId: $payment->transaction_id,
                amount: $payment->amount,
                returnUrl: route('payments.return', $order),
                orderNumber: $order->number,
                customerPhone: $order->customer_phone,
            );
        } catch (RuntimeException $exception) {
            report($exception);
            $payment->update(['status' => PaymentStatus::Failed, 'note' => $exception->getMessage()]);
            $order->update(['status' => PaymentStatus::Failed]);

            throw new RuntimeException('The payment page could not be opened. No money was taken. Please try again in a few minutes.', previous: $exception);
        }

        $payment->update(['transaction_id' => $started['transaction_id']]);

        return $started['url'];
    }
}
