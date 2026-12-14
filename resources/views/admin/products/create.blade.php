@extends('admin.layouts.master')

@section('title', 'Yeni Ürün')

@section('page-title', 'Yeni Ürün')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Ürün Bilgileri</h3>
    </div>

    <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
        @csrf

        @include('admin.products.form')

        <div class="card-body border-top">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="h6 mb-0"><i class="bi bi-sliders me-2"></i>Ürün Opsiyonları &amp; Ekstralar (İsteğe Bağlı)</h4>
                <button type="button" class="btn btn-sm btn-outline-info" id="add-create-option-btn">
                    <i class="bi bi-plus-circle me-1"></i>Opsiyon Ekle
                </button>
            </div>

            <div id="create-options-list" class="d-flex flex-column gap-2"></div>
        </div>

        <div class="card-footer">
            <button type="submit" class="btn btn-primary" @disabled($categories->isEmpty())>Kaydet</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                Vazgeç
            </a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const list = document.getElementById('create-options-list');
    const addBtn = document.getElementById('add-create-option-btn');
    let optionIndex = 0;

    const addRow = (groupName = '', name = '', extraPrice = '0') => {
        const idx = optionIndex++;
        const row = document.createElement('div');
        row.className = 'row g-2 align-items-end create-option-row';
        row.innerHTML = `
            <div class="col-md-4">
                <label class="form-label small">Grup Adı</label>
                <input type="text" name="options[${idx}][group_name]" class="form-control form-control-sm" maxlength="100" placeholder="Örn: Boyut, Ekstralar" value="${groupName}">
            </div>
            <div class="col-md-4">
                <label class="form-label small">Opsiyon Adı</label>
                <input type="text" name="options[${idx}][name]" class="form-control form-control-sm" maxlength="100" placeholder="Örn: Büyük Boy, Ekstra Peynir" value="${name}">
            </div>
            <div class="col-md-3">
                <label class="form-label small">Ek Ücret (TL)</label>
                <input type="number" name="options[${idx}][extra_price]" class="form-control form-control-sm" step="0.01" min="0" value="${extraPrice}">
            </div>
            <div class="col-md-1">
                <button type="button" class="btn btn-sm btn-outline-danger w-100 remove-option-row" aria-label="Kaldır">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
        `;
        list.appendChild(row);
    };

    addBtn.addEventListener('click', () => addRow());

    list.addEventListener('click', (event) => {
        const btn = event.target.closest('.remove-option-row');
        if (btn) {
            btn.closest('.create-option-row').remove();
        }
    });
})();
</script>
@endpush
