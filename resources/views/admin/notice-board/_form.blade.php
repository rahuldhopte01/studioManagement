@csrf
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-8 mb-3">
                <label class="form-label">{{ __('Title') }}</label>
                <input type="text" name="title" class="form-control" required
                    value="{{ old('title', $noticeBoard->title ?? '') }}">
            </div>
            <div class="col-md-4 mb-3">
                <label class="form-label">{{ __('Publish Date') }}</label>
                <input type="date" name="publish_date" class="form-control" required
                    value="{{ old('publish_date', isset($noticeBoard) && $noticeBoard->publish_date ? $noticeBoard->publish_date->format('Y-m-d') : now()->toDateString()) }}">
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">{{ __('Description') }}</label>
                <textarea name="description" class="form-control" rows="6" required>{{ old('description', $noticeBoard->description ?? '') }}</textarea>
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">{{ __('Visible To Studios') }}</label>
                @php($selectedStudios = collect(old('studio_ids', isset($noticeBoard) ? $noticeBoard->studios->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all())
                <select name="studio_ids[]" class="form-control" multiple required>
                    @foreach ($studios as $studio)
                        <option value="{{ $studio->id }}" {{ in_array($studio->id, $selectedStudios, true) ? 'selected' : '' }}>
                            {{ $studio->name }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">{{ __('Select one or more studios that can view this notice.') }}</small>
            </div>
        </div>
    </div>
</div>
<div class="text-end mt-3">
    <a href="{{ route('admin.notice-board.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
</div>
