<?php

namespace App\Jobs;

use App\Enums\SubscriberStatus;
use App\Models\Campaign;
use App\Models\Subscriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * Queues one job per subscriber, a chunk at a time so no single job runs for long.
 */
class QueueCampaign implements ShouldQueue
{
    use Queueable;

    private const int CHUNK_SIZE = 500;

    public function __construct(private Campaign $campaign, private int $afterId = 0, private int $alreadyQueued = 0) {}

    /**
     * The delays spread the emails out. That keeps within the limits of the mail server, and lets
     * password resets and other single emails go out in between.
     */
    public function handle(): void
    {
        $subscribers = Subscriber::query()
            ->where('status', SubscriberStatus::Active)
            ->where('id', '>', $this->afterId)
            ->orderBy('id')
            ->limit(self::CHUNK_SIZE)
            ->get();

        if ($subscribers->isEmpty()) {
            return;
        }

        $perMinute = config('mail.campaign_emails_per_minute');
        $jobs = $subscribers->values()->map(
            fn (Subscriber $subscriber, int $index): SendCampaignMail => (new SendCampaignMail($this->campaign, $subscriber))
                ->delay(intdiv(($this->alreadyQueued + $index) * 60, $perMinute)),
        );

        DB::transaction(function () use ($jobs, $subscribers): void {
            Queue::bulk($jobs->all());
            self::dispatch($this->campaign, $subscribers->last()->id, $this->alreadyQueued + $subscribers->count());
        });
    }
}
