@extends('admin.layouts.master')

@section('title', 'Restoran ve Konum Ayarları')

@section('page-title', 'Restoran, Konum & Güvenlik Ayarları')

@section('content')
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-outline card-primary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="bi bi-geo-alt me-2"></i>İşletme Konumu &amp; Güvenlik Modu</h3>
                <button type="button" id="detect-restaurant-location" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-crosshair me-1"></i>Mevcut Konumumu Al
                </button>
            </div>

            <form method="POST" action="{{ route('admin.restaurant.update') }}">
                @csrf
                @method('PUT')

                <div class="card-body">
                    <div class="mb-3">
                        <label for="restaurant_name" class="form-label">Restoran Adı</label>
                        <input
                            type="text"
                            id="restaurant_name"
                            name="name"
                            class="form-control"
                            value="{{ old('name', $restaurant->name) }}"
                            maxlength="120"
                            required
                        >
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="restaurant_latitude" class="form-label">Enlem (Latitude)</label>
                            <input
                                type="number"
                                id="restaurant_latitude"
                                name="latitude"
                                class="form-control"
                                step="0.0000001"
                                min="-90"
                                max="90"
                                value="{{ old('latitude', $restaurant->latitude) }}"
                                required
                            >
                        </div>

                        <div class="col-md-6">
                            <label for="restaurant_longitude" class="form-label">Boylam (Longitude)</label>
                            <input
                                type="number"
                                id="restaurant_longitude"
                                name="longitude"
                                class="form-control"
                                step="0.0000001"
                                min="-180"
                                max="180"
                                value="{{ old('longitude', $restaurant->longitude) }}"
                                required
                            >
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="geofence_radius_meters" class="form-label">İzin Verilen Yarıçap (Metre)</label>
                        <input
                            type="number"
                            id="geofence_radius_meters"
                            name="geofence_radius_meters"
                            class="form-control"
                            min="10"
                            max="5000"
                            value="{{ old('geofence_radius_meters', $restaurant->geofence_radius_meters) }}"
                            required
                        >
                        <div class="form-text">
                            Müşteriler bu yarıçap içindeyken sipariş verebilir. Kapalı mekan GPS sapması için 50–100 metre önerilir.
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="mb-3">
                        <label for="security_mode" class="form-label fw-semibold">Sipariş Güvenlik Modu</label>
                        <select id="security_mode" name="security_mode" class="form-select" required>
                            @foreach (\App\Models\Restaurant::SECURITY_MODES as $modeKey => $modeLabel)
                                <option value="{{ $modeKey }}" @selected(old('security_mode', $restaurant->security_mode) === $modeKey)>
                                    {{ $modeLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <input type="hidden" name="require_host_approval" value="0">
                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="require_host_approval"
                                name="require_host_approval"
                                value="1"
                                @checked(old('require_host_approval', $restaurant->require_host_approval))
                            >
                            <label class="form-check-label" for="require_host_approval">
                                Yan Masa Koruması (Host Onayı)
                            </label>
                        </div>
                        <div class="form-text">
                            Açık olduğunda, aynı masaya katılan 2. ve sonraki cihazlar ilk müşterinin (Host) ekranından onay almadan sepete ürün ekleyemez.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="trusted_wifi_ip" class="form-label">Güvenilir Restoran Wi-Fi IP Adresi (İsteğe Bağlı)</label>
                        <div class="input-group">
                            <input
                                type="text"
                                id="trusted_wifi_ip"
                                name="trusted_wifi_ip"
                                class="form-control"
                                value="{{ old('trusted_wifi_ip', $restaurant->trusted_wifi_ip) }}"
                                placeholder="Örn: 88.240.12.34"
                            >
                            <button type="button" id="use-current-ip-btn" class="btn btn-outline-secondary" data-current-ip="{{ $currentIp }}">
                                Mevcut IP ({{ $currentIp }})
                            </button>
                        </div>
                        <div class="form-text">
                            Tanımlanırsa restoranın Wi-Fi ağından bağlanan cihazlar GPS izni vermeden otomatik doğrulanır. Boş bırakılırsa sadece konum kullanılır.
                        </div>
                    </div>

                    <div id="restaurant-geo-status" class="small text-muted"></div>
                </div>

                <div class="card-footer d-flex justify-content-between align-items-center">
                    <a
                        id="open-maps-link"
                        href="https://www.google.com/maps?q={{ $restaurant->latitude }},{{ $restaurant->longitude }}"
                        target="_blank"
                        rel="noopener"
                        class="btn btn-outline-secondary btn-sm"
                    >
                        <i class="bi bi-map me-1"></i>Haritada Görüntüle
                    </a>
                    <button type="submit" class="btn btn-primary">Ayarları Kaydet</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-outline card-info h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-shield-check me-2"></i>Güvenlik Modları Rehberi</h3>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="fw-semibold">1. İlk Siparişte Garson Onayı (Önerilen)</div>
                    <p class="small text-muted mb-0">
                        Müşteri QR okutur okutmaz menüyü görür ve PIN girmeden ilk siparişini oluşturur. İlk sipariş garson paneline onay için düşer; onaylandıktan sonra o masanın tüm ek siparişleri doğrudan mutfağa gider.
                    </p>
                </div>
                <div class="mb-3">
                    <div class="fw-semibold">2. Sadece Konum / Wi-Fi Doğrulaması</div>
                    <p class="small text-muted mb-0">
                        PIN ve garson onayı olmadan, restoran yarıçapındaki veya güvenilir Wi-Fi ağındaki cihazlar doğrudan sipariş verebilir.
                    </p>
                </div>
                <div class="mb-3">
                    <div class="fw-semibold">3. 4 Haneli Masa PIN Kodu</div>
                    <p class="small text-muted mb-0">
                        Garson masayı açar ve üretilen 4 haneli PIN kodunu müşteriyle paylaşır. PIN girilmeden oturuma katılınamaz.
                    </p>
                </div>
                <div class="border-top pt-3 small text-muted">
                    Aktif mod: <strong>{{ \App\Models\Restaurant::SECURITY_MODES[$restaurant->security_mode] ?? $restaurant->security_mode }}</strong>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const detectBtn = document.getElementById('detect-restaurant-location');
    const latInput = document.getElementById('restaurant_latitude');
    const lngInput = document.getElementById('restaurant_longitude');
    const statusEl = document.getElementById('restaurant-geo-status');
    const mapsLink = document.getElementById('open-maps-link');
    const useIpBtn = document.getElementById('use-current-ip-btn');
    const ipInput = document.getElementById('trusted_wifi_ip');

    const updateMapsLink = () => {
        if (latInput.value && lngInput.value) {
            mapsLink.href = `https://www.google.com/maps?q=${encodeURIComponent(latInput.value)},${encodeURIComponent(lngInput.value)}`;
        }
    };

    latInput.addEventListener('input', updateMapsLink);
    lngInput.addEventListener('input', updateMapsLink);

    if (useIpBtn && ipInput) {
        useIpBtn.addEventListener('click', () => {
            ipInput.value = useIpBtn.dataset.currentIp || '';
        });
    }

    detectBtn.addEventListener('click', () => {
        if (!navigator.geolocation) {
            statusEl.textContent = 'Tarayıcınız konum özelliğini desteklemiyor.';
            return;
        }

        statusEl.textContent = 'Konum alınıyor...';

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                latInput.value = pos.coords.latitude.toFixed(7);
                lngInput.value = pos.coords.longitude.toFixed(7);
                updateMapsLink();
                statusEl.textContent = 'Konum alanları dolduruldu. Kaydetmek için "Ayarları Kaydet" butonuna basın.';
            },
            () => {
                statusEl.textContent = 'Konum alınamadı. Tarayıcı konum iznini kontrol edin veya koordinatları elle girin.';
            },
            { enableHighAccuracy: true, timeout: 8000 }
        );
    });
})();
</script>
@endpush
