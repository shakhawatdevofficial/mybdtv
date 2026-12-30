<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMoneybagSettingRequest;
use App\Models\MoneybagSetting;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

/**
 * The Moneybag part of the Payment Gateway page.
 */
class MoneybagController extends Controller
{
    public function update(UpdateMoneybagSettingRequest $request): RedirectResponse
    {
        $details = $request->validated();

        if (! $request->filled('api_key')) {
            unset($details['api_key']);
        }

        $setting = MoneybagSetting::current() ?? new MoneybagSetting;
        $setting->fill($details)->save();

        return back()->with('success', 'Moneybag settings saved. Test the connection to check them.');
    }

    public function test(): RedirectResponse
    {
        try {
            PaymentGateway::Moneybag->client()->verifyAccount();
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Connected. Moneybag accepted the merchant API key.');
    }
}
