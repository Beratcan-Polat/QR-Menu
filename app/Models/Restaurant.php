<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Restaurant extends Model
{
    public const SECURITY_MODES = [
        'first_order_approval' => 'İlk Siparişte Garson Onayı (Önerilen — PIN Yok)',
        'geofence_only' => 'Sadece Konum / Wi-Fi Doğrulaması (Tam Otomatik)',
        'pin_required' => '4 Haneli Masa PIN Kodu Zorunlu',
    ];

    protected $fillable = [
        'name',
        'latitude',
        'longitude',
        'geofence_radius_meters',
        'security_mode',
        'require_host_approval',
        'trusted_wifi_ip',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'geofence_radius_meters' => 'integer',
            'require_host_approval' => 'boolean',
        ];
    }

    public function usesPin(): bool
    {
        return $this->security_mode === 'pin_required';
    }

    public function requiresFirstOrderApproval(): bool
    {
        return $this->security_mode === 'first_order_approval';
    }

    public function matchesTrustedWifiIp(?string $clientIp): bool
    {
        if (! $this->trusted_wifi_ip || ! $clientIp) {
            return false;
        }

        return hash_equals(trim($this->trusted_wifi_ip), trim($clientIp));
    }

    public function tables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }
}
