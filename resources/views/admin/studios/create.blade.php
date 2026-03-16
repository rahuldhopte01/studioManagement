@extends('layouts.admin')

@section('page-title')
    {{ __('Create Studio') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.studios.index') }}">{{ __('Studios') }}</a></li>
    <li class="breadcrumb-item">{{ __('Create') }}</li>
@endsection

@section('content')
    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.studios.store') }}" class="needs-validation" novalidate>
                @csrf
                @include('admin.studios.partials.form', ['studio' => null])
            </form>
        </div>
    </div>
@endsection
