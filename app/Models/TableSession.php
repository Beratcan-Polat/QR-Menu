<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TableSession extends Model
{
    public const IDLE_TIMEOUT_HOURS = 4;

    protected $fillable = [
        'table_id',
        'pin_code',
        'status',
        'opened_at',
        'approved_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'opened_at' => 'datetime',
            'approved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['awaiting_approval', 'open']);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function isAwaitingApproval(): bool
    {
        return $this->status === 'awaiting_approval';
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['awaiting_approval', 'open'], true);
    }

    public function isIdleExpired(): bool
    {
        $lastActivity = $this->updated_at ?? $this->opened_at;

        if (! $lastActivity) {
            return false;
        }

        return $lastActivity->lt(now()->subHours(self::IDLE_TIMEOUT_HOURS));
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(RestaurantTable::class, 'table_id');
    }

    public function guests(): HasMany
    {
        return $this->hasMany(TableSessionGuest::class);
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function waiterCalls(): HasMany
    {
        return $this->hasMany(WaiterCall::class);
    }
}
