<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view.
     *
     * @return \Illuminate\View\View
     */
    public function show()
    {
        return view('auth.passwords.confirm', [
            'settings' => getCompanyAllSettings(),
        ]);
    }

    /**
     * Confirm the user's password.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function store(Request $request)
    {
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('These credentials do not match our records.'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        $landingRoute = resolvePortalLandingRouteName($request->user());

        return $landingRoute
            ? redirect()->route($landingRoute)
            : redirect()->route('login')->with('error', __('Your account does not currently have access to a portal.'));
    }
}
