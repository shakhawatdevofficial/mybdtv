<?php

namespace App\Http\Resources;

use App\Models\SupportTicket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin SupportTicket
 */
class SupportTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'subject' => $this->subject,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'opened_at' => $this->created_at->format('d M Y, h:i A'),
            'updated_ago' => $this->last_message_at->diffForHumans(),
            'user' => $this->whenLoaded('user', fn (): array => UserResource::make($this->user)->resolve($request)),
        ];
    }
}
