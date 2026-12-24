<?php

namespace App\Support;

use App\Models\DgepaySetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Talks to Dgepay with the account saved in the admin panel. All payment code must go through this class,
 * so that credentials only ever come from the database.
 */
class DgepayClient
{
    public function __construct(private readonly DgepaySetting $setting) {}

    /**
     * Get the client for taking payments, which only works while the gateway is switched on.
     */
    public static function forPayments(): self
    {
        $setting = DgepaySetting::current();

        if ($setting === null || ! $setting->is_active) {
            throw new RuntimeException('Online payment is not available right now.');
        }

        return new self($setting);
    }

    /**
     * Sign in and get the token that every other request needs.
     *
     * @throws RuntimeException with a message that is safe to show to an admin.
     */
    public function authenticate(): string
    {
        $credentials = ['client_id' => $this->setting->client_id, 'client_secret' => $this->setting->client_secret];

        try {
            $response = Http::baseUrl($this->setting->base_url)
                ->withBasicAuth(...array_values($credentials))
                ->withoutRedirecting()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('payment_gateway/authenticate', $credentials);
        } catch (ConnectionException) {
            throw new RuntimeException('Dgepay could not be reached. Check the base URL and try again.');
        }

        $token = $response->json('data.access_token');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            $reason = $response->json('message');

            throw new RuntimeException(
                "Dgepay refused the sign-in (HTTP {$response->status()})".(is_string($reason) && $reason !== '' ? ': '.Str::limit($reason, 200) : '.'),
            );
        }

        return $token;
    }
}
