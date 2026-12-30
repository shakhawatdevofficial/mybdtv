<?php

namespace App\Http\Controllers\Admin;

use App\Actions\SettlePayment;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
     * Ask Dgepay again, which also works for a payment that was given up.
     */
    public function check(Order $order, SettlePayment $settlePayment): RedirectResponse
    {
        if ($order->payment === null || $order->payment->status === PaymentStatus::Paid) {
            return back()->with('success', 'This order needs no check.');
        }

        try {
            $settlePayment->handle($order->payment);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $order->payment->refresh()->status === PaymentStatus::Paid
            ? 'Dgepay confirmed the payment. The subscription is active.'
            : 'Dgepay does not report a completed payment for this order.');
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
