@extends('admin.layouts.master')

@section('title', 'Ürün Düzenle')

@section('page-title', 'Ürün Düzenle')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Ürün Bilgileri</h3>
    </div>

    <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        @include('admin.products.form')

        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Güncelle</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                Vazgeç
            </a>
        </div>
    </form>
</div>
@if (session('success'))
    <div class="alert alert-success mt-3">{{ session('success') }}</div>
@endif

<div class="card card-outline card-info mt-4">
    <div class="card-header">
        <h3 class="card-title mb-0"><i class="bi bi-sliders me-2"></i>Ürün Opsiyonları &amp; Ekstralar</h3>
    </div>

    <div class="card-body">
        <form method="POST" action="{{ route('admin.products.options.store', $product) }}" class="row g-2 align-items-end mb-4">
            @csrf

            <div class="col-md-4">
                <label for="option_group_name" class="form-label">Grup Adı</label>
                <input
                    type="text"
                    id="option_group_name"
                    name="group_name"
                    class="form-control"
                    placeholder="Örn: Ekstralar, Süt Seçimi"
                    maxlength="100"
                    required
                >
            </div>

            <div class="col-md-4">
                <label for="option_name" class="form-label">Opsiyon Adı</label>
                <input
                    type="text"
                    id="option_name"
                    name="name"
                    class="form-control"
                    placeholder="Örn: Ekstra Cheddar, Yulaf Sütü"
                    maxlength="100"
                    required
                >
            </div>

            <div class="col-md-2">
                <label for="option_extra_price" class="form-label">Ek Ücret (TL)</label>
                <input
                    type="number"
                    id="option_extra_price"
                    name="extra_price"
                    class="form-control"
                    step="0.01"
                    min="0"
                    value="0"
                >
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-info text-white w-100">Ekle</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Grup</th>
                        <th>Opsiyon Adı</th>
                        <th>Ek Ücret</th>
                        <th class="text-end">İşlem</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($product->options as $option)
                        <tr>
                            <td><span class="badge text-bg-light border">{{ $option->group_name }}</span></td>
                            <td class="fw-semibold">{{ $option->name }}</td>
                            <td>
                                @if ($option->extra_price > 0)
                                    +{{ number_format($option->extra_price / 100, 2, ',', '.') }} TL
                                @else
                                    <span class="text-muted">Ücretsiz</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <form
                                    method="POST"
                                    action="{{ route('admin.products.options.destroy', [$product, $option]) }}"
                                    class="d-inline"
                                    onsubmit="return confirm('Bu opsiyonu silmek istediğinize emin misiniz?')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-3">Bu ürüne ait henüz opsiyon tanımlanmamış.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
