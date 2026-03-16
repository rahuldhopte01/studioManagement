@extends('layouts.admin')

@section('page-title')
    {{ __('Edit Notice') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.notice-board.index') }}">{{ __('Notice Board') }}</a></li>
    <li class="breadcrumb-item">{{ __('Edit') }}</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.notice-board.update', $noticeBoard) }}">
        @method('PUT')
        @include('admin.notice-board._form')
    </form>
@endsection
