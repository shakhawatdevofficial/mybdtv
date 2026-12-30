<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use App\Support\ChannelAccess;
use App\Support\StreamPlaylist;
use App\Support\StreamSource;
use App\Support\StreamToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passes a channel on to its viewer, so the browser never learns where the channel comes from.
 */
class StreamController extends Controller
{
    private const int MAX_PLAYLIST_BYTES = 3 * 1024 * 1024;

    private const int CHUNK_BYTES = 64 * 1024;

    private const int MAX_SECONDS = 180;

    public function __invoke(Request $request): Response
    {
        // Keeps the session from remembering this as the last page.
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');

        $token = StreamToken::decode($request->string('t')->toString());
        abort_unless($token?->belongsTo($request->user()) ?? false, Response::HTTP_FORBIDDEN);

        $channel = Channel::query()->visible()->findOrFail($token->channelId);
        abort_unless(ChannelAccess::of($request->user())->allows($channel), Response::HTTP_FORBIDDEN);

        return $token->isPlaylist ? $this->playlist($token) : $this->media($request, $token);
    }

    private function playlist(StreamToken $token): Response
    {
        $source = StreamSource::open($token->url);
        abort_if($source === null, Response::HTTP_BAD_GATEWAY);

        $body = $source->response->toPsrResponse()->getBody();
        $content = '';

        while (! $body->eof() && strlen($content) <= self::MAX_PLAYLIST_BYTES) {
            $chunk = $body->read(self::CHUNK_BYTES);

            // A server that stops halfway gives nothing until the timeout.
            if ($chunk === '' || ! StreamPlaylist::isPlaylist($content.$chunk)) {
                break;
            }

            $content .= $chunk;
        }

        $body->close();
        abort_unless(StreamPlaylist::isPlaylist($content) && strlen($content) <= self::MAX_PLAYLIST_BYTES, Response::HTTP_BAD_GATEWAY);

        return response(new StreamPlaylist($content, $source->address, $token)->withOwnUrls(), headers: ['Content-Type' => 'application/vnd.apple.mpegurl']);
    }

    private function media(Request $request, StreamToken $token): Response
    {
        $range = $request->header('Range');
        $source = StreamSource::open($token->url, $range !== null && preg_match('/^bytes=\d*-\d*$/', $range) === 1 ? $range : null);
        abort_if($source === null, Response::HTTP_BAD_GATEWAY);

        $response = $source->response;
        $type = Str::lower($response->header('Content-Type'));

        return response()->stream(
            function () use ($response): void {
                set_time_limit(self::MAX_SECONDS);
                $body = $response->toPsrResponse()->getBody();

                while (! $body->eof() && ($chunk = $body->read(self::CHUNK_BYTES)) !== '') {
                    echo $chunk;

                    if (ob_get_level() > 0) {
                        ob_flush();
                    }

                    flush();
                }

                $body->close();
            },
            $response->status(),
            array_filter([
                // Never a page or a script of someone else under our own address.
                'Content-Type' => preg_match('#^(video|audio)/[\w.+-]+#', $type, $match) === 1 ? $match[0] : 'application/octet-stream',
                'Content-Length' => $response->header('Content-Length'),
                'Content-Range' => $response->header('Content-Range'),
                'X-Accel-Buffering' => 'no',
            ]),
        );
    }
}
