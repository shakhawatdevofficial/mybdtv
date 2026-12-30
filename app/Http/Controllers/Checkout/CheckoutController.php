<?php

namespace App\Http\Controllers\Checkout;

use App\Actions\PlaceOrder;
use App\Actions\StartPayment;
use App\Enums\PaymentGateway;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Support\CouponCheck;
use App\Support\SubscriptionPlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController extends Controller
{
    /**
     * The coupon is part of the address, so the price on the page always comes from here.
     */
    public function show(Request $request, Package $package): Response
    {
        abort_unless($package->is_active, 404);

        $code = $request->string('coupon')->trim()->limit(30, '')->toString();
        $coupon = $couponProblem = null;

        if ($code !== '') {
            try {
                $coupon = CouponCheck::find($code, $package, $request->user());
            } catch (ValidationException $exception) {
                $couponProblem = $exception->validator->errors()->first('coupon');
            }
        }

        $discount = $coupon?->discountOn($package->price) ?? 0;
        $total = $package->price - $discount;
        $plan = SubscriptionPlan::for($request->user(), $package->id, $package->months);

        return Inertia::render('checkout', [
            'package' => $package->only(['name', 'slug', 'description', 'price', 'months', 'channel_count', 'device_count', 'features']),
            'coupon' => $coupon === null ? null : ['code' => $coupon->code, 'discount' => $discount],
            'couponProblem' => $couponProblem,
            'total' => $total,
            'gateways' => array_map(
                fn (PaymentGateway $gateway): array => ['value' => $gateway->value, 'label' => $gateway->label()],
                $total === 0 ? [] : PaymentGateway::availableFor($total),
            ),
            'plan' => [
                'starts_at' => $plan->startsAt->format('d M Y'),
                'ends_at' => $plan->endsAt->format('d M Y'),
                'is_renewal' => $plan->startsAt->isFuture(),
                'replaced_package' => $plan->replaced->first()?->package_name,
                'lost_days' => $plan->lostDays(),
            ],
        ]);
    }

    /**
     * The page sends the total it showed, so that nobody pays a price that changed in the meantime without seeing it.
     */
    public function store(Request $request, Package $package, PlaceOrder $placeOrder, StartPayment $startPayment): RedirectResponse|HttpResponse
    {
        abort_unless($package->is_active, 404);

        $details = $request->validate([
            'coupon' => ['nullable', 'string', 'max:30'],
            'total' => ['required', 'integer'],
            'gateway' => ['nullable', 'string'],
        ]);
        $gateway = PaymentGateway::tryFrom((string) ($details['gateway'] ?? ''));

        if ((int) $details['total'] > 0 && ! in_array($gateway, PaymentGateway::availableFor((int) $details['total']), true)) {
            throw ValidationException::withMessages(['gateway' => 'This way to pay is not available right now. Please choose another one.']);
        }

        $order = $placeOrder->handle($request->user(), $package, $details['coupon'] ?? null, (int) $details['total']);

        if ($order->status === PaymentStatus::Paid) {
            return to_route('user.orders.show', $order)->with('success', 'Your subscription is active. Enjoy watching!');
        }

        try {
            return Inertia::location($startPayment->handle($order, $gateway));
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
