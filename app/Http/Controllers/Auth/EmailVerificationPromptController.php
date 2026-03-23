<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class EmailVerificationPromptController extends Controller
{
    public function __invoke(Request $request)
    {
        $settings = getCompanyAllSettings();
        $languageSelection = resolveLanguageSelection(isset($settings['default_language']) ? $settings['default_language'] : 'en');
        App::setLocale($languageSelection['lang']);

        if ($request->user()->hasVerifiedEmail()) {
            $landingRoute = resolvePortalLandingRouteName($request->user());

            return $landingRoute
                ? redirect()->route($landingRoute)
                : redirect()->route('login')->with('error', __('Your account does not currently have access to a portal.'));
        }

        return view('auth.verify-email', array_merge($languageSelection, ['settings' => $settings]));
    }
}
