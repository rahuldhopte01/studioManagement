@extends('layouts.admin')

@section('page-title')
    {{ __('Invoices') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Billing') }}</li>
    <li class="breadcrumb-item">{{ __('Invoices') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Number') }}</th>
                            <th>{{ __('Tenant') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Total') }}</th>
                            <th>{{ __('Issued Date') }}</th>
                            <th>{{ __('Paid Date') }}</th>
                            <th>{{ __('Items') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td>{{ $invoice->number }}</td>
                                <td>{{ $invoice->tenant?->name ?? '-' }}</td>
                                <td><span class="badge {{ $invoice->status === 'paid' ? 'bg-success' : ($invoice->status === 'overdue' ? 'bg-danger' : 'bg-warning text-dark') }}">{{ ucfirst($invoice->status) }}</span></td>
                                <td>{{ strtoupper($invoice->currency) }} {{ number_format((float) $invoice->total_amount, 2) }}</td>
                                <td>{{ optional($invoice->issued_at)->format('Y-m-d') ?? optional($invoice->created_at)->format('Y-m-d') }}</td>
                                <td>{{ optional($invoice->paid_at)->format('Y-m-d H:i') ?? '-' }}</td>
                                <td>
                                    @forelse ($invoice->items as $item)
                                        <div>{{ $item->description ?: ($item->plan?->name ?? $item->topUpProduct?->name ?? '-') }}</div>
                                    @empty
                                        -
                                    @endforelse
                                </td>
                                <td class="text-end">
                                    @if ($invoice->status !== 'paid')
                                        <form action="{{ route('platform.billing.invoices.mark-paid', $invoice) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-primary">{{ __('Mark Paid') }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center">{{ __('No invoices found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $invoices->links() }}</div>
        </div>
    </div>
@endsection
