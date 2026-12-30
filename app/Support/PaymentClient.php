<?php

namespace App\Support;

use App\Enums\PaymentStatus;
use App\Models\Payment;
use RuntimeException;

/**
 * What every payment gateway can do. All messages of the exceptions are safe to show to an admin.
 */
interface PaymentClient
{
    /**
     * Open a payment and get the page where the customer pays. The gateway may give the payment another transaction ID.
     *
     * @return array{url: string, transaction_id: string}
     *
     * @throws RuntimeException
     */
    public function startPayment(Payment $payment): array;

    /**
     * Ask what happened to a payment. Anything that is not clearly finished is still pending.
     *
     * @return array{status: PaymentStatus, transaction_id: string, amount: string, number: string|null, method: string|null}
     *
     * @throws RuntimeException
     */
    public function checkPayment(Payment $payment): array;

    /**
     * Check that the saved account can take payments.
     *
     * @throws RuntimeException
     */
    public function verifyAccount(): void;
}
