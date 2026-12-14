<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'table_session_id',
        'guest_token',
        'status',
        'total_amount',
        'cancellable_until',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'cancellable_until' => 'datetime',
        ];
    }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['pending', 'awaiting_approval'], true)
            && $this->cancellable_until !== null
            && now()->lte($this->cancellable_until);
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
