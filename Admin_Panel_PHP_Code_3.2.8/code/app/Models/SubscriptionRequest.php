<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionRequest extends Model
{
    protected $table = 'tbl_subscription_requests';

    public const STATUSES = ['pending', 'contacted', 'subscribed', 'cancelled'];

    protected $fillable = [
        'plan_id', 'plan_name', 'plan_price', 'user_id', 'name', 'email', 'phone',
        'message', 'status', 'admin_note', 'ip_address',
    ];

    protected $casts = [
        'plan_price' => 'float',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }
}
