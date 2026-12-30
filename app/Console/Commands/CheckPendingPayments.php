<?php

namespace App\Console\Commands;

use App\Actions\SettlePayment;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use RuntimeException;

#[Signature('app:check-payments')]
#[Description('Ask the payment gateway about payments whose customer never came back')]
class CheckPendingPayments extends Command
{
    /** Customers normally come back by themselves, so new payments are left alone. */
    private const int FIRST_CHECK_MINUTES = 3;

    private const int GIVE_UP_HOURS = 24;

    private const int PER_RUN = 50;

    public function handle(SettlePayment $settlePayment): int
    {
        Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->where('created_at', '<=', now()->subMinutes(self::FIRST_CHECK_MINUTES))
            ->oldest('updated_at')
            ->limit(self::PER_RUN)
            ->get()
            ->each(function (Payment $payment) use ($settlePayment): void {
                try {
                    $settlePayment->handle($payment);
                    $payment->touch();
                } catch (RuntimeException $exception) {
                    report($exception);

                    return;
                }

                // A note means that an admin still has to look at the payment.
                if ($payment->note === null && $payment->created_at->lte(now()->subHours(self::GIVE_UP_HOURS))) {
                    $settlePayment->close($payment, PaymentStatus::Failed);
                }
            });

        return self::SUCCESS;
    }
}
