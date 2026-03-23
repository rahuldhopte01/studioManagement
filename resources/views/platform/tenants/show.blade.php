@extends('layouts.admin')

@section('page-title')
    {{ $tenant->name }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('platform.dashboard') }}">{{ __('Platform') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('platform.tenants.index') }}">{{ __('Tenants') }}</a></li>
    <li class="breadcrumb-item">{{ $tenant->name }}</li>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Plan') }}</small><h5>{{ optional($currentSubscription?->plan)->name ?? __('No active plan') }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Seats') }}</small><h5>{{ $seatSummary['used'] }} / {{ $seatSummary['purchased'] }}</h5><small class="text-muted">{{ __('Managers') }}: {{ $seatSummary['manager_seats_used'] }} | {{ __('Employees') }}: {{ $seatSummary['employee_seats_used'] }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Allocated Employee Seats') }}</small><h5>{{ $seatSummary['allocated_employee_seats'] }}</h5><small class="text-muted">{{ __('Unallocated Pool') }}: {{ $seatSummary['allocatable_employee_seats'] }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Storage') }}</small><h5>{{ formatStorageSize($storageSummary['used_bytes']) }} / {{ formatStorageSize($storageSummary['purchased_bytes']) }}</h5><small class="text-muted">{{ __('Remaining') }}: {{ formatStorageSize($storageSummary['remaining_bytes']) }}</small></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Trial & Lifecycle Controls') }}</h5></div>
        <div class="card-body">
            <div class="row g-3 align-items-stretch">
                <div class="col-lg-4">
                    <div class="border rounded p-3 h-100">
                        <small class="text-muted d-block">{{ __('Lifecycle Status') }}</small>
                        <h5 class="mb-2">{{ str_replace('_', ' ', ucfirst($tenant->lifecycle_status ?: 'draft')) }}</h5>
                        <small class="text-muted d-block">{{ __('Subscription Status') }}</small>
                        <strong>{{ ucfirst($currentSubscription?->status ?? 'inactive') }}</strong>
                        <div class="mt-3">
                            <small class="text-muted d-block">{{ __('Trial Start') }}</small>
                            <strong>{{ optional($tenant->trial_starts_at)->format('Y-m-d') ?? '-' }}</strong>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted d-block">{{ __('Trial End') }}</small>
                            <strong>{{ optional($tenant->trial_ends_at)->format('Y-m-d') ?? '-' }}</strong>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted d-block">{{ __('Trial Window') }}</small>
                            <strong>
                                @if (is_null($trialDaysRemaining))
                                    {{ __('No trial') }}
                                @elseif ($trialDaysRemaining >= 0)
                                    {{ trans_choice(':count day remaining|:count days remaining', $trialDaysRemaining, ['count' => $trialDaysRemaining]) }}
                                @else
                                    {{ trans_choice('Expired :count day ago|Expired :count days ago', abs($trialDaysRemaining), ['count' => abs($trialDaysRemaining)]) }}
                                @endif
                            </strong>
                        </div>
                    </div>
                </div>
                <div class="col-lg-5">
                    <div class="border rounded p-3 h-100">
                        <h6>{{ __('Adjust Trial Window') }}</h6>
                        <form action="{{ route('platform.tenants.trial.update', $tenant) }}" method="POST" class="row g-3">
                            @csrf
                            @method('PATCH')
                            <div class="col-12">
                                <label class="form-label">{{ __('Trial End Date') }}</label>
                                <input type="date" name="trial_ends_at" class="form-control" value="{{ old('trial_ends_at', optional($tenant->trial_ends_at)->format('Y-m-d') ?? now()->addDays(optional($currentSubscription?->plan)->trial_days ?? 7)->format('Y-m-d')) }}" required>
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" value="1" id="restart_trial" name="restart_trial" {{ old('restart_trial') ? 'checked' : '' }} {{ $tenant->first_payment_completed_at ? 'disabled' : '' }}>
                                    <label class="form-check-label" for="restart_trial">
                                        {{ __('Restart trial from today') }}
                                    </label>
                                </div>
                                @if ($tenant->first_payment_completed_at)
                                    <small class="text-muted d-block mt-2">{{ __('Trial restart is available only before the tenant completes the first payment.') }}</small>
                                @endif
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">{{ __('Save Trial Changes') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="border rounded p-3 h-100">
                        <h6>{{ __('Lifecycle Actions') }}</h6>
                        <p class="text-muted small">{{ __('Use this when you need to restore access after manual review or after extending a trial.') }}</p>
                        <form action="{{ route('platform.tenants.reactivate', $tenant) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success w-100" {{ $tenant->lifecycle_status === 'cancelled' ? 'disabled' : '' }}>
                                {{ $tenant->first_payment_completed_at ? __('Unsuspend Tenant') : __('Resume Trial Access') }}
                            </button>
                        </form>
                        @if ($tenant->lifecycle_status === 'cancelled')
                            <small class="text-muted d-block mt-2">{{ __('Cancelled tenants must be handled manually before reactivation.') }}</small>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('All Tenant Users') }}</small><h5>{{ $userSummary['all_users'] }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Licensed Active Users') }}</small><h5>{{ $userSummary['licensed_active_users'] }}</h5><small class="text-muted">{{ __('Managers') }}: {{ $userSummary['studio_admin_users'] }} | {{ __('Employees') }}: {{ $userSummary['employee_users'] }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Disabled / No Login') }}</small><h5>{{ $userSummary['disabled_or_unlicensed_users'] }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Seat Sync Check') }}</small><h5>{{ $syncDiagnostics['seat_summary_mismatch'] ? __('Mismatch') : __('In Sync') }}</h5></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Tenant Sync Diagnostics') }}</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Users Missing Manager') }}</small><h5 class="mb-0">{{ $syncDiagnostics['users_missing_manager_assignment'] }}</h5></div></div>
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Invalid / Inactive Manager') }}</small><h5 class="mb-0">{{ $syncDiagnostics['users_with_inactive_or_invalid_manager'] }}</h5></div></div>
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Allocation Overflow Cases') }}</small><h5 class="mb-0">{{ $syncDiagnostics['allocation_overflow_cases'] }}</h5></div></div>
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Remaining Storage') }}</small><h5 class="mb-0">{{ formatStorageSize($storageSummary['remaining_bytes']) }}</h5></div></div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Tenant Users') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th>{{ __('Role') }}</th>
                            <th>{{ __('Studio') }}</th>
                            <th>{{ __('Assigned Manager') }}</th>
                            <th>{{ __('Login Enabled') }}</th>
                            <th>{{ __('Consumes Seat') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenantUsers as $tenantUser)
                            <tr>
                                <td>{{ $tenantUser->name }}</td>
                                <td>{{ $tenantUser->email }}</td>
                                <td><span class="badge bg-primary p-2 role-badge">{{ $tenantUser->type }}</span></td>
                                <td>{{ $tenantUser->studio?->name ?? '-' }}</td>
                                <td>{{ $tenantUser->parentUser?->name ?? '-' }}</td>
                                <td>
                                    <span class="badge {{ $tenantUser->is_enable_login ? 'bg-success' : 'bg-secondary' }} p-2 role-badge">
                                        {{ $tenantUser->is_enable_login ? __('Yes') : __('No') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ userConsumesTenantSeat($tenantUser) ? 'bg-primary' : 'bg-light text-dark' }} p-2 role-badge">
                                        {{ userConsumesTenantSeat($tenantUser) ? __('Yes') : __('No') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center">{{ __('No users found for this tenant.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Subscription History') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Plan') }}</th><th>{{ __('Status') }}</th><th>{{ __('Starts') }}</th><th>{{ __('Renews') }}</th></tr></thead>
                    <tbody>
                        @foreach ($tenant->subscriptions as $subscription)
                            <tr>
                                <td>{{ $subscription->plan?->name ?? '-' }}</td>
                                <td>{{ ucfirst($subscription->status) }}</td>
                                <td>{{ optional($subscription->starts_at)->format('Y-m-d') ?? '-' }}</td>
                                <td>{{ optional($subscription->renews_at)->format('Y-m-d') ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Billing History') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead>
                    <tbody>
                        @forelse ($paymentHistory as $transaction)
                            <tr>
                                <td>{{ $transaction->plan?->name ?? '-' }}</td>
                                <td>{{ strtoupper($transaction->currency) }} {{ number_format((float) $transaction->amount, 2) }}</td>
                                <td>{{ ucfirst($transaction->status) }}</td>
                                <td>{{ optional($transaction->paid_at)->format('Y-m-d H:i') ?? optional($transaction->created_at)->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">{{ __('No billing records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Seat Requests') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Studio Manager') }}</th><th>{{ __('Requested Seats') }}</th><th>{{ __('Status') }}</th><th>{{ __('Reason') }}</th></tr></thead>
                    <tbody>
                        @forelse ($seatRequests as $seatRequest)
                            <tr>
                                <td>{{ $seatRequest->studioAdmin?->name ?? '-' }}</td>
                                <td>{{ $seatRequest->requested_employee_seats }}</td>
                                <td>{{ ucfirst($seatRequest->status) }}</td>
                                <td>{{ $seatRequest->reason ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">{{ __('No seat requests found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
