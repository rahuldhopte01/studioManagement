@extends('layouts.admin')

@section('page-title')
    {{ __('Create Plan') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('platform.plans.index') }}">{{ __('Plans') }}</a></li>
    <li class="breadcrumb-item">{{ __('Create') }}</li>
@endsection

@section('content')
    @include('platform.plans.partials.form', ['action' => route('platform.plans.store'), 'method' => 'POST', 'plan' => null])
@endsection
