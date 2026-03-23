@extends('layouts.admin')

@section('page-title')
    {{ __('My Seat Requests') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Home') }}</li>
    <li class="breadcrumb-item">{{ __('My Seat Requests') }}</li>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Allocated Employee Seats') }}</small><h4>{{ managerEmployeeLimit() }}</h4></div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Used Employee Seats') }}</small><h4>{{ managerUsedEmployeeSeats() }}</h4></div></div></div>
        <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">{{ __('Available Slots') }}</small><h4>{{ managerAvailableEmployeeSlots() }}</h4></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Request More Employee Seats') }}</h5></div>
        <div class="card-body">
            <form action="{{ route('admin.seat-requests.store') }}" method="POST">
                @csrf
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">{{ __('Requested Additional Seats') }}</label>
                        <input type="number" min="1" name="requested_employee_seats" class="form-control" required>
                    </div>
                    <div class="col-md-9">
                        <label class="form-label">{{ __('Reason') }}</label>
                        <textarea name="reason" class="form-control" rows="1" placeholder="{{ __('Explain why you need more employee seats.') }}"></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-3">{{ __('Submit Request') }}</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Request History') }}</h5></div>
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Requested') }}</th><th>{{ __('Status') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Reviewed At') }}</th></tr></thead>
                    <tbody>
                        @forelse ($seatRequests as $seatRequest)
                            <tr>
                                <td>{{ $seatRequest->requested_employee_seats }}</td>
                                <td>{{ ucfirst($seatRequest->status) }}</td>
                                <td>{{ $seatRequest->reason ?: '-' }}</td>
                                <td>{{ optional($seatRequest->reviewed_at)->format('Y-m-d H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">{{ __('No requests submitted yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
