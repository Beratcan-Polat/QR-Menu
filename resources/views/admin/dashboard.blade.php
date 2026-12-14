@extends('admin.layouts.master')

@section('title', 'Kontrol Paneli')

@section('page-title', 'Kontrol Paneli & Ciro Özeti')

@section('content')
@php
    $formatMoney = fn (int $kurus): string => number_format($kurus / 100, 2, ',', '.') . ' TL';

    $methodLabels = [
        'online_card' => 'Online Kart',
        'table_pos' => 'Masada POS',
        'cashier' => 'Kasada Ödeme',
    ];
@endphp

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-success"><i class="bi bi-cash-stack"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Bugünkü Ciro</span>
                <span class="info-box-number fs-5">{{ $formatMoney($gunlukCiro) }}</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-primary"><i class="bi bi-calendar-week"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Bu Haftaki Ciro</span>
                <span class="info-box-number fs-5">{{ $formatMoney($haftalikCiro) }}</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-info"><i class="bi bi-calendar-month"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Bu Aylık Ciro</span>
                <span class="info-box-number fs-5">{{ $formatMoney($aylikCiro) }}</span>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="info-box shadow-sm">
            <span class="info-box-icon text-bg-warning"><i class="bi bi-activity"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Anlık Durum</span>
                <span class="info-box-number small fw-semibold">
                    {{ $openTablesCount }} Masa &middot; {{ $activeOrdersCount }} Sipariş &middot; {{ $pendingCallsCount }} Çağrı
                </span>
            </div>
        </div>
    </div>
</div>

{{-- ORTA SATIR: Son 7 Günlük Ciro Grafiği + Ödeme Yöntemi Dağılımı --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card card-outline card-primary h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-bar-chart-line me-2"></i>Son 7 Günlük Ciro (TL)</h3>
            </div>
            <div class="card-body">
                {{-- Chart.js grafiği bu canvas içine çizilecek --}}
                <canvas id="dailyRevenueChart" height="110"></canvas>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-outline card-success h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-credit-card me-2"></i>Ödeme Yöntemleri (Bu Ay)</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Yöntem</th>
                            <th class="text-center">Adet</th>
                            <th class="text-end">Toplam</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($methodLabels as $key => $label)
                            @php $row = $paymentMethods->get($key); @endphp
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="text-center">{{ (int) ($row->payment_count ?? 0) }}</td>
                                <td class="text-end fw-semibold">{{ $formatMoney((int) ($row->total_amount ?? 0)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- ALT SATIR: En Çok Satan 5 Ürün --}}
<div class="row g-3">
    <div class="col-12">
        <div class="card card-outline card-secondary">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-trophy me-2"></i>En Çok Satan 5 Ürün</h3>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Ürün Adı</th>
                                <th class="text-center">Satış Adedi</th>
                                <th class="text-end">Toplam Satış Tutarı</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($topProducts as $item)
                                <tr>
                                    <td class="fw-semibold">{{ $item->product_name }}</td>
                                    <td class="text-center">
                                        <span class="badge text-bg-primary">{{ (int) $item->total_quantity }} adet</span>
                                    </td>
                                    <td class="text-end fw-semibold">{{ $formatMoney((int) $item->total_revenue) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Henüz tamamlanmış sipariş verisi bulunmuyor.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
{{-- Chart.js kütüphanesini CDN üzerinden yüklüyoruz --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(() => {
    const ctx = document.getElementById('dailyRevenueChart');
    if (!ctx) return;

    // Controller'dan gelen PHP dizilerini güvenli şekilde JSON'a çevirip grafiğe veriyoruz
    const labels = @json($chartLabels);
    const values = @json($chartValues);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Günlük Ciro (TL)',
                data: values,
                backgroundColor: 'rgba(13, 110, 253, 0.75)',
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });
})();
</script>
@endpush