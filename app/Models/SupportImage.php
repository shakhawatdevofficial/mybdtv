<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * A screenshot in a message. It can show private details, so it is kept on the private disk.
 */
#[Fillable(['path'])]
class SupportImage extends Model
{
    public const string DISK = 'local';

    public const string DIRECTORY = 'support-images';

    /**
     * @return BelongsTo<SupportMessage, $this>
     */
    public function message(): BelongsTo
    {
        return $this->belongsTo(SupportMessage::class, 'support_message_id');
    }

    /**
     * Get the files of all tickets that match, to delete them once the tickets are gone.
     *
     * @param  array<string, int>  $ticket  Column values of the tickets.
     * @return Collection<int, string>
     */
    public static function pathsOf(array $ticket): Collection
    {
        return self::query()->whereHas('message.ticket', fn (Builder $query) => $query->where($ticket))->pluck('path');
    }

    /**
     * @param  Collection<int, string>  $paths
     */
    public static function deleteFiles(Collection $paths): void
    {
        Storage::disk(self::DISK)->delete($paths->all());
    }
}
