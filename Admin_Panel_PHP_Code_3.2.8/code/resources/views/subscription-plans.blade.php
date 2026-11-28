@extends('layouts.main')

@section('title')
    {{ __('subscription_plans') }}
@endsection

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">{{ __('create_and_manage') . ' ' . __('subscription_plans') }}</h1>
                    <small class="text-muted">{{ __('subscription_plans_help') }}</small>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item text-dark">
                            <a href="{{ route('home') }}" class="text-dark"><i class="fas fa-home mr-1"></i>{{ __('dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item active"><i class="nav-icon fas fa-crown mr-1"></i>{{ __('subscription_plans') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                @can('subscription-plan-create')
                    <div class="col-md-12 d-flex justify-content-end">
                        <button id="toggleButton" class="btn btn-primary mb-3 ml-1"><i class="fas fa-plus-circle mr-2"></i>{{ __('create') . ' ' . __('plan') }}</button>
                    </div>
                    <div class="col-md-12" id="add_card">
                        <div class="card card-secondary">
                            <div class="card-header">
                                <h3 class="card-title">{{ __('create') . ' ' . __('plan') }}</h3>
                            </div>
                            <form id="create_form" action="{{ route('subscription-plans.store') }}" role="form" method="POST">
                                @csrf
                                <div class="card-body">
                                    @include('subscription-plan-fields', ['prefix' => ''])
                                    <div class="row">
                                        <div class="col-md-12">
                                            <button type="submit" class="btn btn-primary float-right">{{ __('submit') }}</button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                @endcan

                @can('subscription-plan-list')
                    <div class="col-md-12">
                        <div class="card card-secondary">
                            <div class="card-header">
                                <h3 class="card-title">{{ __('subscription_plans') . ' ' . __('list') }}</h3>
                            </div>
                            <div class="card-body">
                                <table aria-describedby="subscription plans" id="table" data-toggle="table"
                                    data-url="{{ route('subscriptionPlanList') }}" data-click-to-select="true"
                                    data-side-pagination="server" data-pagination="true"
                                    data-page-list="[5, 10, 20, 50, 100]" data-search="true" data-show-columns="true"
                                    data-show-refresh="true" data-mobile-responsive="true" data-buttons-class="primary"
                                    data-trim-on-search="false" data-sort-name="row_order" data-sort-order="asc"
                                    data-query-params="queryParams">
                                    <thead>
                                        <tr>
                                            <th scope="col" data-field="id" data-sortable="true">{{ __('id') }}</th>
                                            <th scope="col" data-field="name" data-sortable="true">{{ __('name') }}</th>
                                            <th scope="col" data-field="price_label" data-sortable="false">{{ __('price') }}</th>
                                            <th scope="col" data-field="duration_label">{{ __('duration') }}</th>
                                            <th scope="col" data-field="popular_badge">{{ __('popular') }}</th>
                                            <th scope="col" data-field="status_badge">{{ __('status') }}</th>
                                            <th scope="col" data-field="requests_count">{{ __('subscription_requests') }}</th>
                                            <th scope="col" data-field="row_order" data-sortable="true">{{ __('order') }}</th>
                                            @canany(['subscription-plan-edit', 'subscription-plan-delete'])
                                                <th scope="col" data-field="operate" data-events="subscriptionPlanEvents">{{ __('operate') }}</th>
                                            @endcanany
                                        </tr>
                                    </thead>
                                </table>
                            </div>
                        </div>
                    </div>
                @endcan
            </div>
        </div>

        @can('subscription-plan-edit')
            <div class="modal fade" id="editDataModal">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">{{ __('edit') . ' ' . __('plan') }}</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        <form id="update_form" action="{{ url('subscription-plans') }}" role="form" method="POST">
                            @csrf
                            <input type="hidden" name="edit_id" id="edit_id" value="" />
                            <div class="modal-body">
                                @include('subscription-plan-fields', ['prefix' => 'edit_'])
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('close') }}</button>
                                <button type="submit" class="btn btn-primary">{{ __('submit') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endcan
    </section>
@endsection

@section('script')
    <script>
        function queryParams(p) {
            return { sort: p.sort, order: p.order, limit: p.limit, offset: p.offset, search: p.search };
        }

        // Hide the duration number when the plan is lifetime.
        function syncDuration(prefix) {
            const lifetime = $('#' + prefix + 'duration_type').val() === 'lifetime';
            $('#' + prefix + 'duration_wrap').toggle(!lifetime);
            $('#' + prefix + 'duration').prop('required', !lifetime);
        }
        $(document).on('change', '#duration_type', () => syncDuration(''));
        $(document).on('change', '#edit_duration_type', () => syncDuration('edit_'));

        // The shared create handler clears every <select> after saving; restore sensible defaults.
        function restoreCreateDefaults() {
            if (!$('#duration_type').val()) $('#duration_type').val('month');
            if (!$('#currency').val()) $('#currency').val('INR');
            $('#status').prop('checked', true);
            syncDuration('');
        }
        $('#create_form').on('submit', () => setTimeout(restoreCreateDefaults, 1200));

        window.subscriptionPlanEvents = {
            'click .edit-data': function(e, value, row) {
                $('#edit_id').val(row.id);
                $('#edit_name').val(row.raw_name);
                $('#edit_description').val(row.raw_description || '');
                $('#edit_price').val(row.price);
                $('#edit_currency').val(row.currency || 'INR');
                $('#edit_duration').val(row.duration);
                $('#edit_duration_type').val(row.duration_type);
                $('#edit_features').val(row.features || '');
                $('#edit_row_order').val(row.row_order);
                $('#edit_is_popular').prop('checked', Number(row.is_popular) === 1);
                $('#edit_status').prop('checked', Number(row.status) === 1);
                syncDuration('edit_');
            }
        };

        $(function() { syncDuration(''); });
    </script>
@endsection
