<?php

namespace App\Models;

use App\Models\User;
use App\Models\Category;
use App\Models\Review;
use App\Models\Transaction;
use App\Models\Organizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    protected $fillable = [
        'category_id', 'organizer_id', 'title', 'description', 'date',
        'location', 'price', 'stock', 'poster_path', 'status', 'approved_by', 'approved_at', 'approval_notes'
    ];

    protected $casts = [
        'date' => 'datetime',
        'price' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    /**
     * Mark event as approved by admin
     */
    public function markApproved($adminUserId, ?string $notes = null)
    {
        $this->update([
            'status' => 'approved',
            'approved_by' => $adminUserId,
            'approved_at' => now(),
            'approval_notes' => $notes,
        ]);
    }

    /**
     * Mark event as rejected
     */
    public function markRejected(?string $notes = null)
    {
        $this->update([
            'status' => 'rejected',
            'approval_notes' => $notes,
        ]);
    }

    public function getPosterUrlAttribute()
    {
        if (! $this->poster_path) {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', $this->poster_path), '/');
        $publicPath = public_path('storage/' . $path);

        if (file_exists($publicPath) || \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return '/storage/' . $path;
        }

        return null;
    }

    /**
     * Relationship: Event milik category
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Relationship: Event milik user organizer
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    /**
     * Relationship: Event milik organizer (HIMA/Kepanitiaan)
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    /**
     * Relationship: Event memiliki banyak reviews
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Relationship: Event memiliki banyak transactions
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Scope: Filter event yang aktif/belum lewat
     */
    public function scopeActive($query)
    {
        return $query->where('date', '>=', now());
    }

    /**
     * Scope: Filter event berdasarkan organizer
     */
    public function scopeByOrganizer($query, $organizerId)
    {
        return $query->where('organizer_id', $organizerId);
    }

    /**
     * Method: Calculate total revenue dari event ini
     */
    public function calculateTotalRevenue()
    {
        return $this->transactions()
            ->where('status', 'completed')
            ->sum('organizer_revenue');
    }

    /**
     * Method: Get total tickets sold
     */
    public function getTicketsSold()
    {
        return $this->transactions()
            ->where('status', 'completed')
            ->count();
    }
}