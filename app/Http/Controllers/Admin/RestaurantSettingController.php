<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RestaurantSettingController extends Controller
{
    public function edit(Request $request): View
    {
        $restaurant = Restaurant::firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Örnek Restoran',
                'latitude' => 41.0369440,
                'longitude' => 28.9850000,
                'geofence_radius_meters' => 75,
                'security_mode' => 'first_order_approval',
                'require_host_approval' => false,
                'trusted_wifi_ip' => null,
            ]
        );

        $currentIp = $request->ip();

        return view('admin.restaurant.edit', compact('restaurant', 'currentIp'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'security_mode' => ['required', 'in:' . implode(',', array_keys(Restaurant::SECURITY_MODES))],
            'require_host_approval' => ['nullable', 'boolean'],
            'trusted_wifi_ip' => ['nullable', 'ip'],
        ], [
            'name.required' => 'Restoran adı zorunludur.',
            'latitude.required' => 'Enlem değeri zorunludur.',
            'latitude.between' => 'Enlem -90 ile 90 arasında olmalıdır.',
            'longitude.required' => 'Boylam değeri zorunludur.',
            'longitude.between' => 'Boylam -180 ile 180 arasında olmalıdır.',
            'geofence_radius_meters.required' => 'Yarıçap değeri zorunludur.',
            'geofence_radius_meters.min' => 'Yarıçap en az 10 metre olmalıdır.',
            'geofence_radius_meters.max' => 'Yarıçap en fazla 5000 metre olabilir.',
            'security_mode.required' => 'Güvenlik modu seçimi zorunludur.',
            'trusted_wifi_ip.ip' => 'Geçerli bir IP adresi giriniz.',
        ]);

        $restaurant = Restaurant::firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Örnek Restoran',
                'latitude' => 41.0369440,
                'longitude' => 28.9850000,
                'geofence_radius_meters' => 75,
                'security_mode' => 'first_order_approval',
                'require_host_approval' => false,
                'trusted_wifi_ip' => null,
            ]
        );

        $restaurant->update([
            'name' => trim($validated['name']),
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'geofence_radius_meters' => (int) $validated['geofence_radius_meters'],
            'security_mode' => $validated['security_mode'],
            'require_host_approval' => $request->boolean('require_host_approval'),
            'trusted_wifi_ip' => $validated['trusted_wifi_ip'] ? trim($validated['trusted_wifi_ip']) : null,
        ]);

        return redirect()
            ->route('admin.restaurant.edit')
            ->with('success', 'Restoran konum ve güvenlik ayarları güncellendi.');
    }
}
