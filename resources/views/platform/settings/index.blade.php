@extends('layouts.admin')

@section('page-title')
    {{ __('Platform Settings') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Platform Settings') }}</li>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <small class="text-muted">{{ __('Stripe Status') }}</small>
                    <h5 class="mt-2">{{ $stripe['self_serve_enabled'] ? __('Self-Serve Enabled') : __('Self-Serve Disabled') }}</h5>
                    <span class="badge {{ platformStripeConfigured() ? 'bg-success' : 'bg-warning text-dark' }}">
                        {{ platformStripeConfigured() ? __('Stripe Configured') : __('Stripe Not Configured') }}
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <small class="text-muted">{{ __('Default Trial Length') }}</small>
                    <h5 class="mt-2">{{ $settings['platform_default_trial_days'] }} {{ __('days') }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <small class="text-muted">{{ __('Support Contact Message') }}</small>
                    <p class="mb-0 mt-2">{{ $settings['platform_support_contact_text'] }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('platform.settings.update') }}" method="POST">
                @csrf
                @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Stripe Publishable Key') }}</label>
                        <input type="text" name="platform_stripe_key" class="form-control" value="{{ old('platform_stripe_key', $settings['platform_stripe_key']) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Stripe Secret Key') }}</label>
                        <input type="text" name="platform_stripe_secret" class="form-control" value="{{ old('platform_stripe_secret', $settings['platform_stripe_secret']) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('Stripe Webhook Secret') }}</label>
                        <input type="text" name="platform_stripe_webhook_secret" class="form-control" value="{{ old('platform_stripe_webhook_secret', $settings['platform_stripe_webhook_secret']) }}">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="platform_stripe_self_serve_enabled" id="platform_stripe_self_serve_enabled" value="1" {{ old('platform_stripe_self_serve_enabled', $settings['platform_stripe_self_serve_enabled'] === 'on') ? 'checked' : '' }}>
                            <label class="form-check-label" for="platform_stripe_self_serve_enabled">{{ __('Enable self-serve checkout') }}</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Default Trial Length (days)') }}</label>
                        <input type="number" min="1" max="365" name="platform_default_trial_days" class="form-control" value="{{ old('platform_default_trial_days', $settings['platform_default_trial_days']) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Trial Warning Days') }}</label>
                        <input type="number" min="1" max="60" name="platform_trial_warning_days" class="form-control" value="{{ old('platform_trial_warning_days', $settings['platform_trial_warning_days']) }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('Renewal Warning Days') }}</label>
                        <input type="number" min="1" max="60" name="platform_renewal_warning_days" class="form-control" value="{{ old('platform_renewal_warning_days', $settings['platform_renewal_warning_days']) }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label">{{ __('Platform Support Contact Text') }}</label>
                        <textarea name="platform_support_contact_text" class="form-control" rows="3" required>{{ old('platform_support_contact_text', $settings['platform_support_contact_text']) }}</textarea>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">{{ __('Save Platform Settings') }}</button>
                </div>
            </form>
        </div>
    </div>
@endsection
