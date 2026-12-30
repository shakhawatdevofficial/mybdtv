<?php

namespace App\Http\Resources;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * @mixin Subscription
 */
class SubscriptionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'package_name' => $this->package_name,
            'starts_at' => $this->starts_at->format('d M Y'),
            'ends_at' => ($this->replaced_at ?? $this->ends_at)->format('d M Y'),
            'status' => $this->status(),
            'status_label' => Str::ucfirst($this->status()),
            'days_left' => $this->status() === 'active' ? (int) ceil(now()->diffInDays($this->ends_at)) : null,
            'order_number' => $this->whenLoaded('order', fn (): string => $this->order->number),
            'user' => $this->whenLoaded('user', fn (): array => UserResource::make($this->user)->resolve($request)),
        ];
    }
}
