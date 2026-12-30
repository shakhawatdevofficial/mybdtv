<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SettlePayment;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = $request->enum('status', PaymentStatus::class);

        $orders = Order::query()
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/orders/index', [
            'orders' => OrderResource::collection($orders),
            'filters' => ['search' => $search, 'status' => $status->value ?? ''],
            'statuses' => PaymentStatus::options(),
            'sales' => fn (): array => $this->sales(),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        $order->load(['payment', 'subscription']);

        return Inertia::render('admin/orders/show', [
            'order' => OrderResource::make($order)->resolve($request),
            'note' => $order->payment?->note,
            'userId' => $order->user_id,
        ]);
    }

    /**
     * Ask the payment gateway again, which also works for a payment that was given up. For Moneybag, the payment number
     * can be copied from its panel when it never arrived here.
     */
    public function check(Request $request, Order $order, SettlePayment $settlePayment): RedirectResponse
    {
        if ($order->payment === null || $order->payment->status === PaymentStatus::Paid) {
            return back()->with('success', 'This order needs no check.');
        }

        try {
            $settlePayment->handle($order->payment, $request->input('gateway_number'));
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $gateway = $order->payment->gateway->label();

        return back()->with('success', $order->payment->refresh()->status === PaymentStatus::Paid
            ? "{$gateway} confirmed the payment. The subscription is active."
            : "{$gateway} does not report a completed payment for this order.");
    }

    /**
     * For a payment that the gateway cannot confirm. The number is kept, so that it can be found again.
     */
    public function approve(Request $request, Order $order, SettlePayment $settlePayment): RedirectResponse
    {
        abort_if($order->payment === null || $order->payment->status === PaymentStatus::Paid, 404);

        $details = $request->validate(
            ['number' => ['required', 'string', 'max:100', 'regex:/\A[A-Za-z0-9_-]+\z/', Rule::unique(Payment::class, 'gateway_number')->ignore($order->payment)]],
            ['number.unique' => 'Another order already has this payment number.', 'number.regex' => 'The payment number can only have letters, numbers, - and _.'],
            ['number' => 'payment number'],
        );
        $settlePayment->approve($order->payment, $details['number'], $request->user());

        return back()->with('success', 'The payment is approved. The subscription is active.');
    }

    /**
     * @return array{total: int, this_month: int, today: int, orders: int}
     */
    private function sales(): array
    {
        $paid = Order::query()->where('status', PaymentStatus::Paid);

        return [
            'total' => (int) $paid->clone()->sum('total'),
            'this_month' => (int) $paid->clone()->where('paid_at', '>=', now()->startOfMonth())->sum('total'),
            'today' => (int) $paid->clone()->where('paid_at', '>=', today())->sum('total'),
            'orders' => $paid->count(),
        ];
    }
}
