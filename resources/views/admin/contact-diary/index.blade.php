@extends('layouts.admin')

@section('page-title')
    {{ __('Contact Diary') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Contact Diary') }}</li>
@endsection

@section('multiple-action-button')
    @if (Auth::user()->isSuperAdmin() && Auth::user()->isAbleTo('contact-diary create'))
        <a href="{{ route('admin.contact-diary.create') }}" class="btn btn-sm btn-primary">
            <i class="ti ti-plus"></i> {{ __('Create Contact') }}
        </a>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ __('Contact List') }}</h5>
        </div>
        <div class="card-body">
            @if ($contactDiaries->isEmpty())
                <div class="text-center py-5 text-muted">{{ __('No contacts found.') }}</div>
            @else
                <div class="row">
                    @foreach ($contactDiaries as $contactDiary)
                        <div class="col-xxl-3 col-xl-4 col-md-6 mb-4">
                            <div class="card h-100 shadow-none border">
                                <div class="card-body d-flex flex-column gap-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div>
                                            <h5 class="mb-1">{{ $contactDiary->name }}</h5>
                                            <div class="text-muted">{{ $contactDiary->email }}</div>
                                        </div>
                                        @if (Auth::user()->isSuperAdmin())
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('admin.contact-diary.edit', $contactDiary) }}"
                                                    class="btn btn-sm btn-info text-white" title="{{ __('Edit') }}">
                                                    <i class="ti ti-pencil"></i>
                                                </a>
                                                <form method="POST" action="{{ route('admin.contact-diary.destroy', $contactDiary) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger"
                                                        onclick="return confirm('{{ __('Are you sure?') }}')">
                                                        <i class="ti ti-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                    <div>
                                        <div class="text-muted small">{{ __('Contact Number') }}</div>
                                        <div class="fw-semibold">{{ $contactDiary->phone }}</div>
                                    </div>
                                    <div>
                                        <div class="text-muted small">{{ __('Subject') }}</div>
                                        <div class="fw-semibold">{{ $contactDiary->subject }}</div>
                                    </div>
                                    <div>
                                        <div class="text-muted small">{{ __('Notes') }}</div>
                                        <div>{{ $contactDiary->notes ?: '-' }}</div>
                                    </div>
                                    <div>
                                        <div class="text-muted small">{{ __('Visible To Studios') }}</div>
                                        <div class="d-flex flex-wrap gap-2 mt-1">
                                            @foreach ($contactDiary->studios as $studio)
                                                <span class="badge bg-light-primary">{{ $studio->name }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                    <div class="text-muted small mt-auto">
                                        {{ __('Created') }}: {{ $contactDiary->created_at?->format('M d, Y') }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
