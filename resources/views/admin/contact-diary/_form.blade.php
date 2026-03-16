@csrf
<div class="card">
    <div class="card-body">
        <div class="row">
            <div class="col-md-6 mb-3">
                <label class="form-label">{{ __('Name') }}</label>
                <input type="text" name="name" class="form-control" required
                    value="{{ old('name', $contactDiary->name ?? '') }}">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">{{ __('Email') }}</label>
                <input type="email" name="email" class="form-control" required
                    value="{{ old('email', $contactDiary->email ?? '') }}">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">{{ __('Phone') }}</label>
                <input type="text" name="phone" class="form-control" required
                    value="{{ old('phone', $contactDiary->phone ?? '') }}">
            </div>
            <div class="col-md-6 mb-3">
                <label class="form-label">{{ __('Subject') }}</label>
                <input type="text" name="subject" class="form-control" required
                    value="{{ old('subject', $contactDiary->subject ?? '') }}">
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">{{ __('Notes') }}</label>
                <textarea name="notes" class="form-control" rows="5">{{ old('notes', $contactDiary->notes ?? '') }}</textarea>
            </div>
            <div class="col-12 mb-3">
                <label class="form-label">{{ __('Visible To Studios') }}</label>
                @php($selectedStudios = collect(old('studio_ids', isset($contactDiary) ? $contactDiary->studios->pluck('id')->all() : []))->map(fn ($id) => (int) $id)->all())
                <select name="studio_ids[]" class="form-control" multiple required>
                    @foreach ($studios as $studio)
                        <option value="{{ $studio->id }}" {{ in_array($studio->id, $selectedStudios, true) ? 'selected' : '' }}>
                            {{ $studio->name }}
                        </option>
                    @endforeach
                </select>
                <small class="text-muted">{{ __('Select one or more studios that can view this contact.') }}</small>
            </div>
        </div>
    </div>
</div>
<div class="text-end mt-3">
    <a href="{{ route('admin.contact-diary.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
    <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
</div>
