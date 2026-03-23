<div class="card">
    <div class="card-body">
        <form action="{{ $action }}" method="POST">
            @csrf
            @if ($method !== 'POST')
                @method($method)
            @endif
            @php($selectedType = old('type', $topUpProduct?->type ?? 'seat'))
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">{{ __('Name') }}</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $topUpProduct?->name) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Type') }}</label>
                    <select name="type" class="form-control">
                        <option value="seat" {{ $selectedType === 'seat' ? 'selected' : '' }}>{{ __('Seat Pack') }}</option>
                        <option value="storage" {{ $selectedType === 'storage' ? 'selected' : '' }}>{{ __('Storage Pack') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Display Order') }}</label>
                    <input type="number" min="0" name="display_order" class="form-control" value="{{ old('display_order', $topUpProduct?->display_order ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Seat Quantity') }}</label>
                    <input type="number" min="0" name="seat_quantity" class="form-control" value="{{ old('seat_quantity', $topUpProduct?->seat_quantity ?? 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Storage Quantity (GB)') }}</label>
                    <input type="number" min="0" step="0.1" name="storage_gb" class="form-control" value="{{ old('storage_gb', $topUpProduct ? round($topUpProduct->storage_bytes / 1073741824, 2) : 0) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Price') }}</label>
                    <input type="number" min="0" step="0.01" name="price" class="form-control" value="{{ old('price', $topUpProduct?->price ?? '0.00') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">{{ __('Currency') }}</label>
                    <input type="text" name="currency" class="form-control" value="{{ old('currency', $topUpProduct?->currency ?? 'eur') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">{{ __('Stripe Price ID') }}</label>
                    <input type="text" name="stripe_price_id" class="form-control" value="{{ old('stripe_price_id', $topUpProduct?->stripe_price_id) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">{{ __('Stripe Product ID') }}</label>
                    <input type="text" name="stripe_product_id" class="form-control" value="{{ old('stripe_product_id', $topUpProduct?->stripe_product_id) }}">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $topUpProduct?->is_active ?? true) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">{{ __('Active') }}</label>
                    </div>
                </div>
            </div>
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">{{ $topUpProduct ? __('Update') : __('Create') }}</button>
            </div>
        </form>
    </div>
</div>
