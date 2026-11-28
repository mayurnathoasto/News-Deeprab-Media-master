<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionRequest;
use App\Services\ResponseService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Client CR #02: subscription requests submitted from the website's plans page. */
class SubscriptionRequestController extends Controller
{
    private const SORTABLE = ['id', 'name', 'email', 'plan_name', 'plan_price', 'status', 'created_at'];

    private const STATUS_BADGES = [
        'pending' => 'badge-warning',
        'contacted' => 'badge-info',
        'subscribed' => 'badge-success',
        'cancelled' => 'badge-secondary',
    ];

    public function index()
    {
        ResponseService::noAnyPermissionThenRedirect(['subscription-request-list', 'subscription-request-edit', 'subscription-request-delete']);
        try {
            $counts = SubscriptionRequest::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
            return view('subscription-requests', ['counts' => $counts, 'statuses' => SubscriptionRequest::STATUSES]);
        } catch (Exception $e) {
            return ResponseService::logErrorRedirectResponse($e, 'SubscriptionRequestController -> index');
        }
    }

    public function show(Request $request)
    {
        ResponseService::noPermissionThenRedirect('subscription-request-list');

        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', 10);
        $sort = in_array($request->input('sort'), self::SORTABLE, true) ? $request->input('sort') : 'id';
        $order = strtoupper($request->input('order', 'DESC')) === 'ASC' ? 'ASC' : 'DESC';

        $sql = SubscriptionRequest::orderBy($sort, $order);
        if ($request->filled('status') && in_array($request->status, SubscriptionRequest::STATUSES, true)) {
            $sql->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $sql->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhere('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('plan_name', 'LIKE', "%{$search}%");
            });
        }

        $total = $sql->count();
        $canEdit = auth()->user()->can('subscription-request-edit');
        $canDelete = auth()->user()->can('subscription-request-delete');

        $rows = $sql->skip($offset)->take($limit)->get()->map(function ($row) use ($canEdit, $canDelete) {
            $edit = $canEdit
                ? '<a class="dropdown-item edit-data" data-toggle="modal" data-target="#editDataModal" title="' . __('update_status') . '"><i class="fa fa-pen mr-1 text-primary"></i>' . __('update_status') . '</a>'
                : '';
            $delete = $canDelete
                ? '<a data-url="' . url('subscription-requests', $row->id) . '" class="dropdown-item delete-form" data-id="' . $row->id . '" title="' . __('delete') . '"><i class="fa fa-trash mr-1 text-danger"></i>' . __('delete') . '</a>'
                : '';
            $operate = ($canEdit || $canDelete)
                ? '<div class="dropdown">
                        <a href="javascript:void(0)" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <button class="btn btn-primary btn-sm px-3"><i class="fas fa-ellipsis-v"></i></button>
                        </a>
                        <div class="dropdown-menu dropdown-scrollbar">' . $edit . $delete . '</div>
                    </div>'
                : '';

            return [
                'id' => $row->id,
                'name' => e($row->name),
                'email' => '<a href="mailto:' . e($row->email) . '">' . e($row->email) . '</a>',
                'phone' => $row->phone ? '<a href="tel:' . e($row->phone) . '">' . e($row->phone) . '</a>' : '-',
                'plan_name' => e($row->plan_name),
                'plan_price' => number_format((float) $row->plan_price, 2),
                'message' => $row->message ? e($row->message) : '-',
                'status' => $row->status,
                'status_badge' => '<span class="badge ' . (self::STATUS_BADGES[$row->status] ?? 'badge-light') . '">' . __($row->status) . '</span>',
                'admin_note' => $row->admin_note,
                'created_at' => optional($row->created_at)->format('d-m-Y h:i A'),
                'operate' => $operate,
            ];
        });

        return response()->json(['total' => $total, 'rows' => $rows]);
    }

    public function update(Request $request, string $id)
    {
        ResponseService::noPermissionThenRedirect('subscription-request-edit');
        try {
            $validator = Validator::make($request->all(), [
                'status' => ['required', Rule::in(SubscriptionRequest::STATUSES)],
                'admin_note' => 'nullable|string|max:500',
            ]);
            if ($validator->fails()) {
                return ResponseService::validationError($validator->errors()->first());
            }
            SubscriptionRequest::findOrFail($request->edit_id ?: $id)->update([
                'status' => $request->status,
                'admin_note' => $request->admin_note,
            ]);
            return ResponseService::successResponse(__('updated_success'));
        } catch (ModelNotFoundException $e) {
            return ResponseService::errorResponse(__('No Data Found'), null, 404);
        } catch (Exception $e) {
            return ResponseService::logErrorResponse($e, 'SubscriptionRequestController -> update');
        }
    }

    public function destroy(string $id)
    {
        ResponseService::noPermissionThenRedirect('subscription-request-delete');
        try {
            SubscriptionRequest::findOrFail($id)->delete();
            return ResponseService::successResponse(__('deleted_success'));
        } catch (ModelNotFoundException $e) {
            return ResponseService::errorResponse(__('No Data Found'), null, 404);
        } catch (Exception $e) {
            return ResponseService::logErrorResponse($e, 'SubscriptionRequestController -> destroy');
        }
    }
}
