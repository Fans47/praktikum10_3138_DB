<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Event;
use App\Models\Organizer;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'role', 'organizer_id', 'organizer_role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relationship: User sebagai organizer (penyelenggara event)
     */
    public function ownedEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }

    /**
     * Relationship: User anggota dari organizer
     */
    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    /**
     * Scope: Filter superadmin users
     */
    public function scopeSuperAdmin($query)
    {
        return $query->where('role', 'superadmin');
    }

    /**
     * Scope: Filter organizer users
     */
    public function scopeOrganizerUser($query)
    {
        return $query->where('role', 'organizer');
    }

    /**
     * Scope: Filter regular users
     */
    public function scopeRegularUser($query)
    {
        return $query->where('role', 'user');
    }

    /**
     * Scope: Filter active users
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Method: Check if user is superadmin
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    /**
     * Method: Check if user is organizer admin/owner
     */
    public function isOrganizerAdmin(): bool
    {
        return $this->organizer_role === 'owner' || $this->organizer_role === 'admin';
    }

    /**
     * Method: Check if user is organizer owner
     */
    public function isOrganizerOwner(): bool
    {
        return $this->organizer_role === 'owner';
    }

    /**
     * Legacy relationship for backward compatibility
     */
    public function events(): HasMany
    {
        return $this->ownedEvents();
    }
}
