<?php

namespace App\Actions;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use App\Support\CouponCheck;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public function __construct(private CompleteOrder $completeOrder, private AnnounceOrder $announceOrder) {}

    /**
     * Create an order at the current price. One that costs nothing is complete at once.
     *
     * An unfinished order of the same customer is given up. If it turns out to be paid after all, it still counts.
     *
     * @throws ValidationException when the coupon cannot be used, or the price is not what the customer saw.
     */
    public function handle(User $customer, Package $package, ?string $couponCode, int $shownTotal): Order
    {
        $order = DB::transaction(function () use ($customer, $package, $couponCode, $shownTotal): Order {
            User::query()->whereKey($customer->id)->lockForUpdate()->first();

            $coupon = $couponCode === null ? null : CouponCheck::find($couponCode, $package, $customer, lock: true);
            $discount = $coupon?->discountOn($package->price) ?? 0;

            if ($package->price - $discount !== $shownTotal) {
                throw ValidationException::withMessages(['total' => 'The price has changed. Please check the new total.']);
            }

            $customer->orders()->where('status', PaymentStatus::Pending)->update(['status' => PaymentStatus::Cancelled]);

            $order = $customer->orders()->create([
                'package_id' => $package->id,
                'coupon_id' => $coupon?->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'package_name' => $package->name,
                'months' => $package->months,
                'coupon_code' => $coupon?->code,
                'subtotal' => $package->price,
                'discount' => $discount,
                'total' => $package->price - $discount,
            ]);

            if ($order->total === 0) {
                $this->completeOrder->handle($order->load('user'));
            }

            return $order;
        });

        if ($order->status === PaymentStatus::Paid) {
            $this->announceOrder->handle($order);
        }

        return $order;
    }
}
