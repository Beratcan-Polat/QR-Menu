@extends('admin.layouts.master')

@section('title', 'Adisyon Detayı #' . $session->id)

@section('page-title', 'Adisyon Detayı #' . $session->id)

@section('content')
@php
    $formatMoney = fn (int $kurus): string => number_format($kurus / 100, 2, ',', '.') . ' TL';

    $splitLabels = [
        'full' => 'Tam Ödeme',
        'equal' => 'Eşit Tutar Bölümü',
        'by_items' => 'Ürün Bazlı Ödeme',
    ];

    $methodLabels = [
        'online_card' => 'Online Kart',
        'table_pos' => 'Masada POS',
        'cashier' => 'Kasada Ödeme',
    ];

    $statusLabels = [
        'pending' => 'Bekliyor',
        'preparing' => 'Hazırlanıyor',
        'ready' => 'Hazır',
        'served' => 'Servis Edildi',
        'cancelled' => 'İptal Edildi',
    ];

    $paymentStatusLabels = [
        'pending' => ['label' => 'Bekliyor', 'badge' => 'text-bg-warning'],
        'paid' => ['label' => 'Ödendi', 'badge' => 'text-bg-success'],
        'failed' => ['label' => 'Başarısız', 'badge' => 'text-bg-danger'],
    ];

    $guestNames = $session->guests->pluck('nickname', 'guest_token');
@endphp

<div class="mb-3">
    <a href="{{ route('admin.sessions.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Geçmiş Adisyonlara Dön
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-muted">Masa &amp; PIN</div>
                <div class="fs-5 fw-bold">{{ $session->table?->table_number ?? '-' }} (PIN: {{ $session->pin_code }})</div>
                <div class="small text-muted mt-2">
                    Açılış: {{ $session->opened_at?->format('d.m.Y H:i') }}<br>
                    Kapanış: {{ $session->closed_at?->format('d.m.Y H:i') ?? 'Açık' }}
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-muted">Adisyon Özeti</div>
                <div class="d-flex justify-content-between mt-2">
                    <span>Sipariş Toplamı:</span>
                    <strong>{{ $formatMoney($ordersTotal) }}</strong>
                </div>
                <div class="d-flex justify-content-between mt-1">
                    <span>Tahsil Edilen:</span>
                    <strong class="text-success">{{ $formatMoney($paidTotal) }}</strong>
                </div>
                <div class="d-flex justify-content-between mt-1 border-top pt-1">
                    <span>Kalan:</span>
                    <strong>{{ $formatMoney(max(0, $ordersTotal - $paidTotal)) }}</strong>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="small text-muted mb-2">Masaya Katılan Misafirler ({{ $session->guests->count() }})</div>
                @forelse ($session->guests as $guest)
                    <span class="badge text-bg-light border me-1 mb-1">{{ $guest->nickname ?: 'Misafir' }}</span>
                @empty
                    <span class="text-muted small">Misafir kaydı yok.</span>
                @endforelse
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-outline card-info h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-receipt me-2"></i>Verilen Siparişler</h3>
            </div>
            <div class="card-body">
                @forelse ($session->orders as $order)
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong>Sipariş #{{ $order->id }}</strong>
                            <span class="badge {{ $order->status === 'cancelled' ? 'text-bg-danger' : 'text-bg-secondary' }}">
                                {{ $statusLabels[$order->status] ?? $order->status }}
                            </span>
                        </div>
                        <div class="small text-muted mb-2">
                            Gönderen: {{ $guestNames[$order->guest_token] ?: 'Misafir' }} &middot; {{ $order->created_at?->format('H:i') }}
                        </div>
                        <ul class="list-unstyled mb-2 small">
                            @foreach ($order->items as $item)
                                <li class="d-flex justify-content-between py-1 border-bottom">
                                    <div>
                                        <strong>{{ $item->quantity }}x</strong> {{ $item->product_name }}
                                        @if (! empty($item->selected_options))
                                            <span class="text-muted">({{ collect($item->selected_options)->pluck('name')->implode(', ') }})</span>
                                        @endif
                                    </div>
                                    <span>{{ $formatMoney($item->unit_price * $item->quantity) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="text-end fw-bold">Toplam: {{ $formatMoney($order->total_amount) }}</div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Bu oturumda sipariş verilmemiş.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-outline card-success h-100">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-cash-coin me-2"></i>Ödeme Kayıtları</h3>
            </div>
            <div class="card-body">
                @forelse ($session->payments as $payment)
                    @php
                        $pStatus = $paymentStatusLabels[$payment->status] ?? ['label' => $payment->status, 'badge' => 'text-bg-secondary'];
                    @endphp
                    <div class="border rounded p-3 mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong>{{ $splitLabels[$payment->split_type] ?? $payment->split_type }}</strong>
                            <span class="badge {{ $pStatus['badge'] }}">{{ $pStatus['label'] }}</span>
                        </div>
                        <div class="small text-muted mb-2">
                            Ödeyen: {{ $guestNames[$payment->guest_token] ?: 'Misafir' }} &middot;
                            Yöntem: {{ $methodLabels[$payment->method] ?? $payment->method }} &middot;
                            {{ $payment->paid_at?->format('H:i') ?? $payment->created_at?->format('H:i') }}
                        </div>
                        @if ($payment->orderItems->isNotEmpty())
                            <ul class="list-unstyled small mb-2">
                                @foreach ($payment->orderItems as $pItem)
                                    <li class="d-flex justify-content-between py-1 border-bottom">
                                        <span>{{ $pItem->pivot->quantity }}x {{ $pItem->product_name }}</span>
                                        <span>{{ $formatMoney((int) $pItem->pivot->amount) }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <div class="text-end fw-bold text-success">{{ $formatMoney($payment->amount) }}</div>
                    </div>
                @empty
                    <p class="text-muted mb-0">Bu oturumda ödeme kaydı bulunmuyor.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
