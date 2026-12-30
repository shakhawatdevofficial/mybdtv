<?php

namespace App\Models;

use App\Enums\CouponType;
use App\Enums\PaymentStatus;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A discount code in capital letters. A limit that is null does not apply, and a coupon without packages works for all.
 */
#[Fillable(['code', 'type', 'value', 'max_discount', 'min_amount', 'usage_limit', 'per_user_limit', 'starts_at', 'ends_at', 'is_active'])]
class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_amount' => 'integer',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Package, $this>
     */
    public function packages(): BelongsToMany
    {
        return $this->belongsToMany(Package::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function paidOrders(): HasMany
    {
        return $this->orders()->where('status', PaymentStatus::Paid);
    }

    /**
     * Get the discount in whole taka, which is never more than the price.
     */
    public function discountOn(int $price): int
    {
        $discount = $this->type === CouponType::Percent ? intdiv($price * $this->value, 100) : $this->value;

        return min($discount, $this->max_discount ?? $discount, $price);
    }
}
