<?php

namespace App\Http\Controllers\Support;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\SupportImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketImageController extends Controller
{
    /**
     * Only the owner of the ticket and admins may see a screenshot. Others are not told that it exists.
     */
    public function __invoke(Request $request, SupportImage $image): StreamedResponse
    {
        $image->load('message.ticket');
        $disk = Storage::disk(SupportImage::DISK);

        abort_unless($request->user()->role === UserRole::Admin || $image->message->ticket->user_id === $request->user()->id, 404);
        abort_unless($disk->exists($image->path), 404);

        return $disk->response($image->path, headers: ['Content-Type' => 'image/webp']);
    }
}
