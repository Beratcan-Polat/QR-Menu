@extends('admin.layouts.master')

@section('title', 'Geçmiş Adisyonlar')

@section('page-title', 'Geçmiş Adisyonlar & Oturum Arşivi')

@section('content')
@php
    $formatMoney = fn (int $kurus): string => number_format($kurus / 100, 2, ',', '.') . ' TL';
@endphp

<div class="card card-outline card-primary mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.sessions.index') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="filter_from" class="form-label small">Başlangıç Tarihi</label>
                <input type="date" id="filter_from" name="from" value="{{ $from }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label for="filter_to" class="form-label small">Bitiş Tarihi</label>
                <input type="date" id="filter_to" name="to" value="{{ $to }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-3">
                <label for="filter_table" class="form-label small">Masa</label>
                <select id="filter_table" name="table_id" class="form-select form-select-sm">
                    <option value="">Tüm Masalar</option>
                    @foreach ($tables as $table)
                    <option value="{{ $table->id }}" @selected((string) $tableId === (string) $table->id)>{{ $table->table_number }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-primary flex-grow-1">Filtrele</button>
                <a href="{{ route('admin.sessions.index') }}" class="btn btn-sm btn-outline-secondary">Temizle</a>
            </div>
        </form>
    </div>
</div>

<div class="card card-outline card-secondary">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i>Kapanmış Masa Oturumları</h3>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Oturum #</th>
                        <th>Masa</th>
                        <th>Açılış / Kapanış</th>
                        <th>Sipariş Sayısı</th>
                        <th>Adisyon Toplamı</th>
                        <th>Tahsil Edilen</th>
                        <th class="text-end">Detay</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($sessions as $session)
                        @php
                            $validOrders = $session->orders->where('status', '!=', 'cancelled');
                            $ordersTotal = (int) $validOrders->sum('total_amount');
                            $paidTotal = (int) $session->payments->where('status', 'paid')->sum('amount');
                        @endphp
                        <tr>
                            <td class="fw-semibold">#{{ $session->id }}</td>
                            <td>{{ $session->table?->table_number ?? '-' }}</td>
                            <td class="small">
                                <div>{{ $session->opened_at?->format('d.m.Y H:i') }}</div>
                                <div class="text-muted">{{ $session->closed_at?->format('d.m.Y H:i') }}</div>
                            </td>
                            <td>{{ $validOrders->count() }}</td>
                            <td class="fw-semibold">{{ $formatMoney($ordersTotal) }}</td>
                            <td class="text-success fw-semibold">{{ $formatMoney($paidTotal) }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.sessions.show', $session) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-receipt me-1"></i>İncele
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Seçilen kriterlerde kapanmış masa oturumu bulunamadı.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($sessions->hasPages())
    <div class="card-footer">
        {{ $sessions->links() }}
    </div>
    @endif
</div>
@endsection
