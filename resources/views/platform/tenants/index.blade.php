@extends('layouts.admin')

@section('page-title')
    {{ __('Tenants') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Tenants') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Tenant') }}</th>
                            <th>{{ __('Owner') }}</th>
                            <th>{{ __('Lifecycle') }}</th>
                            <th>{{ __('Plan') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Seats Used') }}</th>
                            <th>{{ __('Employee Seats Allocated') }}</th>
                            <th>{{ __('Seat Pool Free') }}</th>
                            <th>{{ __('Storage Used') }}</th>
                            <th>{{ __('Health') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tenants as $tenant)
                            <tr>
                                <td>
                                    <a href="{{ route('platform.tenants.show', $tenant) }}">{{ $tenant->name }}</a>
                                    <div class="text-muted small">
                                        {{ __('All users') }}: {{ $tenantSummaries[$tenant->id]['user']['all_users'] }}
                                        |
                                        {{ __('Licensed active') }}: {{ $tenantSummaries[$tenant->id]['user']['licensed_active_users'] }}
                                    </div>
                                </td>
                                <td>{{ $tenant->owner?->email ?? '-' }}</td>
                                <td>
                                    @php($lifecycleStatus = $tenantSummaries[$tenant->id]['lifecycle_status'])
                                    <span class="badge {{ in_array($lifecycleStatus, ['active']) ? 'bg-success' : (in_array($lifecycleStatus, ['trial_active', 'payment_pending']) ? 'bg-warning text-dark' : 'bg-danger') }}">
                                        {{ str_replace('_', ' ', ucfirst($lifecycleStatus)) }}
                                    </span>
                                </td>
                                <td>{{ $tenantSummaries[$tenant->id]['plan_name'] }}</td>
                                <td>{{ ucfirst($tenantSummaries[$tenant->id]['subscription_status']) }}</td>
                                <td>{{ $tenantSummaries[$tenant->id]['seat']['used'] }} / {{ $tenantSummaries[$tenant->id]['seat']['purchased'] }}</td>
                                <td>{{ $tenantSummaries[$tenant->id]['seat']['allocated_employee_seats'] }}</td>
                                <td>{{ $tenantSummaries[$tenant->id]['seat']['allocatable_employee_seats'] }}</td>
                                <td>{{ formatStorageSize($tenantSummaries[$tenant->id]['storage']['used_bytes']) }} / {{ formatStorageSize($tenantSummaries[$tenant->id]['storage']['purchased_bytes']) }}</td>
                                <td>
                                    <span class="badge {{ $tenantSummaries[$tenant->id]['issue_count'] > 0 ? 'bg-warning text-dark' : 'bg-success' }}">
                                        {{ $tenantSummaries[$tenant->id]['issue_count'] > 0 ? __('Issues: :count', ['count' => $tenantSummaries[$tenant->id]['issue_count']]) : __('Healthy') }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="text-center">{{ __('No tenants found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
