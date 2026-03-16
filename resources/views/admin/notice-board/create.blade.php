@extends('layouts.admin')

@section('page-title')
    {{ __('Create Notice') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.notice-board.index') }}">{{ __('Notice Board') }}</a></li>
    <li class="breadcrumb-item">{{ __('Create') }}</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.notice-board.store') }}">
        @include('admin.notice-board._form')
    </form>
@endsection
