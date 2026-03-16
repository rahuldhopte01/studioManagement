<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Languages;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use App\Models\Utility;
use Illuminate\Support\Facades\App;
use Exception;

class PasswordResetLinkController extends Controller
{

    public function create($lang = '')
    {
        $settings = getCompanyAllSettings();
        $languageSelection = resolveLanguageSelection($lang);
        App::setLocale($languageSelection['lang']);

        return view('auth.passwords.email', array_merge($languageSelection, ['settings' => $settings]));
    }




    public function store(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);
        $settings = getCompanyAllSettings();

        if (smtpSettingsConfigured($settings)) {
            try {

                setSMTPConfig();
                $status = Password::sendResetLink(
                    $request->only('email')
                );

                return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
            } catch (Exception $e) {
                return redirect()->back()->with('Error', __($e->getMessage()));
            }
        } else {
            return redirect()->back()->with('Error', 'Email SMTP settings does not configured so please contact to your site admin.');
        }
    }
}
