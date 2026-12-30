<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The receipt of a paid order. It keeps plain values, so that it shows what was true when the order was paid.
 */
class OrderPaidMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    /** @var array{heading: string, intro: string, rows: array<string, string>, url: string} */
    private array $details;

    public function __construct(Order $order, bool $isForAdmin)
    {
        $taka = fn (int $amount): string => '৳'.number_format($amount);

        $this->details = [
            'heading' => $isForAdmin ? "New order {$order->number}" : 'Thank you for your order',
            'intro' => $isForAdmin ? 'A customer has bought a package.' : 'Your subscription is ready. These are the details of your order.',
            'rows' => array_filter([
                'Order' => $order->number,
                'Customer' => $isForAdmin ? "{$order->customer_name}, {$order->customer_phone}" : null,
                'Package' => $order->package_name,
                'Price' => $taka($order->subtotal),
                'Discount' => $order->discount > 0 ? "{$taka($order->discount)} ({$order->coupon_code})" : null,
                'Total paid' => $taka($order->total),
                'Payment' => $order->payment === null ? null : implode(', ', array_filter([$order->payment->method, $order->payment->gateway_number ?? $order->payment->transaction_id])),
                'Paid on' => $order->paid_at->format('d M Y, h:i A'),
                'Starts' => $order->subscription?->starts_at->format('d M Y'),
                'Ends' => $order->subscription?->ends_at->format('d M Y'),
            ]),
            'url' => route($isForAdmin ? 'admin.orders.show' : 'user.orders.show', $order),
        ];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->details['heading']}: {$this->details['rows']['Package']}");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.order-paid-text', markdown: 'mail.order-paid', with: $this->details);
    }
}
