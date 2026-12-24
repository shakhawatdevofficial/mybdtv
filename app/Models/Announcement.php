<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A message from an admin to every user, or to every user with one role when the audience is set.
 */
#[Fillable(['title', 'body', 'audience'])]
class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audience' => UserRole::class,
        ];
    }

    /**
     * @return Builder<User>
     */
    public function recipients(): Builder
    {
        return User::query()->when($this->audience, fn (Builder $query, UserRole $role) => $query->where('role', $role));
    }
}
