@extends('layouts.admin')

@section('page-title')
    {{ __('Analytics') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Analytics') }}</li>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">{{ __('Trials & Conversion') }}</h5></div>
                <div class="card-body">
                    <div class="saas-breakdown-row"><span>{{ __('Tenants in Trial') }}</span><strong>{{ $metrics['trialing_subscriptions'] }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Expiring in 7 Days') }}</span><strong>{{ $metrics['expiring_trials'] }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Converted Trials') }}</span><strong>{{ $metrics['trial_conversion_count'] }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Suspended Tenants') }}</span><strong>{{ $metrics['suspended_tenants'] }}</strong></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">{{ __('Revenue & Catalog') }}</h5></div>
                <div class="card-body">
                    <div class="saas-breakdown-row"><span>{{ __('MRR Proxy') }}</span><strong>{{ number_format((float) $metrics['mrr_estimate'], 2) }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Billed Revenue') }}</span><strong>{{ number_format((float) $metrics['billed_revenue_total'], 2) }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Checkout-Ready Plans') }}</span><strong>{{ $metrics['checkout_ready_plans'] }} / {{ $catalog['plans']->count() }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Checkout-Ready Top-Ups') }}</span><strong>{{ $metrics['checkout_ready_top_ups'] }} / {{ $catalog['top_ups']->count() }}</strong></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="mb-0">{{ __('Capacity & Health') }}</h5></div>
                <div class="card-body">
                    <div class="saas-breakdown-row"><span>{{ __('Used Seats') }}</span><strong>{{ $metrics['used_seats'] }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Storage Used') }}</span><strong>{{ formatStorageSize($metrics['used_storage_bytes']) }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Pending Manager Requests') }}</span><strong>{{ $metrics['pending_manager_requests'] }}</strong></div>
                    <div class="saas-breakdown-row"><span>{{ __('Sync-Issue Tenants') }}</span><strong>{{ $metrics['sync_issue_tenants'] }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Revenue by Month') }}</h5></div>
                <div class="card-body">
                    @forelse ($revenueByMonth as $month => $amount)
                        <div class="saas-breakdown-row">
                            <span>{{ $month }}</span>
                            <strong>{{ number_format((float) $amount, 2) }}</strong>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('No paid transactions recorded yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Active Plan Distribution') }}</h5></div>
                <div class="card-body">
                    @forelse ($planMix as $planName => $count)
                        <div class="saas-breakdown-row">
                            <span>{{ $planName }}</span>
                            <strong>{{ $count }}</strong>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('No active plan distribution yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Top-Up Purchase Mix') }}</h5></div>
                <div class="card-body">
                    @forelse ($topUpMix as $name => $count)
                        <div class="saas-breakdown-row">
                            <span>{{ $name }}</span>
                            <strong>{{ $count }}</strong>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('No top-up purchases recorded yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Recent Tenant Lifecycle Changes') }}</h5></div>
                <div class="card-body">
                    @forelse ($recentLifecycleChanges as $tenant)
                        <div class="saas-breakdown-row">
                            <span>{{ $tenant->name }} <small class="text-muted d-block">{{ $tenant->owner?->email ?? '-' }}</small></span>
                            <strong>{{ str_replace('_', ' ', ucfirst($tenant->lifecycle_status ?: 'draft')) }}</strong>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('No lifecycle changes yet.') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Seat & Storage Pressure by Tenant') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Tenant') }}</th>
                            <th>{{ __('Plan') }}</th>
                            <th>{{ __('Seats') }}</th>
                            <th>{{ __('Storage') }}</th>
                            <th>{{ __('Diagnostics') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $tenant)
                            @php($summary = $tenantSummaries[$tenant->id] ?? null)
                            <tr>
                                <td>{{ $tenant->name }}</td>
                                <td>{{ $summary['plan_name'] ?? __('No active plan') }}</td>
                                <td>{{ $summary['seat']['used'] ?? 0 }} / {{ $summary['seat']['purchased'] ?? 0 }}</td>
                                <td>{{ formatStorageSize($summary['storage']['used_bytes'] ?? 0) }} / {{ formatStorageSize($summary['storage']['purchased_bytes'] ?? 0) }}</td>
                                <td>{{ $summary['issue_count'] ?? 0 }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center">{{ __('No tenants found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
