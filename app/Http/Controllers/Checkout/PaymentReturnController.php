<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\SettlePayment;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class PaymentReturnController extends Controller
{
    /**
     * Dgepay sends the customer here after the payment page. What comes with the request is ignored: Dgepay itself is
     * asked for the result. Opening this address by hand therefore does no harm.
     */
    public function __invoke(Order $order, SettlePayment $settlePayment): RedirectResponse
    {
        if ($order->payment?->status === PaymentStatus::Pending) {
            try {
                $settlePayment->handle($order->payment);
            } catch (RuntimeException $exception) {
                report($exception);
            }
        }

        return to_route('user.orders.show', $order);
    }
}
