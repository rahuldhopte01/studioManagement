@extends('layouts.admin')

@section('page-title')
    {{ __('Edit Plan') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('platform.plans.index') }}">{{ __('Plans') }}</a></li>
    <li class="breadcrumb-item">{{ __('Edit') }}</li>
@endsection

@section('content')
    @include('platform.plans.partials.form', ['action' => route('platform.plans.update', $plan), 'method' => 'PUT', 'plan' => $plan])
@endsection
