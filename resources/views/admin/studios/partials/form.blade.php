<div class="row">
    <div class="form-group col-md-6">
        <label class="form-label">{{ __('Name') }}</label><x-required></x-required>
        <input type="text" name="name" value="{{ old('name', $studio?->name) }}" class="form-control" required>
    </div>
    <div class="form-group col-md-6">
        <label class="form-label">{{ __('Location') }}</label>
        <input type="text" name="location" value="{{ old('location', $studio?->location) }}" class="form-control">
    </div>
    <div class="form-group col-md-6">
        <label class="form-label">{{ __('Operating Hours') }}</label>
        <input type="text" name="operating_hours" value="{{ old('operating_hours', $studio?->operating_hours) }}" class="form-control">
    </div>
    <div class="form-group col-md-3">
        <label class="form-label">{{ __('Capacity') }}</label>
        <input type="number" min="0" name="capacity" value="{{ old('capacity', $studio?->capacity) }}" class="form-control">
    </div>
    <div class="form-group col-md-3">
        <label class="form-label">{{ __('Staffing Limit') }}</label>
        <input type="number" min="0" name="staffing_limit" value="{{ old('staffing_limit', $studio?->staffing_limit) }}" class="form-control">
    </div>
    <div class="form-group col-md-12">
        <label class="form-label">{{ __('Live Operational Snapshot') }}</label>
        <textarea name="live_operational_snapshot" class="form-control" rows="4">{{ old('live_operational_snapshot', $studio?->live_operational_snapshot) }}</textarea>
    </div>
    <div class="form-group col-md-12">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active"
                {{ old('is_active', $studio?->is_active ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="is_active">{{ __('Active') }}</label>
        </div>
    </div>
    <div class="form-group col-md-12 text-end">
        <a href="{{ route('admin.studios.index') }}" class="btn btn-secondary me-2">{{ __('Cancel') }}</a>
        <button type="submit" class="btn btn-primary">{{ $studio ? __('Update') : __('Create') }}</button>
    </div>
</div>
