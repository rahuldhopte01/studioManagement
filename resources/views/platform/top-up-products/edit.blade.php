@extends('layouts.admin')

@section('page-title')
    {{ __('Edit Top-Up Product') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('platform.top-up-products.index') }}">{{ __('Top-Up Products') }}</a></li>
    <li class="breadcrumb-item">{{ __('Edit') }}</li>
@endsection

@section('content')
    @include('platform.top-up-products.partials.form', ['action' => route('platform.top-up-products.update', $topUpProduct), 'method' => 'PUT', 'topUpProduct' => $topUpProduct])
@endsection
