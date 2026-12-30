<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\SettlePayment;
use App\Enums\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class PaymentNotificationController extends Controller
{
    /**
     * Moneybag calls this when something happened to a payment, also when the customer closed the browser. Only the
     * payment number is taken from the call, and Moneybag itself is asked about it, so a faked call does no harm.
     */
    public function __invoke(Request $request, Order $order, SettlePayment $settlePayment): Response
    {
        if ($order->payment?->gateway === PaymentGateway::Moneybag) {
            try {
                $settlePayment->handle($order->payment, $request->input('transaction_id') ?? $request->input('data.transaction_id'));
            } catch (RuntimeException $exception) {
                report($exception);

                return response('Try again later.', 503);
            }
        }

        return response('OK');
    }
}
