@extends('layouts.admin')

@section('page-title')
    {{ __('Platform Dashboard') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Dashboard') }}</li>
@endsection

@section('content')
    @php
        $seatProgress = $metrics['purchased_seats'] > 0 ? min(100, round(($metrics['used_seats'] / $metrics['purchased_seats']) * 100)) : 0;
        $storageProgress = $metrics['purchased_storage_bytes'] > 0 ? min(100, round(($metrics['used_storage_bytes'] / $metrics['purchased_storage_bytes']) * 100)) : 0;
        $lifecycle = $metrics['lifecycle'];
        $tenantCount = max((int) $metrics['tenant_count'], 1);
    @endphp

    <div class="saas-dashboard mt-md-3 mt-2">
        <div class="saas-hero card border-0 mb-4 saas-platform-hero">
            <div class="card-body">
                <div class="row g-4 align-items-start">
                    <div class="col-xl-5">
                        <span class="saas-kicker">{{ __('Platform Control Plane') }}</span>
                        <h2 class="saas-hero-title">{{ __('Monitor tenant health, billing risk, and capacity growth from one SaaS view.') }}</h2>
                        <p class="saas-hero-copy">
                            {{ __('This dashboard tracks subscription posture, pooled seat consumption, storage usage, and manager-request pressure across every tenant on the platform.') }}
                        </p>
                        <div class="saas-quick-actions">
                            <a href="{{ route('platform.tenants.index') }}" class="btn btn-primary">
                                <i class="ti ti-building-community me-1"></i>{{ __('Review Tenants') }}
                            </a>
                            <a href="{{ route('platform.plans.index') }}" class="btn btn-outline-light">
                                <i class="ti ti-receipt-2 me-1"></i>{{ __('Manage Plans') }}
                            </a>
                            <a href="{{ route('platform.settings.index') }}" class="btn btn-outline-light">
                                <i class="ti ti-settings me-1"></i>{{ __('Configure Stripe') }}
                            </a>
                        </div>
                    </div>
                    <div class="col-xl-7">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="saas-metric-card saas-metric-card-dark">
                                    <span class="saas-metric-label">{{ __('Seat Consumption') }}</span>
                                    <div class="saas-metric-value">{{ $metrics['used_seats'] }} / {{ $metrics['purchased_seats'] }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Available Seats') }}</span>
                                        <strong>{{ $metrics['available_seats'] }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar" style="width: {{ $seatProgress }}%"></div>
                                    </div>
                                    <div class="saas-inline-stats">
                                        <span>{{ __('Allocated Employee Seats') }}: {{ $metrics['allocated_employee_seats'] }}</span>
                                        <span>{{ __('Pending Manager Requests') }}: {{ $metrics['pending_manager_requests'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="saas-metric-card">
                                    <span class="saas-metric-label">{{ __('Storage Consumption') }}</span>
                                    <div class="saas-metric-value">{{ formatStorageSize($metrics['used_storage_bytes']) }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Purchased Capacity') }}</span>
                                        <strong>{{ formatStorageSize($metrics['purchased_storage_bytes']) }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar saas-progress-bar-info" style="width: {{ $storageProgress }}%"></div>
                                    </div>
                                    <div class="saas-inline-stats">
                                        <span>{{ __('Failed Payments') }}: {{ $metrics['failed_payments'] }}</span>
                                        <span>{{ __('Pending Billing Events') }}: {{ $metrics['pending_billing_events'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Tenants') }}</small>
                                    <h3>{{ $metrics['tenant_count'] }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Active Subscriptions') }}</small>
                                    <h3>{{ $metrics['active_subscriptions'] }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Active Plans') }}</small>
                                    <h3>{{ $metrics['plan_count'] }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Top-Up Products') }}</small>
                                    <h3>{{ $metrics['top_up_count'] }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('MRR Proxy') }}</small>
                                    <h3>{{ number_format((float) $metrics['mrr_estimate'], 2) }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Billed Revenue') }}</small>
                                    <h3>{{ number_format((float) $metrics['billed_revenue_total'], 2) }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Trials / Expiring') }}</small>
                                    <h3>{{ $metrics['trialing_subscriptions'] }} / {{ $metrics['expiring_trials'] }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Renewals Soon') }}</small>
                                    <h3>{{ $metrics['expiring_renewals'] }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Sync-Issue Tenants') }}</small>
                                    <h3>{{ $metrics['sync_issue_tenants'] }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Checkout-Ready Plans') }}</small>
                                    <h3>{{ $metrics['checkout_ready_plans'] }} / {{ $catalog['plans']->count() }}</h3>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="saas-mini-card">
                                    <small>{{ __('Checkout-Ready Top-Ups') }}</small>
                                    <h3>{{ $metrics['checkout_ready_top_ups'] }} / {{ $catalog['top_ups']->count() }}</h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if (!$metrics['stripe_configured'])
            <div class="alert alert-warning mb-4" role="alert">
                {{ __('Stripe self-serve checkout is not fully configured yet. Add the platform Stripe keys and plan or top-up Stripe price IDs from Platform Settings and the catalog pages.') }}
            </div>
        @endif

        <div class="row g-3 mb-4">
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Billing Pressure') }}</h5>
                        <p class="text-muted mb-0">{{ __('Watch the items most likely to require operator intervention.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Pending Billing Events') }}</span>
                            <strong>{{ $metrics['pending_billing_events'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Failed Payments') }}</span>
                            <strong>{{ $metrics['failed_payments'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Pending Manager Requests') }}</span>
                            <strong>{{ $metrics['pending_manager_requests'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Open Invoices') }}</span>
                            <strong>{{ $metrics['open_invoices'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Capacity Posture') }}</h5>
                        <p class="text-muted mb-0">{{ __('Platform-wide licensed usage across all active tenants.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Used Seats') }}</span>
                            <strong>{{ $metrics['used_seats'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Available Seats') }}</span>
                            <strong>{{ $metrics['available_seats'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Allocated Employee Seats') }}</span>
                            <strong>{{ $metrics['allocated_employee_seats'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Storage Used') }}</span>
                            <strong>{{ formatStorageSize($metrics['used_storage_bytes']) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Quick Actions') }}</h5>
                        <p class="text-muted mb-0">{{ __('Jump into the two SaaS areas you will use most often.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-action-grid">
                            <a href="{{ route('platform.tenants.index') }}" class="saas-action-chip">
                                <i class="ti ti-building-community"></i>
                                <span>{{ __('Tenants') }}</span>
                            </a>
                            <a href="{{ route('platform.plans.index') }}" class="saas-action-chip">
                                <i class="ti ti-cards"></i>
                                <span>{{ __('Plans') }}</span>
                            </a>
                            <a href="{{ route('platform.top-up-products.index') }}" class="saas-action-chip">
                                <i class="ti ti-package"></i>
                                <span>{{ __('Top-Ups') }}</span>
                            </a>
                            <a href="{{ route('platform.billing.failed-payments') }}" class="saas-action-chip">
                                <i class="ti ti-credit-card-off"></i>
                                <span>{{ __('Failed Payments') }}</span>
                            </a>
                            <a href="{{ route('platform.analytics.index') }}" class="saas-action-chip">
                                <i class="ti ti-chart-bar"></i>
                                <span>{{ __('Analytics') }}</span>
                            </a>
                            <a href="{{ route('platform.settings.index') }}" class="saas-action-chip">
                                <i class="ti ti-settings"></i>
                                <span>{{ __('Settings') }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-8">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Tenant Lifecycle State') }}</h5>
                        <p class="text-muted mb-0">{{ __('Track where every tenant sits in onboarding, billing, or suspension flow.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Draft') }}</small><h4 class="mb-0">{{ $lifecycle['draft'] }}</h4></div></div>
                            <div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Trial Active') }}</small><h4 class="mb-0">{{ $lifecycle['trial_active'] }}</h4></div></div>
                            <div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Payment Pending') }}</small><h4 class="mb-0">{{ $lifecycle['payment_pending'] }}</h4></div></div>
                            <div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Active') }}</small><h4 class="mb-0">{{ $lifecycle['active'] }}</h4></div></div>
                            <div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Past Due') }}</small><h4 class="mb-0">{{ $lifecycle['past_due'] }}</h4></div></div>
                            <div class="col-md-4"><div class="border rounded p-3 h-100"><small class="text-muted">{{ __('Suspended / Cancelled') }}</small><h4 class="mb-0">{{ $lifecycle['suspended'] + $lifecycle['cancelled'] }}</h4></div></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Operator Watchlist') }}</h5>
                        <p class="text-muted mb-0">{{ __('These counts are the fastest indicators of action needed.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Expiring Trials (7d)') }}</span>
                            <strong>{{ $metrics['expiring_trials'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Renewals Due Soon (7d)') }}</span>
                            <strong>{{ $metrics['expiring_renewals'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Paid Invoices') }}</span>
                            <strong>{{ $metrics['paid_invoices'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Tenants With Sync Issues') }}</span>
                            <strong>{{ $metrics['sync_issue_tenants'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Onboarding Completion') }}</h5>
                        <p class="text-muted mb-0">{{ __('Track how far tenants have progressed through the SaaS activation journey.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Owner Created') }}</span>
                            <strong>{{ $onboardingCounts['owner_created'] }} / {{ $metrics['tenant_count'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('First Studio Created') }}</span>
                            <strong>{{ $onboardingCounts['first_studio_created'] }} / {{ $metrics['tenant_count'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('First Manager Created') }}</span>
                            <strong>{{ $onboardingCounts['first_studio_manager_created'] }} / {{ $metrics['tenant_count'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Seat Allocation Complete') }}</span>
                            <strong>{{ $onboardingCounts['first_seat_allocation_completed'] }} / {{ $metrics['tenant_count'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('First Payment Completed') }}</span>
                            <strong>{{ $onboardingCounts['first_payment_completed'] }} / {{ $metrics['tenant_count'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Lifecycle Pressure Queue') }}</h5>
                        <p class="text-muted mb-0">{{ __('These tenants are the ones most likely to need operator follow-up next.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Payment Pending') }}</span>
                            <strong>{{ $metrics['payment_pending_tenants'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Past Due') }}</span>
                            <strong>{{ $metrics['past_due_tenants'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Suspended') }}</span>
                            <strong>{{ $metrics['suspended_tenants'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Cancelled') }}</span>
                            <strong>{{ $metrics['cancelled_tenants'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Trial To Paid Conversions') }}</span>
                            <strong>{{ $metrics['trial_conversion_count'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Catalog Snapshot') }}</h5>
                        <p class="text-muted mb-0">{{ __('A quick read on what the self-serve catalog currently exposes to tenants.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Active Plans') }}</span>
                            <strong>{{ $catalog['plans']->count() }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Seat Top-Ups') }}</span>
                            <strong>{{ $catalog['top_ups']->where('type', 'seat')->count() }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Storage Top-Ups') }}</span>
                            <strong>{{ $catalog['top_ups']->where('type', 'storage')->count() }}</strong>
                        </div>
                        <div class="mt-3">
                            <small class="text-muted d-block mb-2">{{ __('Plan Mix') }}</small>
                            <div class="d-flex flex-wrap gap-2">
                                @forelse ($planMix as $planName => $planCount)
                                    <span class="saas-pill saas-pill-secondary">{{ $planName }}: {{ $planCount }}</span>
                                @empty
                                    <span class="text-muted">{{ __('No active plan mix yet.') }}</span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h5 class="mb-1">{{ __('Tenant Overview') }}</h5>
                    <p class="text-muted mb-0">{{ __('Summary of plan, utilization, and sync health across the tenant base.') }}</p>
                </div>
                <a href="{{ route('platform.tenants.index') }}" class="btn btn-sm btn-primary">{{ __('View All') }}</a>
            </div>
            <div class="card-body table-border-style">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Tenant') }}</th>
                                <th>{{ __('Owner') }}</th>
                                <th>{{ __('Lifecycle') }}</th>
                                <th>{{ __('Plan') }}</th>
                                <th>{{ __('Renews / Trial') }}</th>
                                <th>{{ __('Users') }}</th>
                                <th>{{ __('Seats') }}</th>
                                <th>{{ __('Storage') }}</th>
                                <th>{{ __('Requests') }}</th>
                                <th>{{ __('Health') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tenants as $tenant)
                                @php($summary = $tenantSummaries[$tenant->id])
                                @php($issueCount = $summary['diagnostics']['users_missing_manager_assignment'] + $summary['diagnostics']['users_with_inactive_or_invalid_manager'] + $summary['diagnostics']['allocation_overflow_cases'] + ($summary['diagnostics']['seat_summary_mismatch'] ? 1 : 0))
                                <tr>
                                    <td>
                                        <a href="{{ route('platform.tenants.show', $tenant) }}" class="fw-semibold">{{ $tenant->name }}</a>
                                    </td>
                                    <td>{{ $tenant->owner?->email ?? '-' }}</td>
                                    <td><span class="saas-pill saas-pill-{{ in_array($summary['lifecycle_status'], ['active', 'trial_active'], true) ? 'success' : ($summary['lifecycle_status'] === 'payment_pending' ? 'warning' : 'secondary') }}">{{ str_replace('_', ' ', ucfirst($summary['lifecycle_status'])) }}</span></td>
                                    <td>{{ $summary['plan_name'] }}</td>
                                    <td>
                                        @if ($summary['subscription_status'] === 'trialing' && $summary['trial_ends_at'])
                                            {{ __('Trial ends') }}<br><small class="text-muted">{{ $summary['trial_ends_at']->format('Y-m-d') }}</small>
                                        @elseif ($summary['renews_at'])
                                            {{ __('Renews') }}<br><small class="text-muted">{{ $summary['renews_at']->format('Y-m-d') }}</small>
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td>{{ $summary['user']['all_users'] }} / {{ $summary['user']['licensed_active_users'] }}<br><small class="text-muted">{{ __('All / Licensed') }}</small></td>
                                    <td>{{ $summary['seat']['used'] }} / {{ $summary['seat']['purchased'] }}</td>
                                    <td>{{ formatStorageSize($summary['storage']['used_bytes']) }} / {{ formatStorageSize($summary['storage']['purchased_bytes']) }}</td>
                                    <td>{{ $summary['pending_seat_request_count'] }}</td>
                                    <td>
                                        <span class="saas-pill saas-pill-{{ $issueCount > 0 ? 'warning' : 'success' }}">
                                            {{ $issueCount > 0 ? __('Issues: :count', ['count' => $issueCount]) : __('Healthy') }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="text-center">{{ __('No tenants found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-1">{{ __('Recent Invoices') }}</h5>
                        <p class="text-muted mb-0">{{ __('Issued invoices across the tenant base, including unpaid pressure.') }}</p>
                    </div>
                    <div class="card-body table-border-style">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Tenant') }}</th>
                                        <th>{{ __('Invoice') }}</th>
                                        <th>{{ __('Plan') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Total') }}</th>
                                        <th>{{ __('Due') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentInvoices as $invoice)
                                        <tr>
                                            <td>{{ $invoice->tenant?->name ?? '-' }}</td>
                                            <td>{{ $invoice->number }}</td>
                                            <td>{{ $invoice->subscription?->plan?->name ?? '-' }}</td>
                                            <td>
                                                <span class="saas-pill saas-pill-{{ in_array($invoice->status, ['paid'], true) ? 'success' : (in_array($invoice->status, ['overdue'], true) ? 'danger' : 'warning') }}">
                                                    {{ ucfirst($invoice->status) }}
                                                </span>
                                            </td>
                                            <td>{{ strtoupper($invoice->currency) }} {{ number_format((float) $invoice->total_amount, 2) }}</td>
                                            <td>{{ optional($invoice->due_at)->format('Y-m-d') ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center">{{ __('No invoices recorded yet.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-6">
                <div class="card h-100">
                    <div class="card-header">
                        <h5 class="mb-1">{{ __('Recent Seat Requests') }}</h5>
                        <p class="text-muted mb-0">{{ __('The latest manager capacity requests entering the tenant-owner workflow.') }}</p>
                    </div>
                    <div class="card-body table-border-style">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ __('Tenant') }}</th>
                                        <th>{{ __('Studio Manager') }}</th>
                                        <th>{{ __('Requested') }}</th>
                                        <th>{{ __('Status') }}</th>
                                        <th>{{ __('Reason') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentSeatRequests as $seatRequest)
                                        <tr>
                                            <td>{{ $seatRequest->tenant?->name ?? '-' }}</td>
                                            <td>{{ $seatRequest->studioAdmin?->name ?? '-' }}</td>
                                            <td>{{ $seatRequest->requested_employee_seats }}</td>
                                            <td>
                                                <span class="saas-pill saas-pill-{{ $seatRequest->status === 'approved' ? 'success' : ($seatRequest->status === 'rejected' ? 'danger' : 'warning') }}">
                                                    {{ ucfirst($seatRequest->status) }}
                                                </span>
                                            </td>
                                            <td>{{ \Illuminate\Support\Str::limit($seatRequest->reason ?: '-', 40) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center">{{ __('No seat requests recorded yet.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-1">{{ __('Recent Billing Transactions') }}</h5>
                <p class="text-muted mb-0">{{ __('Latest payment outcomes flowing through subscription fulfillment.') }}</p>
            </div>
            <div class="card-body table-border-style">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>{{ __('Tenant') }}</th>
                                <th>{{ __('Type') }}</th>
                                <th>{{ __('Plan') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th>{{ __('Paid At') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentTransactions as $transaction)
                                <tr>
                                    <td>{{ $transaction->tenant?->name ?? '-' }}</td>
                                    <td>{{ ucfirst(str_replace('_', ' ', $transaction->transaction_type ?: 'subscription')) }}</td>
                                    <td>{{ $transaction->plan?->name ?? $transaction->topUpProduct?->name ?? '-' }}</td>
                                    <td>{{ strtoupper($transaction->currency) }} {{ number_format((float) $transaction->amount, 2) }}</td>
                                    <td>
                                        <span class="saas-pill saas-pill-{{ $transaction->status === 'failed' ? 'danger' : ($transaction->status === 'paid' ? 'success' : 'warning') }}">
                                            {{ ucfirst($transaction->status) }}
                                        </span>
                                    </td>
                                    <td>{{ optional($transaction->paid_at)->format('Y-m-d H:i') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center">{{ __('No transactions recorded yet.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
