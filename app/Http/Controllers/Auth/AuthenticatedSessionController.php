<?php

namespace App\Http\Controllers\Auth;

use App\Events\VerifyReCaptchaToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Languages;
use App\Models\Utility;
use App\Models\User;
use App\Models\LoginDetails;
use App\Services\TenantSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuthenticatedSessionController extends Controller
{
    public function __construct(protected TenantSyncService $tenantSyncService)
    {
        if (!file_exists(storage_path() . "/installed")) {
            header('location:install');
            die;
        }
    }

    public function create()
    {
        $settings = getCompanyAllSettings();
        $languageSelection = resolveLanguageSelection();

        return view('auth.login', array_merge($languageSelection, ['settings' => $settings]));
    }

    public function store(LoginRequest $request)
    {
        $settings = getCompanyAllSettings();
        $validation = [];
        if (isset($settings['RECAPTCHA_MODULE']) && $settings['RECAPTCHA_MODULE'] == 'yes') {
            if ($settings['google_recaptcha_version'] == 'v2-checkbox') {
                $validation['g-recaptcha-response'] = 'required';
            } elseif ($settings['google_recaptcha_version'] == 'v3') {


                $result = event(new VerifyReCaptchaToken($request));
                if (!isset($result[0]['status']) || $result[0]['status'] != true) {
                    $key = 'g-recaptcha-response';
                    $request->merge([$key => null]);

                    $validation['g-recaptcha-response'] = 'required';
                }
            } else {
                $validation = [];
            }
        } else {
            $validation = [];
        }

        $this->validate($request, $validation);
        $request->authenticate();

        $request->session()->regenerate();
        $user = Auth::user();
        if (isset($user->delete_status) && $user->delete_status == 1) {
            auth()->logout();
        }

        if ($user->is_enable_login != 1 && $user->type != '0') {
            auth()->logout();
            return redirect()->route('login')->with('error', 'Your account is disabled from admin.');
        }

        if (!$user->isPlatformOwner() && ($tenant = currentTenant($user))) {
            $tenant = $this->tenantSyncService->sync($tenant);

            if (tenantIsSuspended($tenant) && !$user->isSuperAdmin()) {
                auth()->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with(
                    'error',
                    __('Your account is temporarily blocked because your tenant trial has expired. Please contact your tenant owner to activate the subscription.')
                );
            }
        }

        $landingRoute = resolvePortalLandingRouteName($user);

        if (!$landingRoute) {
            Log::warning('Login blocked because no valid portal landing route was available.', [
                'user_id' => $user->id,
                'role' => portalRoleName($user),
            ]);

            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __('Your account does not currently have access to a portal.'));
        }

        $request->session()->forget('url.intended');

        return redirect()->route($landingRoute);
    }

    public function showLoginForm($lang = '')
    {
        $languageSelection = resolveLanguageSelection($lang);
        $settings = getCompanyAllSettings();
        App::setLocale($languageSelection['lang']);

        return view('auth.login', array_merge($languageSelection, ['settings' => $settings]));
    }

    public function destroy(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // return redirect('/');
        return redirect()->route('login');
    }
}
