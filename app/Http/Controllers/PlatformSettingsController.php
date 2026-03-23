<?php

namespace App\Http\Controllers;

use App\Models\Settings;
use Illuminate\Http\Request;

class PlatformSettingsController extends Controller
{
    public function index()
    {
        $settings = getPlatformSettings();
        $stripe = platformStripeSettings();

        return view('platform.settings.index', compact('settings', 'stripe'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'platform_stripe_key' => 'nullable|string|max:255',
            'platform_stripe_secret' => 'nullable|string|max:255',
            'platform_stripe_webhook_secret' => 'nullable|string|max:255',
            'platform_stripe_self_serve_enabled' => 'nullable|boolean',
            'platform_default_trial_days' => 'required|integer|min:1|max:365',
            'platform_trial_warning_days' => 'required|integer|min:1|max:60',
            'platform_renewal_warning_days' => 'required|integer|min:1|max:60',
            'platform_support_contact_text' => 'required|string|max:1000',
        ]);

        $payload = [
            'platform_stripe_key' => (string) $request->platform_stripe_key,
            'platform_stripe_secret' => (string) $request->platform_stripe_secret,
            'platform_stripe_webhook_secret' => (string) $request->platform_stripe_webhook_secret,
            'platform_stripe_self_serve_enabled' => $request->boolean('platform_stripe_self_serve_enabled') ? 'on' : 'off',
            'platform_default_trial_days' => (string) $request->platform_default_trial_days,
            'platform_trial_warning_days' => (string) $request->platform_trial_warning_days,
            'platform_renewal_warning_days' => (string) $request->platform_renewal_warning_days,
            'platform_support_contact_text' => (string) $request->platform_support_contact_text,
        ];

        foreach ($payload as $name => $value) {
            Settings::updateOrCreate(
                [
                    'name' => $name,
                    'created_by' => 0,
                ],
                [
                    'value' => $value,
                    'tenant_id' => null,
                ]
            );
        }

        platformSettingCacheForget();

        return redirect()->route('platform.settings.index')->with('success', __('Platform settings updated successfully.'));
    }
}
