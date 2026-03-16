@extends('layouts.admin')

@section('page-title')
    {{ __('Notice Board') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Notice Board') }}</li>
@endsection

@section('multiple-action-button')
    @if (Auth::user()->isSuperAdmin() && Auth::user()->isAbleTo('notice-board create'))
        <a href="{{ route('admin.notice-board.create') }}" class="btn btn-sm btn-primary">
            <i class="ti ti-plus"></i> {{ __('Create Note') }}
        </a>
    @endif
@endsection

@section('content')
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">{{ __('Notice List') }}</h5>
        </div>
        <div class="card-body">
            @if ($noticeBoards->isEmpty())
                <div class="text-center py-5 text-muted">{{ __('No notices found.') }}</div>
            @else
                <div class="row">
                    @foreach ($noticeBoards as $noticeBoard)
                        <div class="col-xxl-3 col-xl-4 col-md-6 mb-4">
                            <div class="card h-100 shadow-none border">
                                <div class="card-body d-flex flex-column gap-3">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="fw-semibold">{{ $noticeBoard->publish_date?->format('M d, Y') }}</div>
                                        @if (Auth::user()->isSuperAdmin())
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('admin.notice-board.edit', $noticeBoard) }}"
                                                    class="btn btn-sm btn-info text-white" title="{{ __('Edit') }}">
                                                    <i class="ti ti-pencil"></i>
                                                </a>
                                                <form method="POST" action="{{ route('admin.notice-board.destroy', $noticeBoard) }}">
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
                                        <div class="text-muted small">{{ __('Title') }}</div>
                                        <h5 class="mb-0">{{ $noticeBoard->title }}</h5>
                                    </div>
                                    <div>
                                        <div class="text-muted small">{{ __('Description') }}</div>
                                        <div>{{ $noticeBoard->description }}</div>
                                    </div>
                                    <div>
                                        <div class="text-muted small">{{ __('Visible To Studios') }}</div>
                                        <div class="d-flex flex-wrap gap-2 mt-1">
                                            @foreach ($noticeBoard->studios as $studio)
                                                <span class="badge bg-light-primary">{{ $studio->name }}</span>
                                            @endforeach
                                        </div>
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
