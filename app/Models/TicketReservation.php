<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketReservation extends Model
{
    protected $fillable = [
        'event_id',
        'transaction_id',
        'status',
        'reserved_at',
        'expires_at',
        'confirmed_at',
        'released_at',
        'notes',
    ];

    protected $casts = [
        'reserved_at' => 'datetime',
        'expires_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'released_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Relationship: Reservation milik Event
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Relationship: Reservation milik Transaction
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    /**
     * Scope: Filter active reservations (belum expired)
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'reserved')
                     ->where('expires_at', '>', now());
    }

    /**
     * Scope: Filter expired reservations
     */
    public function scopeExpired($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'reserved')
              ->where('expires_at', '<=', now());
        })->orWhere('status', 'expired');
    }

    /**
     * Scope: Filter confirmed (pembayaran berhasil)
     */
    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    /**
     * Scope: Filter by event
     */
    public function scopeByEvent($query, $eventId)
    {
        return $query->where('event_id', $eventId);
    }

    /**
     * Method: Get total reserved tickets untuk event tertentu (untuk warning di UI)
     */
    public static function getTotalReservedByEvent($eventId)
    {
        return self::byEvent($eventId)
                   ->active()
                   ->count();
    }

    /**
     * Method: Check apakah tiket bisa di-reserve
     */
    public static function canReserve(Event $event): bool
    {
        $totalReserved = self::getTotalReservedByEvent($event->id);
        return ($event->stock - $totalReserved) > 0;
    }

    /**
     * Method: Get available stock (considering reservations)
     */
    public static function getAvailableStock(Event $event): int
    {
        $totalReserved = self::getTotalReservedByEvent($event->id);
        return max(0, $event->stock - $totalReserved);
    }
}
