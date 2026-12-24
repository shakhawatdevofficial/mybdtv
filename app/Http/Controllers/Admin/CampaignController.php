<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCampaignRequest;
use App\Jobs\QueueCampaign;
use App\Mail\CampaignMail;
use App\Models\Campaign;
use App\Models\MailSetting;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class CampaignController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/campaigns', [
            'campaigns' => Campaign::query()->latest('id')->limit(20)->get()
                ->map(fn (Campaign $campaign): array => [
                    ...$campaign->only(['id', 'subject', 'recipients_count', 'sent_count', 'failed_count']),
                    'created_at' => $campaign->created_at->format('d M Y, h:i A'),
                ]),
            'activeSubscribers' => fn (): int => $this->countActiveSubscribers(),
            'isMailConfigured' => fn (): bool => MailSetting::query()->exists(),
        ]);
    }

    public function store(StoreCampaignRequest $request): RedirectResponse
    {
        $recipients = $this->countActiveSubscribers();

        if ($recipients === 0) {
            return back()->with('error', 'There are no active subscribers to send this to yet.');
        }

        if (MailSetting::current() === null) {
            return back()->with('error', 'Save the mail settings before sending email.');
        }

        $campaign = new Campaign($request->validated());
        $campaign->sender_id = $request->user()->id;
        $campaign->recipients_count = $recipients;
        $campaign->save();

        QueueCampaign::dispatch($campaign);

        return back()->with('success', 'The email is queued for '.Str::plural('subscriber', $recipients, prependCount: true).'.');
    }

    /**
     * Send the email only to the admin who is writing it.
     */
    public function preview(StoreCampaignRequest $request): RedirectResponse
    {
        $email = $request->user()->email;

        Mail::to($email)->queue(new CampaignMail(new Campaign($request->validated()), $email));

        return back()->with('success', "A preview is on its way to {$email}.");
    }

    private function countActiveSubscribers(): int
    {
        return Subscriber::query()->where('status', SubscriberStatus::Active)->count();
    }
}
