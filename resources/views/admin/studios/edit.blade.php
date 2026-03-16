@extends('layouts.admin')

@section('page-title')
    {{ __('Edit Studio') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.studios.index') }}">{{ __('Studios') }}</a></li>
    <li class="breadcrumb-item">{{ __('Edit') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.studios.update', $studio) }}" class="needs-validation" novalidate>
                @csrf
                @method('PUT')
                @include('admin.studios.partials.form', ['studio' => $studio])
            </form>
        </div>
    </div>
@endsection
