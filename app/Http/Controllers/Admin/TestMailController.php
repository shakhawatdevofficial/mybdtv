<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendTestMailRequest;
use App\Jobs\SendTestMail;
use App\Models\MailSetting;
use App\Support\MailTestResult;
use Illuminate\Http\RedirectResponse;

class TestMailController extends Controller
{
    /**
     * The page follows the result, which the queue worker reports when it has tried to send the email.
     */
    public function __invoke(SendTestMailRequest $request, MailTestResult $result): RedirectResponse
    {
        if (MailSetting::current() === null) {
            return back()->with('error', 'Save the mail settings before sending a test email.');
        }

        $recipient = $request->validated('recipient');
        $result->put('queued', $recipient);
        SendTestMail::dispatch($recipient);

        return back();
    }
}
