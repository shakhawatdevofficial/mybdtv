<?php

namespace App\Actions;

use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Support\DgepayClient;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Asks the payment gateway what happened to a payment and applies the answer. Nothing that a browser says is ever believed, and
 * asking twice changes nothing.
 */
class SettlePayment
{
    public function __construct(private CompleteOrder $completeOrder, private AnnounceOrder $announceOrder) {}

    /**
     * @param  mixed  $gatewayNumber  the number that Moneybag gave the payment, as the customer or a notification brought it
     *
     * @throws RuntimeException when the gateway cannot be asked right now.
     */
    public function handle(Payment $payment, mixed $gatewayNumber = null): void
    {
        if ($payment->status === PaymentStatus::Paid) {
            return;
        }

        $savedNumber = $payment->gateway_number;

        if ($payment->gateway === PaymentGateway::Moneybag && is_string($gatewayNumber) && preg_match('/\A[A-Za-z0-9_-]{1,100}\z/', $gatewayNumber) === 1) {
            $payment->gateway_number = $gatewayNumber;

            // Kept even when the gateway does not answer now, so that the scheduled check can go on. A number that was
            // already confirmed is only replaced by another confirmed one.
            if ($savedNumber === null) {
                $payment->save();
            }
        }

        $result = $payment->gateway->client()->checkPayment($payment);

        if ($payment->gateway === PaymentGateway::Moneybag) {
            if ($result['transaction_id'] !== $payment->transaction_id) {
                $payment->update(['gateway_number' => $savedNumber]);

                return;
            }

            $payment->save();
        }

        if ($result['status'] === PaymentStatus::Paid) {
            $this->isForPayment($result, $payment)
                ? $this->complete($payment, $result)
                : $payment->update(['note' => "{$payment->gateway->label()} reports a payment of ৳{$result['amount']} that does not match this order. Check it in the {$payment->gateway->label()} panel."]);

            return;
        }

        if ($result['status'] !== PaymentStatus::Pending) {
            $this->close($payment, $result['status']);
        }
    }

    /**
     * Use what came along with the customer when Dgepay itself gave no answer. Bad news ends the payment, and still loses
     * to a real payment that arrives later. Good news could be faked, so an admin has to look at it.
     */
    public function heedReturn(Payment $payment, string $text): void
    {
        $client = $payment->gateway->client();
        $status = $client instanceof DgepayClient ? $client->readReturn($payment, $text) : null;

        if ($status === PaymentStatus::Paid) {
            Payment::query()->whereKey($payment->id)->where('status', PaymentStatus::Pending)->update([
                'note' => 'The customer came back with a paid message, but Dgepay did not confirm it. Look the payment up in the Dgepay panel, and approve it here if the money arrived.',
            ]);
        } elseif ($status === PaymentStatus::Failed || $status === PaymentStatus::Cancelled) {
            $this->close($payment, $status);
        }
    }

    /**
     * Count a payment that an admin has seen in the panel of the gateway.
     */
    public function approve(Payment $payment, string $gatewayNumber, User $admin): void
    {
        $this->complete($payment, ['number' => $gatewayNumber, 'method' => $payment->method]);
        $payment->refresh()->update(['note' => "Approved by {$admin->name}."]);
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
