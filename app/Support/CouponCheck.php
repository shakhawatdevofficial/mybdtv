<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Decides whether a customer may use a coupon for a package.
 */
class CouponCheck
{
    /** How long a payment that is still going on keeps its place in the total limit of a coupon. */
    private const int RESERVED_MINUTES = 30;

    /**
     * Get the coupon, or throw the reason why it cannot be used. Inside a transaction, a locked coupon makes others
     * wait, so that its limits hold even when many customers use it at the same moment.
     *
     * @throws ValidationException
     */
    public static function find(string $code, Package $package, User $customer, bool $lock = false): Coupon
    {
        $coupon = Coupon::query()->where('code', mb_strtoupper(trim($code)))->when($lock, fn ($query) => $query->lockForUpdate())->first();

        $problem = match (true) {
            $coupon === null || ! $coupon->is_active => 'This coupon is not valid.',
            $coupon->starts_at?->isFuture() => "This coupon starts on {$coupon->starts_at->format('d M Y, h:i A')}.",
            $coupon->ends_at?->isPast() => 'This coupon has expired.',
            ! self::coversPackage($coupon, $package) => "This coupon cannot be used for {$package->name}.",
            $package->price < (int) $coupon->min_amount => 'This coupon needs an order of at least ৳'.number_format($coupon->min_amount).'.',
            self::isUsedUpBy($customer, $coupon) => 'You have already used this coupon.',
            self::isUsedUp($customer, $coupon) => 'This coupon has been used up.',
            default => null,
        };

        if ($problem !== null) {
            throw ValidationException::withMessages(['coupon' => $problem]);
        }

        return $coupon;
    }

    private static function coversPackage(Coupon $coupon, Package $package): bool
    {
        $packageIds = $coupon->packages()->pluck('packages.id');

        return $packageIds->isEmpty() || $packageIds->contains($package->id);
    }

    private static function isUsedUpBy(User $customer, Coupon $coupon): bool
    {
        return $coupon->per_user_limit !== null
            && $coupon->paidOrders()->whereBelongsTo($customer)->count() >= $coupon->per_user_limit;
    }

    /**
     * The customer's own unfinished orders do not count, because a new order takes their place.
     */
    private static function isUsedUp(User $customer, Coupon $coupon): bool
    {
        if ($coupon->usage_limit === null) {
            return false;
        }

        $reserved = Order::query()
            ->whereBelongsTo($coupon)
            ->where('status', PaymentStatus::Pending)
            ->where('created_at', '>', now()->subMinutes(self::RESERVED_MINUTES))
            ->where('user_id', '!=', $customer->id)
            ->count();

        return $coupon->paidOrders()->count() + $reserved >= $coupon->usage_limit;
    }
}
