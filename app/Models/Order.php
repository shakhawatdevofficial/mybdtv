<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use App\Support\PhoneNumber;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * A purchase of a package. It keeps its own copy of the package, the price and the customer, so that it stays right
 * when those change. Request data is never passed to it, so it needs no list of fillable columns.
 */
#[Unguarded]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => PaymentStatus::Pending->value,
        'coupon_id' => null,
        'coupon_code' => null,
        'discount' => 0,
        'paid_at' => null,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $order): void {
            $order->number ??= 'MB'.now()->format('ymd').Str::upper(Str::random(6));
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'months' => 'integer',
            'subtotal' => 'integer',
            'discount' => 'integer',
            'total' => 'integer',
            'status' => PaymentStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * A free order has no payment.
     *
     * @return HasOne<Payment, $this>
     */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /**
     * @return HasOne<Subscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /**
     * Match the beginning of the order number, a transaction number, or the customer's name, email or phone.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $escape = fn (string $value): string => preg_replace('/[!%_]/', '!$0', $value).'%';

        $query->where(function (Builder $query) use ($term, $escape): void {
            $query->whereRaw("number like ? escape '!'", [$escape($term)])
                ->orWhereRaw("customer_name like ? escape '!'", [$escape($term)])
                ->orWhereRaw("customer_email like ? escape '!'", [$escape($term)])
                ->orWhereRaw("customer_phone like ? escape '!'", [$escape(PhoneNumber::normalize($term))])
                ->orWhereHas('payment', fn (Builder $query) => $query->where('transaction_id', $term)->orWhere('gateway_number', $term));
        });
    }
}
