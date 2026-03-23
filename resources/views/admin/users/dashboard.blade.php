@extends('layouts.admin')

@section('page-title')
    {{ __('Dashboard') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Home') }}</li>
@endsection

@section('content')
    @php
        $employeeProgress = $seatSummary['employee_limit'] > 0 ? min(100, round(($seatSummary['employee_used'] / $seatSummary['employee_limit']) * 100)) : 0;
        $tenantSeatProgress = $seatSummary['tenant_seat_limit'] > 0 ? min(100, round(($seatSummary['tenant_seat_used'] / $seatSummary['tenant_seat_limit']) * 100)) : 0;
        $storageProgress = $seatSummary['storage_limit_bytes'] > 0 ? min(100, round(($seatSummary['storage_used_bytes'] / $seatSummary['storage_limit_bytes']) * 100)) : 0;
    @endphp

    <div class="saas-dashboard dashboard-page mt-md-3 mt-2">
        <div class="saas-hero card border-0 mb-4 saas-hero-secondary">
            <div class="card-body">
                <div class="row g-4 align-items-start">
                    <div class="col-xl-5">
                        <span class="saas-kicker">{{ __('Studio Operations') }}</span>
                        <h2 class="saas-hero-title">{{ __('Manage team capacity and assigned ticket load from one branch view.') }}</h2>
                        <p class="saas-hero-copy">
                            {{ __('Your dashboard focuses on the people and tickets assigned to your studio. Allocation, storage pressure, and request actions stay visible without exposing wider tenant controls.') }}
                        </p>
                        <div class="saas-quick-actions">
                            <a href="{{ route('admin.users') }}" class="btn btn-primary">
                                <i class="ti ti-users me-1"></i>{{ __('Managed Employees') }}
                            </a>
                            <a href="{{ route('admin.seat-requests.mine') }}" class="btn btn-outline-light">
                                <i class="ti ti-arrow-up-right-circle me-1"></i>{{ __('Request More Seats') }}
                            </a>
                            <a href="{{ route('admin.new.chat') }}" class="btn btn-outline-light">
                                <i class="ti ti-message-circle me-1"></i>{{ __('Open Conversations') }}
                            </a>
                        </div>
                    </div>
                    <div class="col-xl-7">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="saas-metric-card saas-metric-card-dark">
                                    <span class="saas-metric-label">{{ __('Employee Allocation') }}</span>
                                    <div class="saas-metric-value">{{ $seatSummary['employee_used'] }} / {{ $seatSummary['employee_limit'] }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Available Slots') }}</span>
                                        <strong>{{ $seatSummary['employee_available'] }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar" style="width: {{ $employeeProgress }}%"></div>
                                    </div>
                                    <div class="saas-inline-stats">
                                        <span>{{ __('Assigned Employees') }}: {{ $seatSummary['assigned_users'] }}</span>
                                        <span>{{ __('Pending Requests') }}: {{ $seatSummary['pending_requests'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="saas-metric-card">
                                    <span class="saas-metric-label">{{ __('Tenant Capacity') }}</span>
                                    <div class="saas-metric-value">{{ $seatSummary['tenant_seat_used'] }} / {{ $seatSummary['tenant_seat_limit'] }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Remaining Tenant Pool') }}</span>
                                        <strong>{{ $seatSummary['tenant_seat_available'] }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar saas-progress-bar-warning" style="width: {{ $tenantSeatProgress }}%"></div>
                                    </div>
                                    <div class="saas-inline-stats">
                                        <span>{{ __('Your Assigned Employees') }}: {{ $seatSummary['assigned_users'] }}</span>
                                        <span>{{ __('Your Available') }}: {{ $seatSummary['employee_available'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-12">
                                <div class="saas-metric-card">
                                    <span class="saas-metric-label">{{ __('Tenant Storage') }}</span>
                                    <div class="saas-metric-value">{{ formatStorageSize($seatSummary['storage_used_bytes']) }} / {{ formatStorageSize($seatSummary['storage_limit_bytes']) }}</div>
                                    <div class="saas-progress-meta">
                                        <span>{{ __('Remaining') }}</span>
                                        <strong>{{ formatStorageSize($seatSummary['storage_remaining_bytes']) }}</strong>
                                    </div>
                                    <div class="saas-progress">
                                        <div class="saas-progress-bar saas-progress-bar-info" style="width: {{ $storageProgress }}%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3 col-sm-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('Assigned Tickets') }}</small>
                        <h3>{{ $totalAssignTickets }}</h3>
                        <p>{{ __('Tickets currently assigned into your branch workflow.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-primary-subtle text-primary"><i class="ti ti-ticket"></i></div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('Open Tickets') }}</small>
                        <h3>{{ $openTicket }}</h3>
                        <p>{{ __('Work in progress across your assigned ticket queue.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-info-subtle text-info"><i class="ti ti-loader-2"></i></div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('Resolved / History') }}</small>
                        <h3>{{ $resolvedTickets ?? 0 }}</h3>
                        <p>{{ __('Resolved tickets completed by your studio workflow.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-warning-subtle text-warning"><i class="ti ti-circle-check"></i></div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6">
                <div class="saas-stat-card">
                    <div class="saas-stat-copy">
                        <small>{{ __('Pending Requests') }}</small>
                        <h3>{{ $seatSummary['pending_requests'] }}</h3>
                        <p>{{ __('Requests waiting for tenant owner action.') }}</p>
                    </div>
                    <div class="saas-stat-icon bg-danger-subtle text-danger"><i class="ti ti-alert-triangle"></i></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Team Snapshot') }}</h5>
                        <p class="text-muted mb-0">{{ __('Keep track of what your current employee quota means in practice.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Employee Limit') }}</span>
                            <strong>{{ $seatSummary['employee_limit'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Employees Used') }}</span>
                            <strong>{{ $seatSummary['employee_used'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Available Slots') }}</span>
                            <strong>{{ $seatSummary['employee_available'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Branch Capacity') }}</h5>
                        <p class="text-muted mb-0">{{ __('Your view into the wider tenant seat pool and storage envelope.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-breakdown-row">
                            <span>{{ __('Tenant Seats Used') }}</span>
                            <strong>{{ $seatSummary['tenant_seat_used'] }} / {{ $seatSummary['tenant_seat_limit'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Tenant Seat Pool Left') }}</span>
                            <strong>{{ $seatSummary['tenant_seat_available'] }}</strong>
                        </div>
                        <div class="saas-breakdown-row">
                            <span>{{ __('Storage Remaining') }}</span>
                            <strong>{{ formatStorageSize($seatSummary['storage_remaining_bytes']) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-4">
                <div class="card saas-insight-card h-100">
                    <div class="card-header border-0 pb-0">
                        <h5 class="mb-1">{{ __('Quick Actions') }}</h5>
                        <p class="text-muted mb-0">{{ __('Open the operational areas you use throughout the day.') }}</p>
                    </div>
                    <div class="card-body">
                        <div class="saas-action-grid">
                            <a href="{{ route('admin.users') }}" class="saas-action-chip">
                                <i class="ti ti-users"></i>
                                <span>{{ __('Employees') }}</span>
                            </a>
                            <a href="{{ route('admin.new.chat') }}" class="saas-action-chip">
                                <i class="ti ti-message-circle"></i>
                                <span>{{ __('Conversations') }}</span>
                            </a>
                            <a href="{{ route('admin.seat-requests.mine') }}" class="saas-action-chip">
                                <i class="ti ti-user-up"></i>
                                <span>{{ __('Seat Requests') }}</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="dashboard-page-wrp dashboard-page-card row-gap-1 row mb-4">
            <div class="col-md-4 col-sm-6 col-12">
                <div class="card total-category">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="bottom-img"><svg width="128" height="95" viewBox="0 0 128 95" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="102.001" height="83.0013" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 -2 110.038)" fill="#FF3A6E" fill-opacity="0.10" /><rect width="75.3406" height="61.3067" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 88 48.2542)" fill="#FF3A6E" fill-opacity="0.10" /></svg></div>
                        <div class="card-icon-wrp d-flex flex-wrap justify-content-between gap-2">
                            <div class="card-icon"><i class="ti ti-ticket"></i></div>
                            <h4 class="mb-0 h3">{{ $totalAssignTickets }}</h4>
                        </div>
                        <div class="card-content">
                            <h3 class="h4 mb-0">{{ __('Total Assign Tickets') }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4 col-sm-6 col-12">
                <div class="card open-tickets">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="bottom-img"><svg width="128" height="95" viewBox="0 0 128 95" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="102.001" height="83.0013" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 -2 110.038)" fill="#0dcaf0" fill-opacity="0.10" /><rect width="75.3406" height="61.3067" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 88 48.2542)" fill="#0dcaf0" fill-opacity="0.10" /></svg></div>
                        <div class="card-icon-wrp d-flex flex-wrap justify-content-between gap-2">
                            <div class="card-icon"><i class="ti ti-loader-2"></i></div>
                            <h4 class="mb-0 h3">{{ $openTicket }}</h4>
                        </div>
                        <div class="card-content">
                            <h3 class="h4 mb-0">{{ __('Open Tickets') }}</h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4 col-sm-6 col-12">
                <div class="card close-tickets">
                    <div class="card-body d-flex flex-column justify-content-between gap-3">
                        <div class="bottom-img"><svg width="128" height="95" viewBox="0 0 128 95" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="102.001" height="83.0013" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 -2 110.038)" fill="#FFA21D" fill-opacity="0.10" /><rect width="75.3406" height="61.3067" rx="6" transform="matrix(0.746641 -0.667026 0.686312 0.725658 88 48.2542)" fill="#FFA21D" fill-opacity="0.10" /></svg></div>
                        <div class="card-icon-wrp d-flex flex-wrap justify-content-between gap-2">
                            <div class="card-icon"><i class="ti ti-circle-check"></i></div>
                            <h4 class="mb-0 h3">{{ $closeTickets }}</h4>
                        </div>
                        <div class="card-content">
                            <h3 class="h4 mb-0">{{ __('Closed Tickets') }}</h3>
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
            };

            var chart = new ApexCharts(document.querySelector("#categoryPie"), options);
            chart.render();
        })();

        (function() {
            var options = {
                series: {!! json_encode($statusData['value']) !!},
                chart: {
                    width: 380,
                    type: 'polarArea'
                },
                labels: {!! json_encode($statusData['name']) !!},
                fill: {
                    opacity: 1
                },
                stroke: {
                    width: 1,
                    colors: undefined
                },
                colors: ['#0CAF60', '#FFA21D', '#FF3A6E'],
                yaxis: {
                    show: false
                },
                legend: {
                    position: 'bottom'
                },
                plotOptions: {
                    polarArea: {
                        rings: {
                            strokeWidth: 0
                        },
                        spokes: {
                            strokeWidth: 0
                        },
                    }
                },
                theme: {
                    monochrome: {
                        enabled: false,
                        shadeTo: 'light',
                        shadeIntensity: 0.6
                    }
                }
            };
            var chart = new ApexCharts(document.querySelector("#statusPie"), options);
            chart.render();
        })();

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
            var chartBarOptions = {
                series: [{
                    name: '{{ __('Tickets ') }}',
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
                        text: '{{ __('Tickets ') }}'
                    },
                    tickAmount: 3,
                }
            };
            var arChart = new ApexCharts(document.querySelector("#chartBar"), chartBarOptions);
            arChart.render();
        })();
    </script>
@endpush
