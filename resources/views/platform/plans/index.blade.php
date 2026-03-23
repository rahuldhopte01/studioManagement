@extends('layouts.admin')

@section('page-title')
    {{ __('Plans') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Plans') }}</li>
@endsection

@section('action-button')
    <a href="{{ route('platform.plans.create') }}" class="btn btn-primary">{{ __('Create Plan') }}</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>{{ __('Name') }}</th><th>{{ __('Seats') }}</th><th>{{ __('Storage') }}</th><th>{{ __('Trial') }}</th><th>{{ __('Price') }}</th><th>{{ __('Stripe Price') }}</th><th>{{ __('Readiness') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                    <tbody>
                        @forelse ($plans as $plan)
                            <tr>
                                <td>{{ $plan->name }}</td>
                                <td>{{ $plan->seat_limit }}</td>
                                <td>{{ number_format($plan->storage_limit_bytes / 1073741824, 2) }} GB</td>
                                <td>{{ $plan->trial_days }} {{ __('days') }}</td>
                                <td>{{ number_format((float) $plan->monthly_price, 2) }}</td>
                                <td>{{ $plan->stripe_price_id ?: '-' }}</td>
                                <td>
                                    <span class="badge {{ planCheckoutReady($plan) ? 'bg-success' : 'bg-warning text-dark' }}">
                                        {{ planCheckoutReady($plan) ? __('Checkout Ready') : __('Not Checkout-Ready') }}
                                    </span>
                                </td>
                                <td>{{ $plan->is_active ? __('Active') : __('Inactive') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('platform.plans.edit', $plan) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                                    <form action="{{ route('platform.plans.destroy', $plan) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center">{{ __('No plans found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
