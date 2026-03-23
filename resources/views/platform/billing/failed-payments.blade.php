@extends('layouts.admin')

@section('page-title')
    {{ __('Failed Payments') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Billing') }}</li>
    <li class="breadcrumb-item">{{ __('Failed Payments') }}</li>
@endsection

@section('content')
    <div class="alert alert-warning mb-4" role="alert">
        {{ __('Use this queue to inspect tenants whose checkout or renewal did not complete successfully.') }}
    </div>

    <div class="card">
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Tenant') }}</th>
                            <th>{{ __('Item') }}</th>
                            <th>{{ __('Provider') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Last Attempt') }}</th>
                            <th>{{ __('Notes') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->tenant?->name ?? '-' }}</td>
                                <td>{{ $transaction->plan?->name ?? $transaction->topUpProduct?->name ?? '-' }}</td>
                                <td>{{ strtoupper($transaction->provider) }}</td>
                                <td>{{ strtoupper($transaction->currency) }} {{ number_format((float) $transaction->amount, 2) }}</td>
                                <td>{{ optional($transaction->updated_at)->format('Y-m-d H:i') }}</td>
                                <td>{{ $transaction->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center">{{ __('No failed payments found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $transactions->links() }}</div>
        </div>
    </div>
@endsection
