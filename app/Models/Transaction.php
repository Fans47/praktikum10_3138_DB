<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transaction extends Model
{
    protected $fillable = [
        'event_id',
        'organizer_id',
        'order_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'total_price',
        'platform_fee',
        'organizer_revenue',
        'status',
        'snap_token',
        'payout_status',
        'payout_date',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'organizer_revenue' => 'decimal:2',
        'payout_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationship: Transaction untuk event
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Relationship: Transaction untuk organizer
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    /**
     * Relationship: Transaction memiliki satu review
     */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /**
     * Scope: Filter completed transactions
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    /**
     * Scope: Filter pending payout
     */
    public function scopePendingPayout($query)
    {
        return $query->where('payout_status', 'pending');
    }

    /**
     * Scope: Filter berdasarkan organizer
     */
    public function scopeByOrganizer($query, $organizerId)
    {
        return $query->where('organizer_id', $organizerId);
    }

    /**
     * Scope: Filter berdasarkan periode
     */
    public function scopeForPeriod($query, $startDate, $endDate)
    {
        return $query->whereBetween('created_at', [$startDate, $endDate]);
    }
}

