@extends('layouts.admin')

@section('page-title')
    {{ __('Billing Transactions') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Billing') }}</li>
    <li class="breadcrumb-item">{{ __('Transactions') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Tenant') }}</th>
                            <th>{{ __('Item') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Provider') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Paid Date') }}</th>
                            <th>{{ __('Checkout Origin') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td>{{ $transaction->tenant?->name ?? '-' }}</td>
                                <td>{{ $transaction->plan?->name ?? $transaction->topUpProduct?->name ?? '-' }}</td>
                                <td>{{ ucfirst(str_replace('_', ' ', $transaction->transaction_type ?? 'subscription')) }}</td>
                                <td>{{ strtoupper($transaction->provider) }}</td>
                                <td><span class="badge {{ $transaction->status === 'paid' ? 'bg-success' : ($transaction->status === 'failed' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($transaction->status) }}</span></td>
                                <td>{{ strtoupper($transaction->currency) }} {{ number_format((float) $transaction->amount, 2) }}</td>
                                <td>{{ optional($transaction->paid_at)->format('Y-m-d H:i') ?? '-' }}</td>
                                <td>{{ $transaction->notes ?: '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center">{{ __('No transactions recorded yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $transactions->links() }}</div>
        </div>
    </div>
@endsection
