<?php

namespace App\Actions;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPublished;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeliverAnnouncement
{
    private const int CHUNK_SIZE = 1000;

    /**
     * Insert the notifications in bulk, because notifying users one by one is too slow for large audiences.
     */
    public function handle(Announcement $announcement): void
    {
        $notifiableType = (new User)->getMorphClass();
        $data = json_encode((new AnnouncementPublished($announcement))->toArray(new User), JSON_THROW_ON_ERROR);
        $sentAt = $announcement->created_at;

        $announcement->recipients()->toBase()->select('id')->chunkById(
            self::CHUNK_SIZE,
            fn (Collection $users) => DB::table('notifications')->insert(
                $users->map(fn (object $user): array => [
                    'id' => (string) Str::uuid7(),
                    'type' => AnnouncementPublished::class,
                    'notifiable_type' => $notifiableType,
                    'notifiable_id' => $user->id,
                    'data' => $data,
                    'announcement_id' => $announcement->id,
                    'created_at' => $sentAt,
                    'updated_at' => $sentAt,
                ])->all(),
            ),
        );
    }
}
