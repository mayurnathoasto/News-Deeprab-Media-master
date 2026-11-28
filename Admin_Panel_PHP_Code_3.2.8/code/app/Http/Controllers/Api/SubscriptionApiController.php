<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\SubscriptionRequest;
use App\Services\ResponseService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

/** Client CR #02: public subscription plans + plan requests for the website. */
class SubscriptionApiController extends Controller
{
    public function getSubscriptionPlans()
    {
        try {
            $plans = SubscriptionPlan::active()
                ->orderBy('row_order')
                ->orderBy('price')
                ->get()
                ->map(fn (SubscriptionPlan $plan) => [
                    'id' => $plan->id,
                    'name' => $plan->name,
                    'description' => $plan->description,
                    'price' => $plan->price,
                    'currency' => $plan->currency,
                    'duration' => $plan->duration,
                    'duration_type' => $plan->duration_type,
                    'duration_label' => $plan->duration_label,
                    'features' => $plan->feature_list,
                    'is_popular' => (bool) $plan->is_popular,
                ]);

            return ResponseService::successResponse(__('Data fetched successfully'), [
                'total' => $plans->count(),
                'data' => $plans,
            ]);
        } catch (Exception $e) {
            return ResponseService::logErrorResponse($e, 'SubscriptionApiController -> getSubscriptionPlans');
        }
    }

    public function setSubscriptionRequest(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plan_id' => 'required|integer',
            'name' => 'required|string|max:120',
            'email' => 'required|email:rfc|max:191',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{6,20}$/'],
            'message' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return ResponseService::validationError($validator->errors()->first());
        }

        try {
            $plan = SubscriptionPlan::active()->find($request->plan_id);
            if (!$plan) {
                return ResponseService::errorResponse(__('This plan is no longer available'), null, 404);
            }

            $email = strtolower(trim($request->email));

            // Avoid duplicate open requests for the same plan from the same email.
            $existing = SubscriptionRequest::where('plan_id', $plan->id)
                ->where('email', $email)
                ->whereIn('status', ['pending', 'contacted'])
                ->first();
            if ($existing) {
                return ResponseService::successResponse(__('We already have your request for this plan. Our team will contact you shortly.'), [
                    'id' => $existing->id,
                    'status' => $existing->status,
                ]);
            }

            $subscriptionRequest = SubscriptionRequest::create([
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'plan_price' => $plan->price,
                'user_id' => Auth::guard('sanctum')->id(),
                'name' => trim(strip_tags($request->name)),
                'email' => $email,
                'phone' => $request->phone ? trim($request->phone) : null,
                'message' => $request->message ? trim(strip_tags($request->message)) : null,
                'status' => 'pending',
                'ip_address' => $request->ip(),
            ]);

            return ResponseService::successResponse(__('Thank you! Your subscription request has been received. Our team will contact you shortly.'), [
                'id' => $subscriptionRequest->id,
                'status' => $subscriptionRequest->status,
            ]);
        } catch (Exception $e) {
            return ResponseService::logErrorResponse($e, 'SubscriptionApiController -> setSubscriptionRequest');
        }
    }
}
