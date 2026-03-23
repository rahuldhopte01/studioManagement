<div class="card">
    <div class="card-body">
        <form action="{{ $action }}" method="POST">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Name') }}</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $plan?->name) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Seat Limit') }}</label>
                    <input type="number" min="1" name="seat_limit" class="form-control" value="{{ old('seat_limit', $plan?->seat_limit ?? 15) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Storage Limit (GB)') }}</label>
                    <input type="number" min="1" name="storage_limit_gb" class="form-control" value="{{ old('storage_limit_gb', isset($plan) ? (int) round($plan->storage_limit_bytes / 1073741824) : 5) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Monthly Price') }}</label>
                    <input type="number" min="0" step="0.01" name="monthly_price" class="form-control" value="{{ old('monthly_price', $plan?->monthly_price ?? '0.00') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Trial Days') }}</label>
                    <input type="number" min="0" max="365" name="trial_days" class="form-control" value="{{ old('trial_days', $plan?->trial_days ?? (getPlatformSettings()['platform_default_trial_days'] ?? 7)) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Stripe Price ID') }}</label>
                    <input type="text" name="stripe_price_id" class="form-control" value="{{ old('stripe_price_id', $plan?->stripe_price_id) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label">{{ __('Display Order') }}</label>
                    <input type="number" min="0" name="display_order" class="form-control" value="{{ old('display_order', $plan?->display_order ?? 0) }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $plan?->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">{{ __('Active') }}</label>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $plan ? __('Update') : __('Create') }}</button>
            </div>
        </form>
    </div>
</div>
