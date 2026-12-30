<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\DgepayClient;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Asks Dgepay what happened to a payment and applies the answer. Nothing that a browser says is ever believed, and
 * asking twice changes nothing.
 */
class SettlePayment
{
    public function __construct(private CompleteOrder $completeOrder, private AnnounceOrder $announceOrder) {}

    /**
     * @throws RuntimeException when Dgepay cannot be asked right now.
     */
    public function handle(Payment $payment): void
    {
        if ($payment->status === PaymentStatus::Paid) {
            return;
        }

        $result = DgepayClient::forChecks()->checkTransaction($payment->transaction_id);

        if ($result['status'] === PaymentStatus::Paid) {
            $this->isForPayment($result, $payment)
                ? $this->complete($payment, $result)
                : $payment->update(['note' => "Dgepay reports a payment of ৳{$result['amount']} that does not match this order. Check it in the Dgepay panel."]);

            return;
        }

        if ($result['status'] === PaymentStatus::Cancelled) {
            $this->close($payment, PaymentStatus::Cancelled);
        }
    }

    /**
     * Give up on a payment that did not arrive.
     */
    public function close(Payment $payment, PaymentStatus $status): void
    {
        DB::transaction(function () use ($payment, $status): void {
            $locked = Payment::query()->whereKey($payment->id)->lockForUpdate()->first();

            if ($locked->status === PaymentStatus::Pending) {
                $locked->update(['status' => $status]);
                Order::query()->whereKey($locked->order_id)->where('status', PaymentStatus::Pending)->update(['status' => $status]);
            }
        });
    }

    /**
     * @param  array{transaction_id: string, amount: string}  $result
     */
    private function isForPayment(array $result, Payment $payment): bool
    {
        return $result['transaction_id'] === $payment->transaction_id
            && is_numeric($result['amount'])
            && abs((float) $result['amount'] - $payment->amount) < 0.01;
    }

    /**
     * The customer is locked first, in the same order as when an order is placed, so the two never block each other.
     *
     * @param  array{number: string|null, method: string|null}  $result
     */
    private function complete(Payment $payment, array $result): void
    {
        $order = DB::transaction(function () use ($payment, $result): ?Order {
            User::query()->whereKey($payment->order->user_id)->lockForUpdate()->first();
            $locked = Payment::query()->with('order.user')->whereKey($payment->id)->lockForUpdate()->first();

            if ($locked->status === PaymentStatus::Paid) {
                return null;
            }

            $locked->update([
                'status' => PaymentStatus::Paid,
                'gateway_number' => $result['number'],
                'method' => $result['method'],
                'note' => null,
                'paid_at' => now(),
            ]);
            $this->completeOrder->handle($locked->order);

            return $locked->order;
        });

        if ($order !== null) {
            $this->announceOrder->handle($order);
        }
    }
}
