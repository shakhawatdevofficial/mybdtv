<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SendTestSmsRequest;
use App\Http\Requests\Admin\UpdateSmsSettingRequest;
use App\Models\SmsSetting;
use App\Support\SmsClient;
use Closure;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class SmsSettingController extends Controller
{
    /**
     * The API token is write-only: the page only learns that settings exist.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/sms-settings', [
            'setting' => SmsSetting::current()?->only(['base_url', 'sid', 'is_active']),
        ]);
    }

    public function update(UpdateSmsSettingRequest $request): RedirectResponse
    {
        $details = $request->validated();

        if (! $request->filled('api_token')) {
            unset($details['api_token']);
        }

        $setting = SmsSetting::current() ?? new SmsSetting;
        $setting->fill($details)->save();

        return back()->with('success', 'SMS settings saved. Check the balance or send a test SMS to try them.');
    }

    public function balance(): RedirectResponse
    {
        return $this->attempt(function (SmsClient $client): string {
            return 'Connected. '.number_format($client->balance(), 2).' SMS left.';
        });
    }

    public function test(SendTestSmsRequest $request): RedirectResponse
    {
        return $this->attempt(function (SmsClient $client) use ($request): string {
            $client->send($request->validated('phone'), $request->validated('message'));

            return "GenNet accepted the test SMS to {$request->validated('phone')}. It should arrive shortly.";
        });
    }

    /**
     * @param  Closure(SmsClient): string  $action  Returns the message to show when it worked.
     */
    private function attempt(Closure $action): RedirectResponse
    {
        $setting = SmsSetting::current();

        if ($setting === null) {
            return back()->with('error', 'Save the SMS settings first.');
        }

        try {
            return back()->with('success', $action(new SmsClient($setting)));
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }
}
