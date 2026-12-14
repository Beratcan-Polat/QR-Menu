<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;


class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_id',
        'product_name',
        'unit_price',
        'quantity',
        'paid_quantity',
        'selected_options',
        'locked_until',
        'locked_by_guest_token',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'paid_quantity' => 'integer',
            'selected_options' => 'array',
            'locked_until' => 'datetime',
        ];
    }

    public function remainingQuantity(): int
    {
        return max(0, $this->quantity - $this->paid_quantity);
    }

    public function isLockedFor(string $guestToken): bool
    {
        return $this->locked_until !== null
            && now()->lt($this->locked_until)
            && $this->locked_by_guest_token !== $guestToken;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function payments(): BelongsToMany
    {
        return $this->belongsToMany(Payment::class, 'payment_order_item')
            ->withPivot(['quantity', 'amount'])
            ->withTimestamps();
    }
}
