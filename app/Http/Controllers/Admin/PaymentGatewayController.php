<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateDgepaySettingRequest;
use App\Models\DgepaySetting;
use App\Models\MoneybagSetting;
use App\Support\DgepayClient;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class PaymentGatewayController extends Controller
{
    /**
     * The keys are write-only: the page only learns that settings exist.
     */
    public function edit(): Response
    {
        return Inertia::render('admin/payment-gateway', [
            'dgepay' => DgepaySetting::current()?->only(['base_url', 'client_id', 'is_active']),
            'moneybag' => MoneybagSetting::current()?->only(['base_url', 'is_active']),
        ]);
    }

    public function update(UpdateDgepaySettingRequest $request): RedirectResponse
    {
        $details = $request->validated();

        foreach (['client_secret', 'api_key'] as $secret) {
            if (! $request->filled($secret)) {
                unset($details[$secret]);
            }
        }

        $setting = DgepaySetting::current() ?? new DgepaySetting;
        $setting->fill($details)->save();

        return back()->with('success', 'Dgepay settings saved. Test the connection to check them.');
    }

    public function test(): RedirectResponse
    {
        $setting = DgepaySetting::current();

        if ($setting === null) {
            return back()->with('error', 'Save the Dgepay settings before testing the connection.');
        }

        try {
            (new DgepayClient($setting))->verifyAccount();
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Connected. Dgepay accepted the sign-in and the merchant account.');
    }
}
