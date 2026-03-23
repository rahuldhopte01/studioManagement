@extends('layouts.admin')

@section('page-title')
    {{ __('Top-Up Products') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Platform') }}</li>
    <li class="breadcrumb-item">{{ __('Top-Up Products') }}</li>
@endsection

@section('action-button')
    <a href="{{ route('platform.top-up-products.create') }}" class="btn btn-primary">{{ __('Create Top-Up Product') }}</a>
@endsection

@section('content')
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <small class="text-muted">{{ __('Stripe Settings') }}</small>
                    <h5 class="mt-2 mb-0">{{ platformStripeConfigured() ? __('Configured') : __('Not Configured') }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <small class="text-muted">{{ __('Active Products') }}</small>
                    <h5 class="mt-2 mb-0">{{ $products->where('is_active', true)->count() }}</h5>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <small class="text-muted">{{ __('Checkout Ready') }}</small>
                    <h5 class="mt-2 mb-0">{{ $products->filter(fn ($product) => topUpProductCheckoutReady($product))->count() }}</h5>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-border-style">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Name') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Quantity') }}</th>
                            <th>{{ __('Price') }}</th>
                            <th>{{ __('Stripe Price ID') }}</th>
                            <th>{{ __('Readiness') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ ucfirst($product->type) }}</td>
                                <td>
                                    @if ($product->type === 'seat')
                                        {{ $product->seat_quantity }} {{ __('seats') }}
                                    @else
                                        {{ number_format($product->storage_bytes / 1073741824, 2) }} GB
                                    @endif
                                </td>
                                <td>{{ strtoupper($product->currency) }} {{ number_format((float) $product->price, 2) }}</td>
                                <td>{{ $product->stripe_price_id ?: '-' }}</td>
                                <td>
                                    <span class="badge {{ topUpProductCheckoutReady($product) ? 'bg-success' : 'bg-warning text-dark' }}">
                                        {{ topUpProductCheckoutReady($product) ? __('Checkout Ready') : __('Not Checkout-Ready') }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge {{ $product->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $product->is_active ? __('Active') : __('Inactive') }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('platform.top-up-products.edit', $product) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                                    <form action="{{ route('platform.top-up-products.destroy', $product) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">{{ __('Delete') }}</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center">{{ __('No top-up products found. Create seat or storage packs to expand the catalog.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
