<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Support\PhoneNumber;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * The role and photo are deliberately not fillable, so request data can never set them.
 */
#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::User->value,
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
        ];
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
