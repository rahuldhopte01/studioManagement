@extends('layouts.admin')

@section('page-title')
    {{ __('Dashboard') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Home') }}</li>
@endsection

@section('content')
    @php
        $seatProgress = $subscriptionSummary['seat_limit'] > 0 ? min(100, round(($subscriptionSummary['seat_usage'] / $subscriptionSummary['seat_limit']) * 100)) : 0;
        $storageProgress = $subscriptionSummary['storage_limit_bytes'] > 0 ? min(100, round(($subscriptionSummary['storage_used_bytes'] / $subscriptionSummary['storage_limit_bytes']) * 100)) : 0;
        $allocatedProgress = $subscriptionSummary['seat_limit'] > 0 ? min(100, round(($subscriptionSummary['allocated_employee_seats'] / $subscriptionSummary['seat_limit']) * 100)) : 0;
        $syncIssueCount = $subscriptionSummary['users_missing_manager_assignment'] + $subscriptionSummary['users_with_inactive_or_invalid_manager'] + $subscriptionSummary['allocation_overflow_cases'] + (($subscriptionSummary['seat_summary_mismatch'] ?? false) ? 1 : 0);
        $syncTone = $syncIssueCount > 0 ? 'warning' : 'success';
    @endphp

    <div class="saas-dashboard dashboard-page mt-md-3 mt-2">
        <div class="saas-hero card border-0 mb-4">
            <div class="card-body">
                <div class="row g-4 align-items-start">
                    <div class="col-xl-5">
                        <span class="saas-kicker">{{ __('Tenant Command Center') }}</span>
                        <h2 class="saas-hero-title">{{ __('Keep seats, storage, and operations in one place.') }}</h2>
                        <p class="saas-hero-copy">
                            {{ __('Your tenant dashboard now combines subscription health, team allocation, and ticket operations so you can make capacity decisions without leaving the admin workspace.') }}
                        </p>
                        <div class="saas-quick-actions">
                            <a href="{{ route('admin.billing.index') }}" class="btn btn-primary">
                                <i class="ti ti-credit-card me-1"></i>{{ __('Open Billing') }}
                            </a>
                            <a href="{{ route('admin.users') }}" class="btn btn-outline-light">
                                <i class="ti ti-users me-1"></i>{{ __('Manage Users') }}
                            </a>
                            <a href="{{ route('admin.seat-requests.index') }}" class="btn btn-outline-light">
                                <i class="ti ti-arrows-transfer-up-down me-1"></i>{{ __('Review Seat Requests') }}
                            </a>
                        </div>
                    </div>
                    <div class="col-xl-7">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="saas-metric-card saas-metric-card-dark">
                                    <span class="saas-metric-label">{{ __('Active Plan') }}</span>
                                    <div class="saas-metric-value">{{ $subscriptionSummary['plan_name'] }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Seats Used') }}</span>
                                        <strong>{{ $subscriptionSummary['seat_usage'] }} / {{ $subscriptionSummary['seat_limit'] }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar" style="width: {{ $seatProgress }}%"></div>
                                    </div>
                                    <div class="saas-inline-stats">
                                        <span>{{ __('Managers') }}: {{ $subscriptionSummary['manager_seats_used'] }}</span>
                                        <span>{{ __('Employees') }}: {{ $subscriptionSummary['employee_seats_used'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="saas-metric-card">
                                    <span class="saas-metric-label">{{ __('Storage Health') }}</span>
                                    <div class="saas-metric-value">{{ formatStorageSize($subscriptionSummary['storage_used_bytes']) }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Available Capacity') }}</span>
                                        <strong>{{ formatStorageSize($subscriptionSummary['storage_remaining_bytes']) }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar saas-progress-bar-info" style="width: {{ $storageProgress }}%"></div>
                                    </div>
                                    <div class="saas-inline-stats">
                                        <span>{{ __('Purchased') }}: {{ formatStorageSize($subscriptionSummary['storage_limit_bytes']) }}</span>
                                        <span>{{ __('Pending Requests') }}: {{ $subscriptionSummary['pending_seat_requests'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="saas-metric-card">
                                    <span class="saas-metric-label">{{ __('Allocation Pool') }}</span>
                                    <div class="saas-metric-value">{{ $subscriptionSummary['allocated_employee_seats'] }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Unallocated Pool') }}</span>
                                        <strong>{{ $subscriptionSummary['allocatable_employee_seats'] }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar saas-progress-bar-warning" style="width: {{ $allocatedProgress }}%"></div>
                                    </div>
                                    <div class="saas-inline-stats">
                                        <span>{{ __('Licensed Active') }}: {{ $subscriptionSummary['licensed_active_users'] }}</span>
                                        <span>{{ __('Disabled') }}: {{ $subscriptionSummary['disabled_or_unlicensed_users'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="saas-metric-card">
                                    <div class="d-flex justify-content-between align-items-start gap-3">
                                        <div>
                                            <span class="saas-metric-label">{{ __('Sync Diagnostics') }}</span>
                                            <div class="saas-metric-value">{{ $syncIssueCount }}</div>
                                        </div>
                                        <span class="saas-pill saas-pill-{{ $syncTone }}">
                                            {{ $syncIssueCount > 0 ? __('Attention Needed') : __('Healthy') }}
                                        </span>
                                    </div>
                                    <ul class="saas-diagnostic-list mb-0">
                                        <li>
                                            <span>{{ __('Missing Manager Assignment') }}</span>
                                            <strong>{{ $subscriptionSummary['users_missing_manager_assignment'] }}</strong>
                                        </li>
                                        <li>
                                            <span>{{ __('Invalid Manager Links') }}</span>
                                            <strong>{{ $subscriptionSummary['users_with_inactive_or_invalid_manager'] }}</strong>
                                        </li>
                                        <li>
                                            <span>{{ __('Allocation Overflow') }}</span>
                                            <strong>{{ $subscriptionSummary['allocation_overflow_cases'] }}</strong>
                                        </li>
                                        <li>
                                            <span>{{ __('Seat Summary Mismatch') }}</span>
                                            <strong>{{ ($subscriptionSummary['seat_summary_mismatch'] ?? false) ? __('Yes') : __('No') }}</strong>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xxl-3 col-md-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('All Tenant Users') }}</small>
                        <h3>{{ $subscriptionSummary['all_users'] }}</h3>
                        <p>{{ __('Full roster across all studios and roles.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-primary-subtle text-primary">
                        <i class="ti ti-users"></i>
                    </div>
                </div>
            </div>
            <div class="col-xxl-3 col-md-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('Licensed Active Users') }}</small>
                        <h3>{{ $subscriptionSummary['licensed_active_users'] }}</h3>
                        <p>{{ __('Seat-consuming studio managers and employees.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-success-subtle text-success">
                        <i class="ti ti-badge"></i>
                    </div>
                </div>
            </div>
            <div class="col-xxl-3 col-md-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('Available Seats') }}</small>
                        <h3>{{ $subscriptionSummary['seat_available'] }}</h3>
                        <p>{{ __('Ready for new managers or employees.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-warning-subtle text-warning">
                        <i class="ti ti-user-plus"></i>
                    </div>
                </div>
            </div>
            <div class="col-xxl-3 col-md-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('Pending Seat Requests') }}</small>
                        <h3>{{ $subscriptionSummary['pending_seat_requests'] }}</h3>
                        <p>{{ __('Manager capacity requests waiting for action.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-danger-subtle text-danger">
                        <i class="ti ti-alert-circle"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('User Mix') }}</h5>
                        <p class="text-muted mb-0">{{ __('Live role split across the licensed tenant roster.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Studio Managers') }}</span>
                            <strong>{{ $subscriptionSummary['studio_admin_users'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Employees') }}</span>
                            <strong>{{ $subscriptionSummary['employee_users'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Disabled / No Login') }}</span>
                            <strong>{{ $subscriptionSummary['disabled_or_unlicensed_users'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Allocation Watch') }}</h5>
                        <p class="text-muted mb-0">{{ __('Pool distribution between manager allocations and remaining tenant capacity.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Allocated Employee Seats') }}</span>
                            <strong>{{ $subscriptionSummary['allocated_employee_seats'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Unallocated Pool') }}</span>
                            <strong>{{ $subscriptionSummary['allocatable_employee_seats'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Managers Consuming Seats') }}</span>
                            <strong>{{ $subscriptionSummary['manager_seats_used'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Quick Actions') }}</h5>
                        <p class="text-muted mb-0">{{ __('Jump directly to the tenant areas you use most.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-action-grid">
                            <a href="{{ route('admin.users') }}" class="saas-action-chip">
                                <i class="ti ti-users"></i>
                                <span>{{ __('Users') }}</span>
                            </a>
                            <a href="{{ route('admin.studios.index') }}" class="saas-action-chip">
                                <i class="ti ti-building-community"></i>
                                <span>{{ __('Studios') }}</span>
                            </a>
                            <a href="{{ route('admin.billing.index') }}" class="saas-action-chip">
                                <i class="ti ti-receipt"></i>
                                <span>{{ __('Billing') }}</span>
                            </a>
                            <a href="#" class="saas-action-chip cp_link" data-link="{{ url(\Auth::user()->slug . '/') }}">
                                <i class="ti ti-copy"></i>
                                <span>{{ __('Ticket Link') }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-page-wrp row-gap-1 row mb-4">
            <div class="col-xxl-4 col-12">
                <div class="card create-tickets">
                    <div class="card-body">
                        <img src="{{ asset('assets/images/dashboard/dashboard-card-bg1.png') }}" alt="background-image"
                            class="create-ticked-card-bg">
                        <div class="card-content d-flex align-items-sm-center gap-sm-4 flex-sm-row flex-column gap-3">
                            <div class="card-content-left flex-1">
                                <p>{{ __('Did you know that you can quickly Create your Ticket by using this link.') }}</p>
                                <div class="btn-wrp">
                                    <a href="#" class="btn p-2 btn-sm btn-primary btn-icon cp_link"
                                        data-link="{{ url(\Auth::user()->slug . '/') }}">
                                        <i class="ti ti-copy"></i>
                                        {{ __('Create Ticket') }}
                                    </a>
                                </div>
                            </div>
                            <div class="card-content-right">
                                <div class="card-icon">
                                    <svg width="48" height="49" viewBox="0 0 48 49" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M44.0089 29.548C40.073 27.6915 32.944 31.6273 27.3001 34.8206C24.998 36.083 22.8444 37.2712 21.879 37.494C20.9879 37.6425 20.2453 37.494 19.6512 37.1227C18.9086 36.6028 18.5373 35.7117 18.3145 35.1919C18.7601 35.0434 19.3542 34.8948 20.0225 34.8948C25.5178 34.672 28.9339 32.7413 29.0081 29.8451C29.0081 28.8054 28.7111 27.9885 28.0427 27.3944C27.0031 26.5033 25.5178 26.6518 25.3693 26.7261C25.2951 26.7261 20.4681 27.3944 17.5719 27.0231H17.3491C14.3787 26.6518 11.8538 26.3548 9.25463 29.9193C7.10106 32.8155 3.61078 32.3699 3.46226 32.3699C3.23948 32.3699 3.01669 32.3699 2.86817 32.5185C2.71965 32.667 2.64539 32.8898 2.64539 33.1126V44.4745C2.64539 44.8458 2.94243 45.1429 3.31374 45.2171L17.8689 46.7766C18.3888 46.8509 18.8343 46.8509 19.3542 46.8509C21.9533 46.8509 24.4782 46.1083 26.706 44.6973L44.3059 33.5581C45.0485 33.1126 45.4198 32.2957 45.3456 31.4788C45.2713 30.5877 44.7515 29.8451 44.0089 29.548Z" fill="#0CAF60"/>
                                        <path d="M13.1162 22.7902H34.5777V21.305V20.1911C34.5777 19.8198 34.8748 19.4484 35.3203 19.4484C35.7659 19.4484 36.0629 19.8198 36.0629 20.1911V21.305V22.7902H40.3701C41.4097 22.7902 42.2266 21.9733 42.2266 20.9337V15.5869C42.2266 15.1413 41.8553 14.8443 41.484 14.8443C40.2216 14.8443 39.1077 13.8046 39.1077 12.4679C39.1077 11.1312 40.1473 10.1658 41.484 10.1658C41.8553 10.1658 42.2266 9.79449 42.2266 9.42319V4.07638C42.2266 3.03672 41.4097 2.21985 40.3701 2.21985H36.0629V3.70507V4.81899C36.0629 5.26456 35.7659 5.5616 35.3203 5.5616C34.8748 5.5616 34.5777 5.26456 34.5777 4.81899V3.70507V2.21985H13.1162C12.0766 2.21985 11.2597 3.03672 11.2597 4.07638V9.42319C11.2597 9.79449 11.631 10.1658 12.0023 10.1658C13.2648 10.1658 14.3044 11.2055 14.3044 12.4679C14.3044 13.7303 13.2648 14.8443 12.0023 14.8443C11.631 14.8443 11.2597 15.1413 11.2597 15.5869V20.9337C11.2597 21.9733 12.0766 22.7902 13.1162 22.7902Z" fill="#0CAF60"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-lg-3 col-sm-6 col-12">
                <div class="card total-category">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="bottom-img"><svg width="128" height="95" viewBox="0 0 128 95" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="102.001" height="83.0013" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 -2 110.038)" fill="#FF3A6E" fill-opacity="0.10" /><rect width="75.3406" height="61.3067" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 88 48.2542)" fill="#FF3A6E" fill-opacity="0.10" /></svg></div>
                        <div class="card-icon-wrp d-flex flex-wrap justify-content-between gap-2">
                            <div class="card-icon"><i class="ti ti-category-2"></i></div>
                            <h4 class="mb-0 h3">{{ $categories }}</h4>
                        </div>
                        <div class="card-content">
                            <h3 class="h4 mb-0">{{ __('Total Categories') }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-lg-3 col-sm-6 col-12">
                <div class="card open-tickets">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="bottom-img"><svg width="128" height="95" viewBox="0 0 128 95" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="102.001" height="83.0013" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 -2 110.038)" fill="#0dcaf0" fill-opacity="0.10" /><rect width="75.3406" height="61.3067" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 88 48.2542)" fill="#0dcaf0" fill-opacity="0.10" /></svg></div>
                        <div class="card-icon-wrp d-flex flex-wrap justify-content-between gap-2">
                            <div class="card-icon"><i class="ti ti-ticket"></i></div>
                            <h4 class="mb-0 h3">{{ $open_ticket }}</h4>
                        </div>
                        <div class="card-content">
                            <h3 class="h4 mb-0">{{ __('Open Tickets') }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-lg-3 col-sm-6 col-12">
                <div class="card close-tickets">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="bottom-img"><svg width="128" height="95" viewBox="0 0 128 95" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="102.001" height="83.0013" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 -2 110.038)" fill="#FFA21D" fill-opacity="0.10" /><rect width="75.3406" height="61.3067" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 88 48.2542)" fill="#FFA21D" fill-opacity="0.10" /></svg></div>
                        <div class="card-icon-wrp d-flex flex-wrap justify-content-between gap-2">
                            <div class="card-icon"><i class="ti ti-ticket-off"></i></div>
                            <h4 class="mb-0 h3">{{ $resolved_ticket ?? 0 }}</h4>
                        </div>
                        <div class="card-content">
                            <h3 class="h4 mb-0">{{ __('Resolved / History') }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-2 col-lg-3 col-sm-6 col-12">
                <div class="card total-agents">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="bottom-img"><svg width="128" height="95" viewBox="0 0 128 95" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="102.001" height="83.0013" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 -2 110.038)" fill="#5c60f5" fill-opacity="0.10" /><rect width="75.3406" height="61.3067" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 88 48.2542)" fill="#5c60f5" fill-opacity="0.10" /></svg></div>
                        <div class="card-icon-wrp d-flex flex-wrap justify-content-between gap-2">
                            <div class="card-icon"><i class="ti ti-users-group"></i></div>
                            <h4 class="mb-0 h3">{{ $agents }}</h4>
                        </div>
                        <div class="card-content">
                            <h3 class="h4 mb-0">{{ __('Total Agents') }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row d-flex">
            <div class="col-xxl-4 col-md-6 d-flex">
                <div class="card w-100">
                    <div class="card-header">
                        <h5>{{ __('Tickets by Category') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="categoryPie" class="h-100 d-flex align-items-center"></div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-4 col-md-6 d-flex">
                <div class="card w-100">
                    <div class="card-header">
                        <h5>{{ __('Tickets by Status') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="statusPie" class="h-100 d-flex align-items-center justify-content-center"></div>
                    </div>
                </div>
            </div>

            <div class="col-xxl-4 d-flex">
                <div class="card w-100">
                    <div class="card-header">
                        <h5>{{ __('Tickets by Priority') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="priorityPie" class="h-100 d-flex align-items-center"></div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>{{ __('Agent Wise Tickets') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="agentWiseTicketChart"></div>
                    </div>
                </div>
            </div>
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>{{ __('This Year Tickets') }}</h5>
                    </div>
                    <div class="card-body">
                        <div id="chartBar"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection


@push('scripts')
    <script src="{{ asset('assets/js/plugins/apexcharts.min.js') }}"></script>
    <script>
        $('.cp_link').on('click', function() {
            var value = $(this).attr('data-link');
            var $temp = $("<input>");
            $("body").append($temp);
            $temp.val(value).select();
            document.execCommand("copy");
            $temp.remove();
            show_toastr('Success', '{{ __('Link Copy on Clipboard') }}', 'success')
            window.open(value, '_blank');

        });
    </script>

    <script>
        (function() {
            var chartBarOptions = {
                series: [{
                    name: '{{ __('Tickets') }}',
                    data: {!! json_encode(array_values($monthData)) !!}
                }, ],

                chart: {
                    height: 300,
                    type: 'area',
                    dropShadow: {
                        enabled: true,
                        color: '#000',
                        top: 18,
                        left: 7,
                        blur: 10,
                        opacity: 0.2
                    },
                    toolbar: {
                        show: false
                    }
                },
                dataLabels: {
                    enabled: false
                },
                stroke: {
                    width: 2,
                    curve: 'smooth'
                },
                title: {
                    text: '',
                    align: 'left'
                },
                xaxis: {
                    categories: {!! json_encode(array_keys($monthData)) !!},
                    title: {
                        text: '{{ __('Months') }}'
                    }
                },
                colors: ['#ffa21d', '#FF3A6E'],

                grid: {
                    strokeDashArray: 4,
                },
                legend: {
                    show: false,
                },
                markers: {
                    size: 4,
                    colors: ['#ffa21d', '#FF3A6E'],
                    opacity: 0.9,
                    strokeWidth: 2,
                    hover: {
                        size: 7,
                    }
                },
                yaxis: {
                    title: {
                        text: '{{ __('Tickets') }}'
                    },
                    tickAmount: 3,
                }
            };
            var arChart = new ApexCharts(document.querySelector("#chartBar"), chartBarOptions);
            arChart.render();
        })();

        (function() {
            var options = {
                series: {!! json_encode($chartData['value']) !!},
                colors: {!! json_encode($chartData['color']) !!},
                chart: {
                    type: 'radialBar',
                },
                plotOptions: {
                    radialBar: {
                        dataLabels: {
                            name: {
                                fontSize: '22px',
                            },
                            value: {
                                fontSize: '16px',
                            },
                            total: {
                                show: true,
                                label: 'Total',
                                formatter: function(w) {
                                    var totalSum = w.globals.initialSeries.reduce(function(acc, value) {
                                        return acc + value;
                                    }, 0);
                                    return totalSum
                                }
                            }
                        }
                    }
                },
                labels: {!! json_encode($chartData['name']) !!},
                responsive: [{
                    breakpoint: 420,
                    options: {
                        chart: {
                            height: 250
                        }
                    }
                }, ]
            };

            var chart = new ApexCharts(document.querySelector("#categoryPie"), options);
            chart.render();

        })();

        var options = {
            series: {!! json_encode($statusData['value']) !!},
            chart: {
                type: 'pie',
                width: 380
            },
            labels: {!! json_encode($statusData['name']) !!},
            legend: {
                position: 'right',
                fontSize: '14px'
            },
            responsive: [{
                    breakpoint: 1024,
                    options: {
                        chart: {
                            width: 320
                        },
                        legend: {
                            position: 'bottom',
                            fontSize: '13px'
                        }
                    }
                },
                {
                    breakpoint: 768,
                    options: {
                        chart: {
                            width: 300
                        },
                        legend: {
                            position: 'bottom',
                            fontSize: '12px'
                        }
                    }
                },
                {
                    breakpoint: 480,
                    options: {
                        chart: {
                            width: 280
                        },
                        legend: {
                            position: 'bottom',
                            fontSize: '11px'
                        }
                    }
                }
            ]
        };

        var chart = new ApexCharts(document.querySelector("#statusPie"), options);
        chart.render();

        (function() {
            var priorityPieOptions = {
                chart: {
                    height: 200,
                    type: 'donut',
                },
                dataLabels: {
                    enabled: false,
                },
                plotOptions: {
                    pie: {
                        donut: {
                            size: '70%',
                        }
                    }
                },
                series: {!! json_encode($priorityData['value']) !!},
                labels: {!! json_encode($priorityData['name']) !!},
                legend: {
                    show: true
                }
            };
            var priorityPieChart = new ApexCharts(document.querySelector("#priorityPie"), priorityPieOptions);
            priorityPieChart.render();
        })();

        (function() {
            var agentWiseOptions = {
                series: [{
                    name: '{{ __('Tickets') }}',
                    data: {!! json_encode(array_values($totalTicketAgentWise)) !!}
                }],
                chart: {
                    type: 'bar',
                    height: 320,
                    toolbar: {
                        show: false
                    }
                },
                plotOptions: {
                    bar: {
                        borderRadius: 6,
                        columnWidth: '42%'
                    }
                },
                dataLabels: {
                    enabled: false
                },
                colors: ['#1f6feb'],
                xaxis: {
                    categories: {!! json_encode(array_keys($totalTicketAgentWise)) !!}
                }
            };

            var agentWiseChart = new ApexCharts(document.querySelector("#agentWiseTicketChart"), agentWiseOptions);
            agentWiseChart.render();
        })();
    </script>
@endpush
