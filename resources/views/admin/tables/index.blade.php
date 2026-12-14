@extends('admin.layouts.master')

@section('title', 'Masalar')

@section('page-title', 'Masa Yönetimi')

@section('content')
@if (session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

@if (session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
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
    <div class="col-lg-4">
        <div class="card card-outline card-primary">
            <div class="card-header">
                <h3 class="card-title mb-0"><i class="bi bi-plus-circle me-2"></i>Yeni Masa Ekle</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.tables.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="table_number" class="form-label">Masa Adı / Numarası</label>
                        <input
                            type="text"
                            id="table_number"
                            name="table_number"
                            class="form-control"
                            value="{{ old('table_number') }}"
                            placeholder="Örn: Bahçe 1, Teras 2"
                            maxlength="20"
                            required
                        >
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="is_active" value="0">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="new_is_active"
                            name="is_active"
                            value="1"
                            checked
                        >
                        <label class="form-check-label" for="new_is_active">Aktif (QR ile erişilebilir)</label>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Masa Ekle</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-outline card-secondary">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="bi bi-table me-2"></i>Kayıtlı Masalar ({{ $tables->count() }})</h3>
                <a href="{{ route('admin.tables.print-qrs') }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-printer me-1"></i>Toplu QR Yazdır
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Masa Adı</th>
                                <th>Durum</th>
                                <th>Oturum</th>
                                <th class="text-end">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tables as $table)
                                <tr>
                                    <td>
                                        <form method="POST" action="{{ route('admin.tables.update', $table) }}" class="d-flex align-items-center gap-2">
                                            @csrf
                                            @method('PUT')

                                            <input
                                                type="text"
                                                name="table_number"
                                                value="{{ $table->table_number }}"
                                                class="form-control form-control-sm"
                                                style="max-width: 160px;"
                                                maxlength="20"
                                                required
                                            >

                                            <div class="form-check form-switch mb-0">
                                                <input type="hidden" name="is_active" value="0">
                                                <input
                                                    class="form-check-input"
                                                    type="checkbox"
                                                    name="is_active"
                                                    value="1"
                                                    @checked($table->is_active)
                                                >
                                            </div>

                                            <button type="submit" class="btn btn-sm btn-outline-success">Kaydet</button>
                                        </form>
                                    </td>
                                    <td>
                                        @if ($table->is_active)
                                            <span class="badge text-bg-success">Aktif</span>
                                        @else
                                            <span class="badge text-bg-secondary">Pasif</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($table->activeSession)
                                            <span class="badge text-bg-primary">Açık (PIN: {{ $table->activeSession->pin_code }})</span>
                                        @else
                                            <span class="text-muted small">Kapalı</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a
                                            href="{{ route('admin.tables.qr', ['table' => $table->id, 'download' => 1]) }}"
                                            class="btn btn-sm btn-outline-secondary"
                                            title="QR PNG İndir"
                                        >
                                            <i class="bi bi-qr-code"></i>
                                        </a>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.tables.destroy', $table) }}"
                                            class="d-inline"
                                            onsubmit="return confirm('{{ $table->table_number }} masasını silmek istediğinize emin misiniz?')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="btn btn-sm btn-outline-danger"
                                                @disabled($table->activeSession !== null)
                                                title="Masayı Sil"
                                            >
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Henüz kayıtlı masa bulunmuyor.</td>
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