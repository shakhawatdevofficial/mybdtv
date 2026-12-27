<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Models\SupportImage;
use App\Models\SupportMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Only admins see which admin answered.
 *
 * @mixin SupportMessage
 */
class SupportMessageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $showsSender = $this->sender !== null && (! $this->is_from_support || $request->user()->role === UserRole::Admin);

        return [
            'id' => $this->id,
            'body' => $this->body,
            'is_from_support' => $this->is_from_support,
            'sender_name' => $showsSender ? $this->sender->name : config('app.name').' Support',
            'sender_photo_url' => $showsSender ? $this->sender->photoUrl() : null,
            'sent_at' => $this->created_at->format('d M Y, h:i A'),
            'images' => $this->images->map(fn (SupportImage $image): string => route('support-images.show', $image, absolute: false))->all(),
        ];
    }
}
