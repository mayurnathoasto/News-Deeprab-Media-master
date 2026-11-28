<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubscriptionPlan extends Model
{
    protected $table = 'tbl_subscription_plans';

    public const DURATION_TYPES = ['day', 'month', 'year', 'lifetime'];

    protected $fillable = [
        'name', 'description', 'price', 'currency', 'duration', 'duration_type',
        'features', 'is_popular', 'status', 'row_order',
    ];

    protected $casts = [
        'price' => 'float',
        'duration' => 'integer',
        'is_popular' => 'integer',
        'status' => 'integer',
        'row_order' => 'integer',
    ];

    public function requests(): HasMany
    {
        return $this->hasMany(SubscriptionRequest::class, 'plan_id');
    }

    /** Features stored one-per-line, returned as a clean array. */
    public function getFeatureListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->features))));
    }

    /** Human readable period, e.g. "1 month", "6 months", "Lifetime". */
    public function getDurationLabelAttribute(): string
    {
        if ($this->duration_type === 'lifetime') {
            return 'Lifetime';
        }
        $n = max(1, (int) $this->duration);
        return $n . ' ' . $this->duration_type . ($n > 1 ? 's' : '');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 1);
    }
}
