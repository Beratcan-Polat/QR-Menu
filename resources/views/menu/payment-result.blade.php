@extends('menu.layouts.master')

@section('title', $success ? 'Ödeme Başarılı' : 'Ödeme Başarısız')

@push('styles')
<link rel="stylesheet" href="{{ asset('resto/css/table-order.css') }}?v=5">
@endpush

@section('content')
<section class="probootstrap-section-bg overlay menu-banner" aria-labelledby="payment-result-title">
    @if ($setting?->banner)
    <img class="menu-banner-image" src="{{ asset('storage/' . $setting->banner) }}" alt="" fetchpriority="high">
    @endif
    <div class="container text-center">
        <div class="probootstrap-heading">
            <p class="primary-heading">Ödeme Sonucu</p>
            <h1 id="payment-result-title" class="secondary-heading">
                {{ $success ? 'Ödeme Başarılı' : 'Ödeme Başarısız' }}
            </h1>
        </div>
    </div>
</section>

<section class="probootstrap-section probootstrap-bg-white menu-content">
    <div class="container">
        <div class="table-access-card text-center">
            @if ($success)
                <span class="badge text-bg-success px-3 py-2 mb-3">Ödeme Onaylandı</span>
            @else
                <span class="badge text-bg-danger px-3 py-2 mb-3">Ödeme Tamamlanamadı</span>
            @endif

            <h2 class="h4 mb-2">{{ $success ? 'Teşekkür Ederiz' : 'İşlem Onaylanmadı' }}</h2>
            <p class="text-muted mb-4">{{ $message }}</p>

            @if ($payment)
                <div class="bg-light rounded p-3 mb-4 text-start small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Tutar:</span>
                        <strong>{{ number_format($payment->amount / 100, 2, ',', '.') }} TL</strong>
                    </div>
                    @if ($payment->tableSession?->table)
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Masa:</span>
                        <strong>{{ $payment->tableSession->table->table_number }}</strong>
                    </div>
                    @endif
                    @if ($payment->provider_payment_id)
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">İşlem No:</span>
                        <strong>{{ $payment->provider_payment_id }}</strong>
                    </div>
                    @endif
                </div>
            @endif

            @if ($success && $sessionClosed)
                <div class="alert alert-info small mb-4">
                    Masa adisyonunun tamamı ödendiği için oturum kapatılmıştır.
                </div>
            @endif

            <a href="{{ $returnUrl }}" class="btn btn-primary w-100">Menüye Dön</a>
        </div>
    </div>
</section>
@endsection
