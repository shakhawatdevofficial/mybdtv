<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * The address of a playlist or a piece of video as the browser gets to see it: encrypted, for one viewer and one
 * channel, and only for some hours.
 *
 * The same address always gives the same token, so the player does not load its key again with every playlist.
 */
final readonly class StreamToken
{
    private const string CIPHER = 'aes-256-ctr';

    private const int SIGNATURE_LENGTH = 16;

    private const int PERIOD_HOURS = 12;

    private function __construct(
        public int $userId,
        public int $channelId,
        public int $expiresAt,
        public bool $isPlaylist,
        public string $url,
    ) {}

    /**
     * Works for at least one period and at most two.
     */
    public static function forChannel(Channel $channel, User $viewer): self
    {
        $period = self::PERIOD_HOURS * 3600;

        return new self($viewer->id, $channel->id, (intdiv(CarbonImmutable::now()->getTimestamp(), $period) + 2) * $period, true, $channel->stream_url);
    }

    /**
     * Get the token of something that a playlist of this channel points to.
     */
    public function withUrl(string $url, bool $isPlaylist): self
    {
        return new self($this->userId, $this->channelId, $this->expiresAt, $isPlaylist, $url);
    }

    public function toUrl(): string
    {
        return route('user.stream', ['t' => $this->encode()], absolute: false);
    }

    public function belongsTo(User $viewer): bool
    {
        return $this->userId === $viewer->id && $this->expiresAt > CarbonImmutable::now()->getTimestamp();
    }

    /**
     * Read a token, or return null when this application did not make it.
     */
    public static function decode(string $token): ?self
    {
        $bytes = base64_decode(strtr($token, '-_', '+/'), true);

        if ($bytes === false || strlen($bytes) <= self::SIGNATURE_LENGTH) {
            return null;
        }

        $signature = substr($bytes, 0, self::SIGNATURE_LENGTH);
        $content = openssl_decrypt(substr($bytes, self::SIGNATURE_LENGTH), self::CIPHER, self::key('encrypt'), OPENSSL_RAW_DATA, $signature);

        if ($content === false || ! hash_equals(self::sign($content), $signature)) {
            return null;
        }

        [$userId, $channelId, $expiresAt, $isPlaylist, $url] = explode('|', $content, 5);

        return new self((int) $userId, (int) $channelId, (int) $expiresAt, $isPlaylist === '1', $url);
    }

    private function encode(): string
    {
        $content = implode('|', [$this->userId, $this->channelId, $this->expiresAt, (int) $this->isPlaylist, $this->url]);
        $signature = self::sign($content);
        $encrypted = openssl_encrypt($content, self::CIPHER, self::key('encrypt'), OPENSSL_RAW_DATA, $signature);

        return rtrim(strtr(base64_encode($signature.$encrypted), '+/', '-_'), '=');
    }

    private static function sign(string $content): string
    {
        return substr(hash_hmac('sha256', $content, self::key('sign'), true), 0, self::SIGNATURE_LENGTH);
    }

    private static function key(string $purpose): string
    {
        return hash_hkdf('sha256', config('app.key'), 32, "stream-token-{$purpose}");
    }
}
