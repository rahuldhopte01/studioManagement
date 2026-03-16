@extends('layouts.admin')

@section('page-title')
    {{ __('Studios') }}
@endsection

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">{{ __('Home') }}</a></li>
    <li class="breadcrumb-item">{{ __('Studios') }}</li>
@endsection

@section('multiple-action-button')
    @permission('studio create')
    <a href="{{ route('admin.studios.create') }}" class="btn btn-sm btn-primary btn-icon" data-bs-toggle="tooltip"
        title="{{ __('Create Studio') }}">
        <i class="ti ti-plus"></i>
    </a>
    @endpermission
@endsection

@section('content')
    <div class="row">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body table-border-style">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Location') }}</th>
                                    <th>{{ __('Operating Hours') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="text-end">{{ __('Action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($studios as $studio)
                                    <tr>
                                        <td>{{ $studio->name }}</td>
                                        <td>{{ $studio->location ?: '-' }}</td>
                                        <td>{{ $studio->operating_hours ?: '-' }}</td>
                                        <td>
                                            <span class="badge {{ $studio->is_active ? 'bg-primary' : 'bg-danger' }}">
                                                {{ $studio->is_active ? __('Active') : __('Inactive') }}
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            @permission('studio edit')
                                            <a href="{{ route('admin.studios.edit', $studio) }}"
                                                class="btn btn-sm bg-info text-white">
                                                <i class="ti ti-pencil"></i>
                                            </a>
                                            @endpermission
                                            @permission('studio delete')
                                            <form method="POST" action="{{ route('admin.studios.destroy', $studio) }}"
                                                class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm bg-danger text-white"
                                                    onclick="return confirm('{{ __('Are you sure?') }}')">
                                                    <i class="ti ti-trash"></i>
                                                </button>
                                            </form>
                                            @endpermission
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center">{{ __('No studios found.') }}</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
