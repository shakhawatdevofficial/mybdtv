<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MailEncryption;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMailSettingRequest;
use App\Models\MailSetting;
use App\Support\MailTestResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class MailSettingController extends Controller
{
    /**
     * The password is write-only: the page only learns that settings exist.
     */
    public function edit(MailTestResult $testResult): Response
    {
        return Inertia::render('admin/mail-settings', [
            'setting' => MailSetting::current()
                ?->only(['host', 'port', 'encryption', 'username', 'from_address', 'from_name']),
            'lastTest' => $testResult->get(),
            'encryptions' => MailEncryption::options(),
        ]);
    }

    public function update(UpdateMailSettingRequest $request, MailTestResult $testResult): RedirectResponse
    {
        $details = $request->validated();

        if (! $request->filled('password')) {
            unset($details['password']);
        }

        $setting = MailSetting::current() ?? new MailSetting;
        $setting->fill($details)->save();
        Mail::purge('database');
        $testResult->forget();

        return back()->with('success', 'Mail settings saved. Send a test email to check them.');
    }
}
