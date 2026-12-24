<?php

namespace App\Jobs;

use App\Mail\TestMail;
use App\Support\MailTestResult;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendTestMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(private string $recipient) {}

    public function handle(MailTestResult $result): void
    {
        Mail::to($this->recipient)->sendNow(new TestMail);

        $result->put('sent', $this->recipient);
    }

    public function failed(?Throwable $exception): void
    {
        app(MailTestResult::class)->put('failed', $this->recipient, Str::limit(mb_scrub((string) $exception?->getMessage()), 300));
    }
}
