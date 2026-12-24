<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Carries the outcome of the last test email from the queue worker back to the mail settings page.
 */
class MailTestResult
{
    private const string CACHE_KEY = 'mail.last-test';

    private const int REMEMBER_SECONDS = 600;

    /**
     * @param  'queued'|'sent'|'failed'  $status
     */
    public function put(string $status, string $recipient, ?string $reason = null): void
    {
        Cache::put(self::CACHE_KEY, ['status' => $status, 'recipient' => $recipient, 'reason' => $reason], self::REMEMBER_SECONDS);
    }

    /**
     * @return array{status: string, recipient: string, reason: ?string}|null
     */
    public function get(): ?array
    {
        return Cache::get(self::CACHE_KEY);
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
