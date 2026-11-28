@extends('layouts.main')

@section('title')
    {{ __('subscription_requests') }}
@endsection

@section('content')
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">{{ __('subscription_requests') }}</h1>
                    <small class="text-muted">{{ __('subscription_requests_help') }}</small>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item text-dark">
                            <a href="{{ route('home') }}" class="text-dark"><i class="fas fa-home mr-1"></i>{{ __('dashboard') }}</a>
                        </li>
                        <li class="breadcrumb-item active"><i class="nav-icon fas fa-user-check mr-1"></i>{{ __('subscription_requests') }}</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                @foreach ($statuses as $status)
                    <div class="col-6 col-md-3">
                        <div class="small-box {{ ['pending' => 'bg-warning', 'contacted' => 'bg-info', 'subscribed' => 'bg-success', 'cancelled' => 'bg-secondary'][$status] }}">
                            <div class="inner">
                                <h3>{{ $counts[$status] ?? 0 }}</h3>
                                <p class="mb-0">{{ __($status) }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach

                @can('subscription-request-list')
                    <div class="col-md-12">
                        <div class="card card-secondary">
                            <div class="card-header">
                                <h3 class="card-title">{{ __('subscription_requests') . ' ' . __('list') }}</h3>
                            </div>
                            <div class="card-body">
                                <div id="toolbar" class="d-flex">
                                    <select id="filter_status" class="form-control" style="min-width: 180px">
                                        <option value="">{{ __('all') . ' ' . __('status') }}</option>
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status }}">{{ __($status) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <table aria-describedby="subscription requests" id="table" data-toggle="table"
                                    data-url="{{ route('subscriptionRequestList') }}" data-click-to-select="true"
                                    data-side-pagination="server" data-pagination="true"
                                    data-page-list="[5, 10, 20, 50, 100]" data-search="true" data-show-columns="true"
                                    data-show-refresh="true" data-toolbar="#toolbar" data-mobile-responsive="true"
                                    data-buttons-class="primary" data-trim-on-search="false" data-sort-name="id"
                                    data-sort-order="desc" data-query-params="queryParams">
                                    <thead>
                                        <tr>
                                            <th scope="col" data-field="id" data-sortable="true">{{ __('id') }}</th>
                                            <th scope="col" data-field="created_at" data-sortable="true">{{ __('date') }}</th>
                                            <th scope="col" data-field="name" data-sortable="true">{{ __('name') }}</th>
                                            <th scope="col" data-field="email" data-sortable="true">{{ __('email') }}</th>
                                            <th scope="col" data-field="phone">{{ __('phone') }}</th>
                                            <th scope="col" data-field="plan_name" data-sortable="true">{{ __('plan') }}</th>
                                            <th scope="col" data-field="plan_price" data-sortable="true">{{ __('price') }}</th>
                                            <th scope="col" data-field="message" data-visible="false">{{ __('message') }}</th>
                                            <th scope="col" data-field="status_badge">{{ __('status') }}</th>
                                            <th scope="col" data-field="admin_note" data-visible="false">{{ __('admin_note') }}</th>
                                            @canany(['subscription-request-edit', 'subscription-request-delete'])
                                                <th scope="col" data-field="operate" data-events="subscriptionRequestEvents">{{ __('operate') }}</th>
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

        @can('subscription-request-edit')
            <div class="modal fade" id="editDataModal">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h4 class="modal-title">{{ __('update_status') }}</h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        <form id="update_form" action="{{ url('subscription-requests') }}" role="form" method="POST">
                            @csrf
                            <input type="hidden" name="edit_id" id="edit_id" value="" />
                            <div class="modal-body">
                                <p class="mb-3" id="edit_summary"></p>
                                <div class="form-group">
                                    <label class="required" for="edit_status">{{ __('status') }}</label>
                                    <select name="status" id="edit_status" class="form-control" required>
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status }}">{{ __($status) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="edit_admin_note">{{ __('admin_note') }}</label>
                                    <textarea name="admin_note" id="edit_admin_note" class="form-control" rows="3" maxlength="500"></textarea>
                                </div>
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
            return {
                sort: p.sort, order: p.order, limit: p.limit, offset: p.offset, search: p.search,
                status: $('#filter_status').val(),
            };
        }
        $('#filter_status').on('change', () => $('#table').bootstrapTable('refresh'));

        window.subscriptionRequestEvents = {
            'click .edit-data': function(e, value, row) {
                $('#edit_id').val(row.id);
                $('#edit_status').val(row.status);
                $('#edit_admin_note').val(row.admin_note || '');
                $('#edit_summary').text('#' + row.id + ' · ' + $('<div>').html(row.name).text() + ' · ' + $('<div>').html(row.plan_name).text());
            }
        };
    </script>
@endsection
