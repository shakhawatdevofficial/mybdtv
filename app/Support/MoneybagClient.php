<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\MoneybagSetting;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Talks to Moneybag with the account saved in the admin panel.
 *
 * Moneybag gives a payment its own number only once the customer pays, so a payment can be checked after that number
 * arrived with the customer or with a notification.
 */
class MoneybagClient implements PaymentClient
{
    /** Moneybag often needs 20 seconds to answer, while a web server gives up on a page after 60. */
    private const int TIMEOUT_SECONDS = 50;

    public function __construct(private readonly MoneybagSetting $setting) {}

    public function startPayment(Payment $payment): array
    {
        $order = $payment->order;
        $returnUrl = fn (?string $outcome = null): string => route('payments.return', array_filter([$order, $outcome]));

        $response = $this->send('post', 'payments/checkout', [
            'order_id' => $payment->transaction_id,
            'order_amount' => number_format($payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'order_description' => "Order {$order->number}",
            'success_url' => $returnUrl(),
            'fail_url' => $returnUrl('failed'),
            'cancel_url' => $returnUrl('cancelled'),
            'ipn_url' => route('payments.notify', $order),
            'customer' => [
                'name' => Str::limit($order->customer_name, 100, ''),
                'email' => $order->customer_email,
                'phone' => $order->customer_phone,
            ],
        ]);
        $url = $response->successful() ? $response->json('data.checkout_url') : null;

        if (! is_string($url)) {
            throw new RuntimeException($this->problem($response));
        }

        if (preg_match('~\Ahttps://([a-z0-9-]+\.)*moneybag\.com\.bd(/|\?|\z)~i', $url) !== 1) {
            throw new RuntimeException('Moneybag returned a payment page that is not on moneybag.com.bd.');
        }

        return ['url' => $url, 'transaction_id' => $payment->transaction_id];
    }

    public function checkPayment(Payment $payment): array
    {
        $result = ['status' => PaymentStatus::Pending, 'transaction_id' => '', 'amount' => '', 'number' => null, 'method' => null];

        if ($payment->gateway_number === null) {
            return $result;
        }

        $response = $this->send('get', 'payments/verify/'.rawurlencode($payment->gateway_number));

        if ($response->notFound()) {
            return $result;
        }

        $data = $response->json('data');

        if (! $response->successful() || ! is_array($data)) {
            throw new RuntimeException($this->problem($response));
        }

        $isTaka = $this->text($data['currency'] ?? null) === 'BDT';

        return [
            'status' => match (Str::upper($this->text($data['status'] ?? null) ?? '')) {
                'SUCCESS', 'COMPLETED' => $isTaka && ($data['verified'] ?? null) === true ? PaymentStatus::Paid : PaymentStatus::Pending,
                'FAILED' => PaymentStatus::Failed,
                'CANCELLED', 'CANCELED' => PaymentStatus::Cancelled,
                default => PaymentStatus::Pending,
            },
            'transaction_id' => $this->text($data['order_id'] ?? null) ?? '',
            'amount' => $this->text($data['amount'] ?? null) ?? '',
            'number' => $payment->gateway_number,
            'method' => $this->text($data['payment_method'] ?? null, 50),
        ];
    }

    /**
     * Ask about a payment that does not exist: only an accepted key gets an answer about the payment itself.
     */
    public function verifyAccount(): void
    {
        $response = $this->send('get', 'payments/verify/MBTEST'.random_int(100000, 999999));

        if (in_array($response->status(), [401, 403, 429], true) || $response->serverError()) {
            throw new RuntimeException($this->problem($response));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function send(string $method, string $path, array $data = []): Response
    {
        try {
            return Http::baseUrl($this->setting->base_url)
                ->withHeader('X-Merchant-API-Key', $this->setting->api_key)
                ->withoutRedirecting()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(self::TIMEOUT_SECONDS)
                ->{$method}($path, $data);
        } catch (ConnectionException) {
            throw new RuntimeException('Moneybag did not answer. Its server may be down. Check the base URL and try again later.');
        }
    }

    private function problem(Response $response): string
    {
        if ($response->serverError()) {
            return "The Moneybag server has a problem (HTTP {$response->status()}). Try again later.";
        }

        // Wrong fields are listed one by one, other problems come as a message.
        $reason = $this->text($response->json('detail.0.msg'), 150) ?? $this->text($response->json('message'), 200);
        $field = $response->json('detail.0.loc');
        $field = is_array($field) && is_string(end($field)) ? end($field).': ' : '';

        return "Moneybag refused the request (HTTP {$response->status()})".($reason === null ? '.' : ": {$field}{$reason}");
    }

    private function text(mixed $value, int $limit = 100): ?string
    {
        return is_scalar($value) && (string) $value !== '' ? Str::limit((string) $value, $limit, '') : null;
    }
}
