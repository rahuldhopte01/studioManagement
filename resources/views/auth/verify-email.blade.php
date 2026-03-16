@extends('layouts.auth')

@section('page-title')
    {{ __('Verify Email') }}
@endsection

@section('language-bar')
    <div class="lang-dropdown-only-desk">
        <li class="dropdown dash-h-item drp-language">
            <a class="dash-head-link dropdown-toggle btn" href="#" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="drp-text"> {{ ucfirst($languageLabel ?? optional($language)->fullName ?? ($lang ?? 'en')) }}
                </span>
            </a>
            <div class="dropdown-menu dash-h-dropdown dropdown-menu-end">
                @foreach (languages() as $code => $languageName)
                    <a href="{{ route('verification.notice') }}" tabindex="0"
                        class="dropdown-item dropdown-item {{ $lang == $code ? 'active' : '' }}">
                        <span>{{ ucFirst($languageName) }}</span>
                    </a>
                @endforeach
            </div>
        </li>
    </div>
@endsection

@section('content')
    <div class="auth-wrapper login-page">
        <div class="auth-content ticket-form-wrapper">
            @include('layouts.navbar')

            <div class="row login-row justify-content-center">
                <div class="col-xl-5 col-lg-6 col-md-8">
                    <div class="card auth-card">
                        <div class="card-body">
                            <h2 class="mb-3 text-center">{{ __('Verify Email') }}</h2>
                            <p class="text-muted text-center">
                                {{ __('Thanks for signing up. Before getting started, please verify your email address by clicking the link we just emailed to you.') }}
                            </p>

                            @if (session('status') == 'verification-link-sent')
                                <div class="alert alert-success">
                                    {{ __('A new verification link has been sent to the email address you provided during registration.') }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('verification.send') }}" class="text-center">
                                @csrf
                                <button type="submit" class="btn btn-primary w-100 mb-3">
                                    {{ __('Resend Verification Email') }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('logout') }}" class="text-center">
                                @csrf
                                <button type="submit" class="btn btn-link text-primary">
                                    {{ __('Log Out') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
