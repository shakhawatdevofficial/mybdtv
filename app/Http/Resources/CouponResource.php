<?php

namespace App\Http\Resources;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Coupon
 */
class CouponResource extends JsonResource
{
    /** The format of a date and time field in a form. */
    public const string FORM_DATE = 'Y-m-d\TH:i';

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'type' => $this->type->value,
            'value' => $this->value,
            'max_discount' => $this->max_discount,
            'min_amount' => $this->min_amount,
            'usage_limit' => $this->usage_limit,
            'per_user_limit' => $this->per_user_limit,
            'starts_at' => $this->starts_at?->format(self::FORM_DATE),
            'ends_at' => $this->ends_at?->format(self::FORM_DATE),
            'ends_label' => $this->ends_at?->format('d M Y'),
            'is_expired' => $this->ends_at?->isPast() ?? false,
            'is_active' => $this->is_active,
            'used_count' => $this->whenCounted('paidOrders'),
            'packages' => $this->whenLoaded('packages', fn () => $this->packages->map->only(['id', 'name'])->all()),
        ];
    }
}
