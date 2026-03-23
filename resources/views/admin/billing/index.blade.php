@extends('layouts.admin')

@section('page-title')
    {{ __('Billing & Licenses') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Home') }}</li>
    <li class="breadcrumb-item">{{ __('Billing') }}</li>
@endsection

@section('content')
    @if ($subscriptionState['lifecycle_status'] === 'suspended')
        <div class="alert alert-warning d-flex justify-content-between align-items-start mb-4" role="alert">
            <div>
                <h5 class="alert-heading mb-2">{{ __('Trial expired or subscription suspended') }}</h5>
                <p class="mb-0">
                    {{ __('Your tenant access is currently limited to billing until a paid plan is activated. Review the plans below and complete checkout to reactivate the portal.') }}
                </p>
            </div>
        </div>
    @elseif ($subscriptionState['lifecycle_status'] === 'trial_active' && $subscriptionState['trial_ends_at'])
        <div class="alert alert-info mb-4" role="alert">
            <strong>{{ __('Trial active') }}</strong>
            {{ __('Trial access ends on :date.', ['date' => optional($subscriptionState['trial_ends_at'])->format('Y-m-d')]) }}
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-body">
                    <small class="text-muted">{{ __('Subscription State') }}</small>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2 mb-3">
                        <span class="badge bg-primary">{{ str_replace('_', ' ', ucfirst($subscriptionState['lifecycle_status'])) }}</span>
                        <span class="badge bg-secondary">{{ ucfirst($subscriptionState['subscription_status']) }}</span>
                        <span class="badge {{ $subscriptionState['self_serve_ready'] ? 'bg-success' : 'bg-warning text-dark' }}">
                            {{ $subscriptionState['self_serve_ready'] ? __('Stripe self-serve ready') : __('Stripe checkout not configured') }}
                        </span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <small class="text-muted d-block">{{ __('Provider Status') }}</small>
                            <strong>{{ $subscriptionState['provider_status'] }}</strong>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block">{{ __('Renews') }}</small>
                            <strong>{{ optional($subscriptionState['renews_at'])->format('Y-m-d') ?? '-' }}</strong>
                        </div>
                        <div class="col-md-4">
                            <small class="text-muted d-block">{{ __('Trial Ends') }}</small>
                            <strong>{{ optional($subscriptionState['trial_ends_at'])->format('Y-m-d') ?? '-' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-body">
                    <small class="text-muted">{{ __('Billing Guidance') }}</small>
                    <h5 class="mt-2">{{ __('Use this page for capacity planning, upgrades, and invoice visibility.') }}</h5>
                    <p class="text-muted mb-0">
                        @if ($stripeConfigured)
                            {{ __('Stripe self-serve checkout is available for plans that have a Stripe price configured. Seat requests can be approved from free pool or escalated into an upgrade.') }}
                        @else
                            {{ __('Stripe self-serve checkout is not configured yet at the platform level. Review usage, allocations, and pending requests here; complete purchases only after platform owner configures Stripe and catalog price IDs.') }}
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Current Plan') }}</small><h5>{{ optional($subscription?->plan)->name ?? __('No active plan') }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Seats Used') }}</small><h5>{{ $seatSummary['used'] }} / {{ $seatSummary['purchased'] }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Allocated Employee Seats') }}</small><h5>{{ $seatSummary['allocated_employee_seats'] }}</h5><small class="text-muted">{{ __('Unallocated Pool') }}: {{ $seatSummary['allocatable_employee_seats'] }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Storage Used') }}</small><h5>{{ formatStorageSize($storageSummary['used_bytes']) }} / {{ formatStorageSize($storageSummary['purchased_bytes']) }}</h5><small class="text-muted">{{ __('Remaining') }}: {{ formatStorageSize($storageSummary['remaining_bytes']) }}</small></div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('All Tenant Users') }}</small><h5>{{ $userSummary['all_users'] }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Licensed Active Users') }}</small><h5>{{ $userSummary['licensed_active_users'] }}</h5><small class="text-muted">{{ __('Managers') }}: {{ $userSummary['studio_admin_users'] }} | {{ __('Employees') }}: {{ $userSummary['employee_users'] }}</small></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Disabled / No Login') }}</small><h5>{{ $userSummary['disabled_or_unlicensed_users'] }}</h5></div></div></div>
        <div class="col-md-3"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Sync Diagnostics') }}</small><h5>{{ $syncDiagnostics['users_missing_manager_assignment'] + $syncDiagnostics['users_with_inactive_or_invalid_manager'] + $syncDiagnostics['allocation_overflow_cases'] }}</h5><small class="text-muted">{{ $syncDiagnostics['seat_summary_mismatch'] ? __('Seat summary mismatch detected') : __('Seat summary in sync') }}</small></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Tenant Sync Health') }}</h5></div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Users Missing Manager') }}</small><h5 class="mb-0">{{ $syncDiagnostics['users_missing_manager_assignment'] }}</h5></div></div>
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Invalid / Inactive Manager') }}</small><h5 class="mb-0">{{ $syncDiagnostics['users_with_inactive_or_invalid_manager'] }}</h5></div></div>
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Allocation Overflow Cases') }}</small><h5 class="mb-0">{{ $syncDiagnostics['allocation_overflow_cases'] }}</h5></div></div>
                <div class="col-md-3"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Seat Summary Check') }}</small><h5 class="mb-0">{{ $syncDiagnostics['seat_summary_mismatch'] ? __('Mismatch') : __('In Sync') }}</h5></div></div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Available Plans') }}</h5></div>
        <div class="card-body">
            <div class="row g-3">
                @foreach ($plans as $plan)
                    @php($planReady = planCheckoutReady($plan))
                    <div class="col-lg-4 col-md-6">
                        <div class="border rounded p-3 h-100">
                            <h5>{{ $plan->name }}</h5>
                            @if ($plan->description)
                                <p class="text-muted mb-2">{{ $plan->description }}</p>
                            @endif
                            <p class="mb-1">{{ $plan->seat_limit }} {{ __('seats') }}</p>
                            <p class="mb-1">{{ number_format($plan->storage_limit_bytes / 1073741824, 2) }} GB {{ __('storage') }}</p>
                            <p class="mb-3">{{ number_format((float) $plan->monthly_price, 2) }} / {{ __('month') }}</p>
                            <form action="{{ route('admin.billing.checkout') }}" method="POST">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                                <button type="submit" class="btn btn-primary w-100" {{ $planReady ? '' : 'disabled' }}>
                                    {{ __('Buy / Upgrade') }}
                                </button>
                            </form>
                            <small class="text-muted d-block mt-2">
                                {{ $planReady ? __('Self-serve checkout ready') : __('Requires Stripe price configuration before checkout can run.') }}
                            </small>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    @if ($topUpProducts->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header"><h5 class="mb-0">{{ __('Top-Up Products') }}</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($topUpProducts as $product)
                        @php($productReady = topUpProductCheckoutReady($product))
                        <div class="col-lg-4 col-md-6">
                            <div class="border rounded p-3 h-100">
                                <h5>{{ $product->name }}</h5>
                                <p class="mb-1">
                                    @if ($product->type === 'seat')
                                        {{ $product->seat_quantity }} {{ __('additional seats') }}
                                    @else
                                        {{ formatStorageSize($product->storage_bytes) }} {{ __('additional storage') }}
                                    @endif
                                </p>
                                <p class="mb-0">{{ number_format((float) $product->price, 2) }} {{ strtoupper($product->currency) }}</p>
                                <small class="text-muted d-block mt-2">
                                    {{ $productReady ? __('Top-up checkout wiring can use this product.') : __('Product exists, but no Stripe price is configured yet.') }}
                                </small>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Studio Manager Allocations') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Manager') }}</th><th>{{ __('Employee Limit') }}</th><th>{{ __('Used') }}</th><th>{{ __('Available') }}</th></tr></thead>
                    <tbody>
                        @forelse ($allocationRows as $allocation)
                            <tr>
                                <td>{{ $allocation->studioAdmin?->name ?? '-' }}</td>
                                <td>{{ $allocation->employee_limit }}</td>
                                <td>{{ managerUsedEmployeeSeats($allocation->studio_admin_user_id) }}</td>
                                <td>{{ managerAvailableEmployeeSlots($allocation->studio_admin_user_id) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">{{ __('No allocations found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Pending Seat Requests') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Manager') }}</th><th>{{ __('Requested') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Action') }}</th></tr></thead>
                    <tbody>
                        @forelse ($pendingSeatRequests as $seatRequest)
                            <tr>
                                <td>{{ $seatRequest->studioAdmin?->name ?? '-' }}</td>
                                <td>{{ $seatRequest->requested_employee_seats }}</td>
                                <td>{{ $seatRequest->reason ?: '-' }}</td>
                                <td>
                                    <form action="{{ route('admin.seat-requests.approve', $seatRequest) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-primary">{{ __('Approve') }}</button></form>
                                    <form action="{{ route('admin.seat-requests.reject', $seatRequest) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-danger">{{ __('Reject') }}</button></form>
                                    <form action="{{ route('admin.billing.checkout') }}" method="POST" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="plan_id" value="{{ optional($plans->last())->id }}">
                                        <input type="hidden" name="seat_request_id" value="{{ $seatRequest->id }}">
                                        <button class="btn btn-sm btn-secondary" {{ optional($plans->last()) && planCheckoutReady($plans->last()) ? '' : 'disabled' }}>
                                            {{ __('Upgrade First') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">{{ __('No pending seat requests.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Billing History') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Plan') }}</th><th>{{ __('Amount') }}</th><th>{{ __('Status') }}</th><th>{{ __('Date') }}</th></tr></thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->plan?->name ?? '-' }}</td>
                                <td>{{ strtoupper($transaction->currency) }} {{ number_format((float) $transaction->amount, 2) }}</td>
                                <td>{{ ucfirst($transaction->status) }}</td>
                                <td>{{ optional($transaction->paid_at)->format('Y-m-d H:i') ?? optional($transaction->created_at)->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">{{ __('No billing records yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Invoices') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Number') }}</th><th>{{ __('Status') }}</th><th>{{ __('Total') }}</th><th>{{ __('Issued') }}</th><th>{{ __('Paid') }}</th></tr></thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td>{{ $invoice->number }}</td>
                                <td>{{ ucfirst($invoice->status) }}</td>
                                <td>{{ strtoupper($invoice->currency) }} {{ number_format((float) $invoice->total_amount, 2) }}</td>
                                <td>{{ optional($invoice->issued_at)->format('Y-m-d') ?? optional($invoice->created_at)->format('Y-m-d') }}</td>
                                <td>{{ optional($invoice->paid_at)->format('Y-m-d H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center">{{ __('No invoices yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
