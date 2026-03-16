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

        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route($request->user()->landingRouteName()))
                    : view('auth.verify-email', array_merge($languageSelection, ['settings' => $settings]));
    }
}
