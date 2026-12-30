<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\DgepaySetting;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Talks to Dgepay with the account saved in the admin panel. All payment code must go through this class,
 * so that credentials only ever come from the database.
 */
class DgepayClient implements PaymentClient
{
    private const string PAID = '3';

    private const string FAILED = '4';

    private const string CANCELLED = '8';

    private const string CIPHER = 'AES-128-ECB';

    private ?string $token = null;

    public function __construct(private readonly DgepaySetting $setting) {}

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
            $answer = $response->json();
            $reason = is_array($answer) && $answer !== [] ? $this->problem($answer) : null;

            throw new RuntimeException(
                "Dgepay refused the sign-in (HTTP {$response->status()})".($reason === null ? '.' : ": {$reason}"),
            );
        }

        return $token;
    }

    /**
     * Sign in and check that the merchant account can be used, which a sign-in alone does not tell. It asks about a
     * payment that does not exist, so only problems with the account itself count.
     *
     * @throws RuntimeException with a message that is safe to show to an admin.
     */
    public function verifyAccount(): void
    {
        $this->token = $this->authenticate();

        try {
            $problem = $this->problem($this->send('check_transaction_status', ['unique_txn_id' => 'MBTEST'.random_int(100000, 999999)]));
        } catch (RuntimeException $exception) {
            $problem = $exception->getMessage();
        }

        if ($problem !== null && preg_match('/merchant|signature|empty answer|reached/i', $problem) === 1) {
            throw new RuntimeException("Dgepay accepted the sign-in, but cannot confirm payments for this account yet: {$problem}. Until Dgepay fixes this, approve paid orders by hand on their order page.");
        }
    }

    public function startPayment(Payment $payment): array
    {
        $order = $payment->order;
        $data = $this->send('initiate_payment', [
            'amount' => (float) $payment->amount,
            'customer_token' => null,
            'note' => "Order {$order->number}",
            'payee_information' => null,
            'payment_method' => null,
            'redirect_url' => route('payments.return', $order),
            'unique_txn_id' => $payment->transaction_id,
            // Dgepay refuses the signature when this is null.
            'meta_data' => ['custom_field_1' => $order->number],
            'unique_user_reference' => $order->customer_phone,
        ]);

        $url = $data['webview_url'] ?? null;

        if (! is_string($url) || preg_match('~\Ahttps://([a-z0-9-]+\.)*dgepay\.net(/|\z)~i', $url) !== 1) {
            throw new RuntimeException('Dgepay did not return a payment page: '.($this->problem($data) ?? 'the address is missing or not on dgepay.net.'));
        }

        return ['url' => $url, 'transaction_id' => $this->text($data['unique_txn_id'] ?? null, 60) ?? $payment->transaction_id];
    }

    public function checkPayment(Payment $payment): array
    {
        $data = $this->send('check_transaction_status', ['unique_txn_id' => $payment->transaction_id]);

        return [
            'status' => $this->status($data),
            'transaction_id' => $this->text($data['unique_txn_id'] ?? null) ?? '',
            'amount' => $this->text($data['amount'] ?? null) ?? '',
            'number' => $this->text($data['txn_number'] ?? null),
            'method' => $this->text($data['payment_method'] ?? null, 50),
        ];
    }

    /**
     * Read what Dgepay sent along with the returning customer. The encryption does not prove who wrote it, so this may
     * end a payment, but it never proves that one was made.
     */
    public function readReturn(Payment $payment, string $text): ?PaymentStatus
    {
        // The address turns a plus into a space.
        $data = $this->decrypt(str_replace(' ', '+', $text));

        return ($data['unique_txn_id'] ?? null) === $payment->transaction_id ? $this->status($data) : null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function status(array $data): PaymentStatus
    {
        return match ($this->text($data['status_code'] ?? null)) {
            self::PAID => PaymentStatus::Paid,
            self::FAILED => PaymentStatus::Failed,
            self::CANCELLED => PaymentStatus::Cancelled,
            default => PaymentStatus::Pending,
        };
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
            $reason = $answer === [] ? null : $this->problem($answer);

            throw new RuntimeException("Dgepay refused the request (HTTP {$response->status()})".($reason === null ? '.' : ": {$reason}"));
        }

        return $data;
    }

    /**
     * Get the reason when Dgepay reports a problem in an answer that looks successful.
     *
     * @param  array<string, mixed>  $data
     */
    private function problem(array $data): ?string
    {
        if ($data === []) {
            return 'Dgepay sent an empty answer. Check the client API key, and ask Dgepay whether the account is set up for API payments';
        }

        $reason = $data['error'] ?? $data['message'] ?? null;

        return $this->text(is_array($reason) ? reset($reason) : $reason, 200);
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
