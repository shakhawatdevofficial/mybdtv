<?php

namespace App\Actions;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\SupportImage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\WebpImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class PostSupportMessage
{
    /** Tall enough for long screenshots of a phone. */
    private const int MAX_WIDTH = 1600;

    private const int MAX_HEIGHT = 4000;

    public function __construct(private AnnounceTicketUpdate $announceTicketUpdate) {}

    /**
     * Add a message to a ticket, which may be a new one, and tell the other side about it.
     *
     * @param  list<UploadedFile>  $images
     */
    public function handle(SupportTicket $ticket, User $sender, string $body, array $images = []): void
    {
        $isNew = ! $ticket->exists;
        $isFromSupport = $sender->role === UserRole::Admin;
        $pictures = array_map(fn (UploadedFile $image): WebpImage => WebpImage::fromUpload($image, 'images')->fit(self::MAX_WIDTH, self::MAX_HEIGHT), $images);
        $paths = collect();

        try {
            foreach ($pictures as $picture) {
                $paths->push($picture->store(SupportImage::DIRECTORY, SupportImage::DISK));
            }

            DB::transaction(function () use ($ticket, $sender, $body, $isFromSupport, $paths): void {
                $ticket->status = $isFromSupport ? TicketStatus::Answered : TicketStatus::Open;
                $ticket->last_message_at = now();
                $ticket->save();

                $ticket->messages()
                    ->create(['user_id' => $sender->id, 'is_from_support' => $isFromSupport, 'body' => $body])
                    ->images()
                    ->createMany($paths->map(fn (string $path): array => ['path' => $path]));
            });
        } catch (Throwable $exception) {
            SupportImage::deleteFiles($paths);

            throw $exception;
        }

        $isFromSupport
            ? $this->announceTicketUpdate->answered($ticket, $body)
            : $this->announceTicketUpdate->waitsForSupport($ticket, $sender, $body, $isNew);
    }
}
