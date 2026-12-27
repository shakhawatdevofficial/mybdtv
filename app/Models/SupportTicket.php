<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Database\Factories\SupportTicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A problem reported by a reseller, an ISP or a user. The conversation is in its messages.
 */
#[Fillable(['subject'])]
class SupportTicket extends Model
{
    /** @use HasFactory<SupportTicketFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => TicketStatus::Open->value,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'last_message_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<SupportMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class);
    }

    public function isClosed(): bool
    {
        return $this->status === TicketStatus::Closed;
    }

    /**
     * Match the ticket number, a part of the subject, or the beginning of the owner's name, email or phone.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->where(function (Builder $query) use ($term): void {
            $query->whereRaw("subject like ? escape '!'", ['%'.preg_replace('/[!%_]/', '!$0', $term).'%'])
                ->orWhereHas('user', fn (Builder $query) => $query->search($term))
                ->when(
                    preg_match('/\A#?(\d{1,18})\z/', $term, $number) === 1,
                    fn (Builder $query) => $query->orWhere('id', (int) $number[1]),
                );
        });
    }

    /**
     * Put tickets that wait for an answer first.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function mostUrgent(Builder $query): void
    {
        $query->orderByRaw('case status when ? then 0 when ? then 1 when ? then 2 else 3 end', [
            TicketStatus::Open->value,
            TicketStatus::Processing->value,
            TicketStatus::Answered->value,
        ])->latest('last_message_at')->latest('id');
    }
}
