<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizerAnalytic extends Model
{
    protected $fillable = [
        'organizer_id',
        'analytics_date',
        'new_events',
        'total_events_active',
        'tickets_sold',
        'gross_revenue',
        'platform_fees',
        'net_revenue',
        'page_views',
        'unique_visitors',
        'conversion_rate',
        'successful_transactions',
        'failed_transactions',
    ];

    protected $casts = [
        'analytics_date' => 'date',
        'gross_revenue' => 'decimal:2',
        'platform_fees' => 'decimal:2',
        'net_revenue' => 'decimal:2',
        'conversion_rate' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationship: Analytics milik organizer
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    /**
     * Scope: Get analytics untuk periode tertentu
     */
    public function scopeForPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('analytics_date', [$startDate, $endDate]);
    }

    /**
     * Scope: Get latest analytics
     */
    public function scopeLatest($query, $days = 30)
    {
        return $query->where('analytics_date', '>=', now()->subDays($days));
    }
}
