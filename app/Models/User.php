<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordLink;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use SensitiveParameter;

/**
 * The role, active state and photo are deliberately not fillable, so request data can never set them.
 */
#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** Shown to a user who may not sign in. */
    public const string INACTIVE_MESSAGE = 'Your account is not active. Please contact support.';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::User->value,
        'is_active' => true,
        'photo' => null,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordLink($token));
    }

    /**
     * @return HasMany<SupportTicket, $this>
     */
    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return BelongsToMany<Channel, $this>
     */
    public function favoriteChannels(): BelongsToMany
    {
        return $this->belongsToMany(Channel::class, 'favorite_channels');
    }

    public function photoUrl(): ?string
    {
        return $this->photo === null ? null : Storage::disk('public')->url($this->photo);
    }

    /**
     * Match the beginning of the name, email or phone, which lets the database use their indexes.
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $escape = fn (string $value): string => preg_replace('/[!%_]/', '!$0', $value).'%';

        $query->where(function (Builder $query) use ($term, $escape): void {
            $query->whereRaw("name like ? escape '!'", [$escape($term)])
                ->orWhereRaw("email like ? escape '!'", [$escape($term)])
                ->orWhereRaw("phone like ? escape '!'", [$escape(PhoneNumber::normalize($term))]);
        });
    }
}
