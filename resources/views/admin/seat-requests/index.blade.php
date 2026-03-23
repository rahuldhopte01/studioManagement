@extends('layouts.admin')

@section('page-title')
    {{ __('Seat Requests') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Home') }}</li>
    <li class="breadcrumb-item">{{ __('Seat Requests') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Manager') }}</th><th>{{ __('Requested') }}</th><th>{{ __('Status') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Action') }}</th></tr></thead>
                    <tbody>
                        @forelse ($seatRequests as $seatRequest)
                            <tr>
                                <td>{{ $seatRequest->studioAdmin?->name ?? '-' }}</td>
                                <td>{{ $seatRequest->requested_employee_seats }}</td>
                                <td>{{ ucfirst($seatRequest->status) }}</td>
                                <td>{{ $seatRequest->reason ?: '-' }}</td>
                                <td>
                                    @if ($seatRequest->status === 'pending')
                                        <form action="{{ route('admin.seat-requests.approve', $seatRequest) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-primary">{{ __('Approve') }}</button></form>
                                        <form action="{{ route('admin.seat-requests.reject', $seatRequest) }}" method="POST" class="d-inline">@csrf<button class="btn btn-sm btn-danger">{{ __('Reject') }}</button></form>
                                    @else
                                        {{ __('Reviewed') }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center">{{ __('No seat requests found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
