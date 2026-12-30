<?php

namespace App\Http\Controllers\User;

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

/**
 * The orders of the signed-in user. Every lookup starts from that user, so nobody can reach another user's orders.
 */
class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('user/orders/index', [
            'orders' => OrderResource::collection($request->user()->orders()->latest('id')->paginate(15)),
        ]);
    }

    public function show(Request $request, string $number): Response
    {
        $order = $this->find($request, $number);
        $package = $order->package;

        return Inertia::render('user/orders/show', [
            'order' => OrderResource::make($order)->resolve($request),
            'packageSlug' => $package?->is_active ? $package->slug : null,
        ]);
    }

    public function check(Request $request, string $number, SettlePayment $settlePayment): RedirectResponse
    {
        $order = $this->find($request, $number);

        try {
            if ($order->payment?->status === PaymentStatus::Pending) {
                $settlePayment->handle($order->payment);
            }
        } catch (RuntimeException $exception) {
            report($exception);
        }

        return back();
    }

    private function find(Request $request, string $number): Order
    {
        return $request->user()->orders()->with(['payment', 'subscription', 'package'])->where('number', $number)->firstOrFail();
    }
}
