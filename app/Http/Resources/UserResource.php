<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /** Columns this resource needs. */
    public const array COLUMNS = ['id', 'name', 'email', 'phone', 'role', 'is_active', 'photo', 'created_at'];

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'is_active' => $this->is_active,
            'photo_url' => $this->photoUrl(),
            'joined_at' => $this->created_at?->format('d M Y'),
        ];
    }
}
