<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\SettlePayment;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class PaymentReturnController extends Controller
{
    /**
     * The payment gateway sends the customer here after the payment page. What comes with the request is never believed:
     * the gateway itself is asked for the result. A payment that is closed here by mistake still counts once it arrives.
     */
    public function __invoke(Request $request, Order $order, SettlePayment $settlePayment, ?string $outcome = null): RedirectResponse
    {
        if ($order->payment?->status !== PaymentStatus::Paid && $order->payment !== null) {
            try {
                $settlePayment->handle($order->payment, $request->query('transaction_id'));

                if (is_string($request->query('data')) && $order->payment->fresh()->status === PaymentStatus::Pending) {
                    $settlePayment->heedReturn($order->payment, $request->query('data'));
                }

                if ($outcome !== null && $order->payment->gateway === PaymentGateway::Moneybag) {
                    $settlePayment->close($order->payment, PaymentStatus::from($outcome));
                }
            } catch (RuntimeException $exception) {
                report($exception);
            }
        }

        return to_route('user.orders.show', $order);
    }
}
