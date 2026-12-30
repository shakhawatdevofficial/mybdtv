<?php

namespace App\Support;

use GuzzleHttp\Psr7\Exception\MalformedUriException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;

/**
 * An HLS playlist from a channel, with every address in it replaced by one of ours.
 */
final readonly class StreamPlaylist
{
    /**
     * Everything else is left out: a comment or an advertisement tag could give the source away.
     */
    private const array KNOWN_TAGS = [
        '#EXTM3U', '#EXT-X-VERSION', '#EXT-X-TARGETDURATION', '#EXT-X-MEDIA-SEQUENCE', '#EXT-X-DISCONTINUITY-SEQUENCE',
        '#EXT-X-PLAYLIST-TYPE', '#EXT-X-ENDLIST', '#EXT-X-INDEPENDENT-SEGMENTS', '#EXT-X-START', '#EXTINF', '#EXT-X-BYTERANGE',
        '#EXT-X-DISCONTINUITY', '#EXT-X-PROGRAM-DATE-TIME', '#EXT-X-GAP', '#EXT-X-KEY', '#EXT-X-MAP', '#EXT-X-STREAM-INF',
        '#EXT-X-MEDIA', '#EXT-X-SESSION-KEY',
    ];

    public function __construct(private string $content, private string $address, private StreamToken $token) {}

    public static function isPlaylist(string $content): bool
    {
        return str_starts_with(ltrim($content, "\u{FEFF} \r\n"), '#EXTM3U');
    }

    public function withOwnUrls(): string
    {
        $lines = [];
        $isVariant = false;

        foreach (preg_split('/\R/', ltrim($this->content, "\u{FEFF}")) as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            if (! str_starts_with($line, '#')) {
                $lines[] = $this->ownUrl($line, $isVariant);
                $isVariant = false;

                continue;
            }

            $tag = strtok($line, ':');

            if (in_array($tag, self::KNOWN_TAGS, true)) {
                $isVariant = $isVariant || $tag === '#EXT-X-STREAM-INF';
                $lines[] = $this->tag($tag, $line);
            }
        }

        return implode("\n", $lines)."\n";
    }

    private function tag(string $tag, string $line): string
    {
        // The title after the length is free text.
        if ($tag === '#EXTINF') {
            return strtok($line, ',').',';
        }

        return preg_replace_callback(
            '/(?<=[:,])URI="([^"]*)"/',
            fn (array $match): string => 'URI="'.$this->ownUrl($match[1], $tag === '#EXT-X-MEDIA').'"',
            $line,
        );
    }

    private function ownUrl(string $address, bool $isPlaylist): string
    {
        // A key may be written in the playlist itself.
        if (str_starts_with($address, 'data:')) {
            return $address;
        }

        try {
            $url = (string) UriResolver::resolve(new Uri($this->address), new Uri($address));
        } catch (MalformedUriException) {
            $url = '';
        }

        return $this->token->withUrl($url, $isPlaylist)->toUrl();
    }
}
