{{-- Shared create/edit fields for subscription plans. $prefix is '' (create) or 'edit_' (edit modal). --}}
<div class="row">
    <div class="form-group col-md-6">
        <label class="required" for="{{ $prefix }}name">{{ __('plan_name') }}</label>
        <input type="text" name="name" id="{{ $prefix }}name" class="form-control" maxlength="120" placeholder="{{ __('plan_name_placeholder') }}" required>
    </div>
    <div class="form-group col-md-6">
        <label for="{{ $prefix }}description">{{ __('short_description') }}</label>
        <input type="text" name="description" id="{{ $prefix }}description" class="form-control" maxlength="255" placeholder="{{ __('plan_description_placeholder') }}">
    </div>
    <div class="form-group col-md-3">
        <label class="required" for="{{ $prefix }}price">{{ __('price') }}</label>
        <input type="number" name="price" id="{{ $prefix }}price" class="form-control" min="0" step="0.01" placeholder="0.00" required>
    </div>
    <div class="form-group col-md-3">
        <label for="{{ $prefix }}currency">{{ __('currency') }}</label>
        <select name="currency" id="{{ $prefix }}currency" class="form-control">
            <option value="INR" selected>INR (₹)</option>
            <option value="USD">USD ($)</option>
        </select>
    </div>
    <div class="form-group col-md-3">
        <label class="required" for="{{ $prefix }}duration_type">{{ __('billing_period') }}</label>
        <select name="duration_type" id="{{ $prefix }}duration_type" class="form-control" required>
            <option value="day">{{ __('days') }}</option>
            <option value="month" selected>{{ __('months') }}</option>
            <option value="year">{{ __('years') }}</option>
            <option value="lifetime">{{ __('lifetime') }}</option>
        </select>
    </div>
    <div class="form-group col-md-3" id="{{ $prefix }}duration_wrap">
        <label class="required" for="{{ $prefix }}duration">{{ __('duration') }}</label>
        <input type="number" name="duration" id="{{ $prefix }}duration" class="form-control" min="1" max="3650" value="1" required>
    </div>
    <div class="form-group col-md-8">
        <label for="{{ $prefix }}features">{{ __('features') }}</label>
        <textarea name="features" id="{{ $prefix }}features" class="form-control" rows="4" maxlength="5000" placeholder="{{ __('plan_features_placeholder') }}"></textarea>
        <small class="form-text text-muted">{{ __('one_feature_per_line') }}</small>
    </div>
    <div class="form-group col-md-4">
        <label for="{{ $prefix }}row_order">{{ __('order') }}</label>
        <input type="number" name="row_order" id="{{ $prefix }}row_order" class="form-control" min="0" max="9999" value="0">
        <div class="custom-control custom-switch mt-3">
            <input type="checkbox" class="custom-control-input" id="{{ $prefix }}is_popular" name="is_popular" value="1">
            <label class="custom-control-label" for="{{ $prefix }}is_popular">{{ __('mark_as_popular') }}</label>
        </div>
        <div class="custom-control custom-switch mt-2">
            <input type="checkbox" class="custom-control-input" id="{{ $prefix }}status" name="status" value="1" checked>
            <label class="custom-control-label" for="{{ $prefix }}status">{{ __('show_on_website') }}</label>
        </div>
    </div>
</div>
