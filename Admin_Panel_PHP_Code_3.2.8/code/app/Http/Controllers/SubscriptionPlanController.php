<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPlan;
use App\Services\ResponseService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Client CR #02: admin management of subscription plans. */
class SubscriptionPlanController extends Controller
{
    private const SORTABLE = ['id', 'name', 'price', 'duration', 'status', 'row_order', 'created_at'];

    public function index()
    {
        ResponseService::noAnyPermissionThenRedirect(['subscription-plan-list', 'subscription-plan-create', 'subscription-plan-edit', 'subscription-plan-delete']);
        try {
            return view('subscription-plans');
        } catch (Exception $e) {
            return ResponseService::logErrorRedirectResponse($e, 'SubscriptionPlanController -> index');
        }
    }

    public function show(Request $request)
    {
        ResponseService::noPermissionThenRedirect('subscription-plan-list');

        $offset = (int) $request->input('offset', 0);
        $limit = (int) $request->input('limit', 10);
        $sort = in_array($request->input('sort'), self::SORTABLE, true) ? $request->input('sort') : 'row_order';
        $order = strtoupper($request->input('order', 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $sql = SubscriptionPlan::withCount('requests')->orderBy($sort, $order);
        if ($request->filled('search')) {
            $search = $request->search;
            $sql->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhere('name', 'LIKE', "%{$search}%")
                    ->orWhere('price', 'LIKE', "%{$search}%");
            });
        }

        $total = $sql->count();
        $canEdit = auth()->user()->can('subscription-plan-edit');
        $canDelete = auth()->user()->can('subscription-plan-delete');

        $rows = $sql->skip($offset)->take($limit)->get()->map(function ($row) use ($canEdit, $canDelete) {
            $edit = $canEdit
                ? '<a class="dropdown-item edit-data" data-toggle="modal" data-target="#editDataModal" title="' . __('edit') . '"><i class="fa fa-pen mr-1 text-primary"></i>' . __('edit') . '</a>'
                : '';
            $delete = $canDelete
                ? '<a data-url="' . url('subscription-plans', $row->id) . '" class="dropdown-item delete-form" data-id="' . $row->id . '" title="' . __('delete') . '"><i class="fa fa-trash mr-1 text-danger"></i>' . __('delete') . '</a>'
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
                // Escaped for table cells; raw_* values feed the edit form inputs.
                'name' => e($row->name),
                'description' => e($row->description),
                'raw_name' => $row->name,
                'raw_description' => $row->description,
                'price' => $row->price,
                'price_label' => e($row->currency) . ' ' . number_format($row->price, 2),
                'currency' => $row->currency,
                'duration' => $row->duration,
                'duration_type' => $row->duration_type,
                'duration_label' => $row->duration_label,
                'features' => $row->features,
                'is_popular' => $row->is_popular,
                'status' => $row->status,
                'status_badge' => $row->status
                    ? '<span class="badge badge-success">' . __('active') . '</span>'
                    : '<span class="badge badge-danger">' . __('deactive') . '</span>',
                'popular_badge' => $row->is_popular ? '<span class="badge badge-warning">' . __('popular') . '</span>' : '-',
                'row_order' => $row->row_order,
                'requests_count' => $row->requests_count,
                'operate' => $operate,
            ];
        });

        return response()->json(['total' => $total, 'rows' => $rows]);
    }

    public function store(Request $request)
    {
        ResponseService::noPermissionThenRedirect('subscription-plan-create');
        try {
            $validator = Validator::make($request->all(), $this->rules());
            if ($validator->fails()) {
                return ResponseService::validationError($validator->errors()->first());
            }
            SubscriptionPlan::create($this->payload($request));
            return ResponseService::successResponse(__('created_success'));
        } catch (Exception $e) {
            return ResponseService::logErrorResponse($e, 'SubscriptionPlanController -> store');
        }
    }

    public function update(Request $request, string $id)
    {
        ResponseService::noPermissionThenRedirect('subscription-plan-edit');
        try {
            $validator = Validator::make($request->all(), $this->rules());
            if ($validator->fails()) {
                return ResponseService::validationError($validator->errors()->first());
            }
            SubscriptionPlan::findOrFail($request->edit_id ?: $id)->update($this->payload($request));
            return ResponseService::successResponse(__('updated_success'));
        } catch (ModelNotFoundException $e) {
            return ResponseService::errorResponse(__('No Data Found'), null, 404);
        } catch (Exception $e) {
            return ResponseService::logErrorResponse($e, 'SubscriptionPlanController -> update');
        }
    }

    public function destroy(string $id)
    {
        ResponseService::noPermissionThenRedirect('subscription-plan-delete');
        try {
            // Existing requests keep their plan name/price snapshot (plan_id is nulled by the FK).
            SubscriptionPlan::findOrFail($id)->delete();
            return ResponseService::successResponse(__('deleted_success'));
        } catch (ModelNotFoundException $e) {
            return ResponseService::errorResponse(__('No Data Found'), null, 404);
        } catch (Exception $e) {
            return ResponseService::logErrorResponse($e, 'SubscriptionPlanController -> destroy');
        }
    }

    private function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'price' => 'required|numeric|min:0|max:99999999',
            'currency' => 'nullable|string|size:3',
            'duration' => 'required_unless:duration_type,lifetime|nullable|integer|min:1|max:3650',
            'duration_type' => ['required', Rule::in(SubscriptionPlan::DURATION_TYPES)],
            'features' => 'nullable|string|max:5000',
            'row_order' => 'nullable|integer|min:0|max:9999',
        ];
    }

    private function payload(Request $request): array
    {
        return [
            'name' => trim($request->name),
            'description' => $request->description ? trim($request->description) : null,
            'price' => round((float) $request->price, 2),
            'currency' => strtoupper($request->currency ?: 'INR'),
            'duration' => $request->duration_type === 'lifetime' ? 1 : (int) $request->duration,
            'duration_type' => $request->duration_type,
            'features' => $request->features ? trim($request->features) : null,
            'is_popular' => $request->boolean('is_popular') ? 1 : 0,
            'status' => $request->boolean('status') ? 1 : 0,
            'row_order' => (int) ($request->row_order ?? 0),
        ];
    }
}
