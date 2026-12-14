<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TableSessionGuest extends Model
{
    protected $fillable = [
        'table_session_id',
        'guest_token',
        'nickname',
        'is_host',
        'approval_status',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'is_host' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function tableSession(): BelongsTo
    {
        return $this->belongsTo(TableSession::class);
    }
}
