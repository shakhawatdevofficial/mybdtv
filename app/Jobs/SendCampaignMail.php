<?php

namespace App\Jobs;

use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\Subscriber;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendCampaignMail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public bool $deleteWhenMissingModels = true;

    public function __construct(private Campaign $campaign, private Subscriber $subscriber) {}

    /**
     * The subscriber is checked again here, because they may have unsubscribed while this job was waiting.
     */
    public function handle(): void
    {
        if (! $this->subscriber->isActive()) {
            $this->campaign->decrement('recipients_count');

            return;
        }

        Mail::to($this->subscriber->email)->sendNow(new CampaignMail($this->campaign, $this->subscriber->email));

        $this->campaign->increment('sent_count');
    }

    public function failed(): void
    {
        $this->campaign->increment('failed_count');
    }
}
