<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\DgepaySetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Talks to Dgepay with the account saved in the admin panel. All payment code must go through this class,
 * so that credentials only ever come from the database.
 */
class DgepayClient
{
    private const string PAID = '3';

    private const string CANCELLED = '8';

    private const string CIPHER = 'AES-128-ECB';

    private ?string $token = null;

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
     * Get the client for asking about payments that have already started, which also works while the gateway is off.
     */
    public static function forChecks(): self
    {
        return new self(DgepaySetting::current() ?? throw new RuntimeException('The Dgepay settings are not saved.'));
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
            $response = $this->request()
                ->withBasicAuth(...array_values($credentials))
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

    /**
     * Open a payment and get the page where the customer pays. Dgepay may give the payment another transaction ID.
     *
     * @return array{url: string, transaction_id: string}
     *
     * @throws RuntimeException with a message that is safe to show to an admin.
     */
    public function initiatePayment(string $transactionId, int $amount, string $returnUrl, string $orderNumber, string $customerPhone): array
    {
        $data = $this->send('initiate_payment', [
            'amount' => (float) $amount,
            'customer_token' => null,
            'note' => "Order {$orderNumber}",
            'payee_information' => null,
            'payment_method' => null,
            'redirect_url' => $returnUrl,
            'unique_txn_id' => $transactionId,
            // Dgepay refuses the signature when this is null.
            'meta_data' => ['custom_field_1' => $orderNumber],
            'unique_user_reference' => $customerPhone,
        ]);

        $url = $data['webview_url'] ?? null;

        if (! is_string($url) || preg_match('~\Ahttps://([a-z0-9-]+\.)*dgepay\.net(/|\z)~i', $url) !== 1) {
            throw new RuntimeException('Dgepay did not return a payment page.');
        }

        return ['url' => $url, 'transaction_id' => $this->text($data['unique_txn_id'] ?? null, 60) ?? $transactionId];
    }

    /**
     * Ask what happened to a payment. Anything that is not clearly paid or cancelled is still pending.
     *
     * @return array{status: PaymentStatus, transaction_id: string, amount: string, number: string|null, method: string|null}
     *
     * @throws RuntimeException with a message that is safe to show to an admin.
     */
    public function checkTransaction(string $transactionId): array
    {
        $data = $this->send('check_transaction_status', ['unique_txn_id' => $transactionId]);

        return [
            'status' => match ($this->text($data['status_code'] ?? null)) {
                self::PAID => PaymentStatus::Paid,
                self::CANCELLED => PaymentStatus::Cancelled,
                default => PaymentStatus::Pending,
            },
            'transaction_id' => $this->text($data['unique_txn_id'] ?? null) ?? '',
            'amount' => $this->text($data['amount'] ?? null) ?? '',
            'number' => $this->text($data['txn_number'] ?? null),
            'method' => $this->text($data['payment_method'] ?? null, 50),
        ];
    }

    /**
     * Every request is signed with the API key and encrypted with the client secret.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function send(string $action, array $payload): array
    {
        $this->token ??= $this->authenticate();
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        try {
            $response = $this->request()
                ->withToken($this->token)
                ->withHeader('Signature', $this->sign($payload))
                ->withBody((string) openssl_encrypt($json, self::CIPHER, $this->setting->client_secret))
                ->post("payment_gateway/{$action}");
        } catch (ConnectionException) {
            throw new RuntimeException('Dgepay could not be reached.');
        }

        $answer = $this->read($response->body());
        $data = $answer['data'] ?? $answer;

        if (! $response->successful() || ! is_array($data)) {
            $reason = $answer['error'] ?? $answer['message'] ?? null;
            $reason = $this->text(is_array($reason) ? reset($reason) : $reason, 200);

            throw new RuntimeException("Dgepay refused the request (HTTP {$response->status()})".($reason === null ? '.' : ": {$reason}"));
        }

        return $data;
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl($this->setting->base_url)->withoutRedirecting()->acceptJson()->connectTimeout(5)->timeout(15);
    }

    /**
     * Read an answer, of which the whole or only the data may be encrypted.
     *
     * @return array<string, mixed>
     */
    private function read(string $body): array
    {
        $answer = json_decode($body, true);
        $answer = is_array($answer) ? $answer : $this->decrypt(trim($body, " \n\r\t\""));

        if (is_string($answer['data'] ?? null)) {
            $data = $this->decrypt($answer['data']);
            $answer = is_array($data['data'] ?? null) ? $data : [...$answer, 'data' => $data];
        }

        return $answer;
    }

    /**
     * @return array<string, mixed>
     */
    private function decrypt(string $text): array
    {
        $json = openssl_decrypt($text, self::CIPHER, $this->setting->client_secret);
        $data = $json === false ? null : json_decode($json, true);

        return is_array($data) ? $data : [];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function sign(array $payload): string
    {
        $text = str_replace(['{', '}', '"', ':', ' ', ','], '', $this->flatten($payload));

        return base64_encode(hash_hmac('sha256', $text, $this->setting->api_key, true));
    }

    /**
     * Write the keys and values one after another, sorted by key. Numbers get one decimal.
     *
     * @param  array<string, mixed>  $payload
     */
    private function flatten(array $payload): string
    {
        ksort($payload);
        $text = '';

        foreach ($payload as $key => $value) {
            $text .= $key.match (true) {
                is_array($value) => $this->flatten($value),
                $value === null => 'null',
                is_int($value), is_float($value) => number_format($value, 1, '.', ''),
                default => $value,
            };
        }

        return $text;
    }

    private function text(mixed $value, int $limit = 100): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? Str::limit((string) $value, $limit, '') : null;
    }
}
