@extends('layouts.admin')

@section('page-title')
    {{ __('Edit Contact') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('admin.contact-diary.index') }}">{{ __('Contact Diary') }}</a></li>
    <li class="breadcrumb-item">{{ __('Edit') }}</li>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.contact-diary.update', $contactDiary) }}">
        @method('PUT')
        @include('admin.contact-diary._form')
    </form>
@endsection
