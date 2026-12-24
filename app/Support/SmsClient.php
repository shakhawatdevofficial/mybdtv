<?php

namespace App\Support;

use App\Models\SmsSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sends SMS through GenNet's Push SMS API v3 with the account saved in the admin panel. All code that sends SMS
 * must go through this class, so that credentials only ever come from the database.
 */
class SmsClient
{
    public function __construct(private readonly SmsSetting $setting) {}

    /**
     * Get the client for messages to customers, which only works while SMS is switched on.
     */
    public static function forCustomers(): self
    {
        $setting = SmsSetting::current();

        if ($setting === null || ! $setting->is_active) {
            throw new RuntimeException('SMS is not available right now.');
        }

        return new self($setting);
    }

    /**
     * Send one SMS and get GenNet's reference ID, which can be used to follow its delivery.
     *
     * @param  string  $phone  An 11-digit number such as 01712345678.
     *
     * @throws RuntimeException with a message that is safe to show to an admin.
     */
    public function send(string $phone, string $message): string
    {
        $answer = $this->request('POST', 'send-sms', [
            'sid' => $this->setting->sid,
            'msisdn' => '88'.$phone,
            'sms' => $message,
            'csms_id' => Str::upper(Str::random(20)),
        ]);
        $sms = $answer['smsinfo'][0] ?? [];

        if (($sms['sms_status'] ?? null) !== 'SUCCESS') {
            $this->refuse($sms['status_message'] ?? null);
        }

        return (string) ($sms['reference_id'] ?? '');
    }

    /**
     * Get how many SMS are left for the saved sender ID.
     *
     * @throws RuntimeException with a message that is safe to show to an admin.
     */
    public function balance(): float
    {
        $answer = $this->request('GET', 'balance');

        $senders = $answer['smsinfo']['balance_info'] ?? [];

        foreach ($senders as $sender) {
            if (Str::lower((string) ($sender['sender_id'] ?? '')) === Str::lower($this->setting->sid)) {
                return (float) ($sender['sms_balance'] ?? 0);
            }
        }

        $available = implode(', ', array_filter(array_column($senders, 'sender_id')));

        throw new RuntimeException("GenNet accepted the token, but this account has no sender ID called \"{$this->setting->sid}\". "
            .($available === '' ? 'Ask GenNet for your sender ID.' : "Use this instead: {$available}."));
    }

    /**
     * The token always goes in the body, because addresses end up in server logs.
     *
     * @param  array<string, string>  $details
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $details = []): array
    {
        try {
            $response = Http::baseUrl($this->setting->base_url.'/api/v3')
                ->withoutRedirecting()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->send($method, $path, ['json' => ['api_token' => $this->setting->api_token, ...$details]]);
        } catch (ConnectionException) {
            throw new RuntimeException('GenNet did not answer. Check the API address and try again.');
        }

        $answer = $response->json();

        if (! is_array($answer)) {
            throw new RuntimeException("This address did not answer like GenNet's SMS API (HTTP {$response->status()}). Check the API address.");
        }

        if (($answer['status'] ?? null) !== 'SUCCESS' || (int) ($answer['status_code'] ?? 0) !== 200) {
            $this->refuse($answer['error_message'] ?? null, $answer['status_code'] ?? $response->status());
        }

        return $answer;
    }

    private function refuse(mixed $reason, int|string|null $code = null): never
    {
        throw new RuntimeException('GenNet refused the request'
            .($code === null ? '' : " (code {$code})")
            .(is_string($reason) && $reason !== '' ? ': '.Str::limit($reason, 200) : '.'));
    }
}
