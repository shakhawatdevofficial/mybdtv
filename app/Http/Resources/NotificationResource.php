<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Notifications\DatabaseNotification;

/**
 * @mixin DatabaseNotification
 */
class NotificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->data['kind'],
            'title' => $this->data['title'],
            'body' => $this->data['body'],
            'is_read' => $this->read_at !== null,
            'sent_at' => $this->created_at->format('d M Y, h:i A'),
            'sent_ago' => $this->created_at->diffForHumans(),
        ];
    }
}
