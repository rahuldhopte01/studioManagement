@extends('layouts.admin')

@section('content')
    <div class="container mt-5">
        <div class="card">
            <div class="card-body p-4">
                <div class="page-error">
                    <div class="page-inner">
                        <h1>403</h1>
                        <div class="page-description">
                            {{ __('Access denied') }}
                        </div>
                        <div class="page-search">
                            <p class="text-muted mt-3">
                                {{ __("You do not have access to this portal destination, or your session no longer matches your current role and permissions.") }}
                            </p>
                            <div class="mt-3">
                                @php($homeUrl = auth()->check() ? dashboardHomeRoute() : route('login'))
                                <a class="btn-return-home badge-blue" href="{{ $homeUrl }}"><i class="fas fa-reply"></i> {{ __('Return To A Safe Portal')}}</a>
                                @guest
                                    <a class="btn btn-outline-primary ms-2" href="{{ route('login') }}">{{ __('Login') }}</a>
                                @endguest
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
