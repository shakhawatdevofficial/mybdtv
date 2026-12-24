<?php

namespace App\Http\Controllers\Subscription;

use App\Enums\SubscriberStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\SubscribeRequest;
use App\Mail\ConfirmSubscriptionMail;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The email links open a page with a button instead of acting at once, because mail scanners also open links.
 */
class SubscriptionController extends Controller
{
    /**
     * Nobody is subscribed until they confirm by email, so an address cannot be signed up by someone else.
     */
    public function store(SubscribeRequest $request): RedirectResponse
    {
        $subscriber = Subscriber::query()->firstOrCreate(
            ['email' => Str::lower($request->validated('email'))],
            ['status' => SubscriberStatus::Pending],
        );

        if (! $subscriber->isActive()) {
            Mail::to($subscriber->email)->queue(new ConfirmSubscriptionMail($subscriber->email));
        }

        return back()->with('success', 'Check your inbox and confirm your subscription with the link we sent.');
    }

    public function showConfirm(Request $request): Response
    {
        return $this->page($request, 'confirm', SubscriberStatus::Active);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $this->setStatus($request, SubscriberStatus::Active);

        return redirect($request->fullUrl());
    }

    public function showUnsubscribe(Request $request): Response
    {
        return $this->page($request, 'unsubscribe', SubscriberStatus::Unsubscribed);
    }

    /**
     * Mail apps call this directly for their own unsubscribe button and expect no page back.
     */
    public function unsubscribe(Request $request): RedirectResponse|HttpResponse
    {
        $this->setStatus($request, SubscriberStatus::Unsubscribed);

        return $request->input('List-Unsubscribe') === 'One-Click'
            ? response()->noContent()
            : redirect($request->fullUrl());
    }

    private function page(Request $request, string $action, SubscriberStatus $finalStatus): Response
    {
        $email = $request->query('email');

        return Inertia::render('subscription', [
            'action' => $action,
            'email' => $email,
            'isDone' => Subscriber::query()->where('email', $email)->where('status', $finalStatus)->exists(),
            'url' => $request->getRequestUri(),
        ]);
    }

    private function setStatus(Request $request, SubscriberStatus $status): void
    {
        Subscriber::query()->updateOrCreate(['email' => $request->query('email')], ['status' => $status]);
    }
}
