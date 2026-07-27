<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Organizer extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'description',
        'logo_path',
        'email',
        'phone',
        'address',
        'total_revenue',
        'total_events',
        'total_tickets_sold',
        'status',
        'verified_at',
        'verified_by',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'total_revenue' => 'decimal:2',
    ];

    /**
     * Relationship: Organizer memiliki banyak users
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Relationship: Organizer memiliki banyak events
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * Relationship: Organizer memiliki banyak transactions
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Relationship: Organizer memiliki banyak analytics records
     */
    public function analytics(): HasMany
    {
        return $this->hasMany(OrganizerAnalytic::class);
    }

    /**
     * Relationship: Organizer memiliki banyak payouts
     */
    public function payouts(): HasMany
    {
        return $this->hasMany(OrganizerPayout::class);
    }

    /**
     * Relationship: User yang verifikasi organizer ini
     */
    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Scope: Filter organizer yang active
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope: Filter organizer yang pending verification
     */
    public function scopePendingVerification($query)
    {
        return $query->where('status', 'pending_verification');
    }

    /**
     * Scope: Filter organizer yang suspended
     */
    public function scopeSuspended($query)
    {
        return $query->where('status', 'suspended');
    }

    /**
     * Method: Approve organizer
     */
    public function approve(User $approvedBy, ?string $notes = null): void
    {
        $this->update([
            'status' => 'active',
            'verified_at' => now(),
            'verified_by' => $approvedBy->id,
        ]);
    }

    /**
     * Method: Reject/suspend organizer
     */
    public function suspend(?string $reason = null): void
    {
        $this->update([
            'status' => 'suspended',
        ]);
    }

    /**
     * Method: Calculate total revenue from transactions
     */
    public function calculateTotalRevenue(): void
    {
        $total = $this->transactions()
            ->where('status', 'completed')
            ->sum('organizer_revenue');

        $this->update(['total_revenue' => $total]);
    }

    /**
     * Method: Get owner user
     */
    public function getOwner(): ?User
    {
        return $this->users()
            ->where('organizer_role', 'owner')
            ->first();
    }
}
