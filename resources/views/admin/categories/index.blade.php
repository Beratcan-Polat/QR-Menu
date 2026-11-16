@extends('admin.layouts.master')

@section('title', 'Kategoriler')

@section('page-title', 'Kategoriler')

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/datatables/dataTables.bootstrap5.min.css') }}">
<link rel="stylesheet" href="{{ asset('vendor/datatables/rowReorder.bootstrap5.min.css') }}">
<link rel="stylesheet" href="{{ asset('adminlte/css/category-order.css') }}">
@endpush

@section('content')

@if (session('success'))
<div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

@if (session('warning'))
<div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
@endif

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title float-none">Kategori Listesi</h3>
        <a href="{{ route('admin.categories.create') }}" class="btn btn-primary btn-sm ms-auto">
            Yeni Kategori
        </a>
    </div>

    <div class="px-3 py-2 border-bottom">
        <p class="small text-body-secondary mb-0">Kategorileri soldaki tutamaçtan sürükleyin. Yeni sıra otomatik kaydedilir.</p>
        <p id="category-order-status" class="small mb-0 mt-1" role="status" aria-live="polite"></p>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table id="categories-table" class="table table-striped table-hover align-middle mb-0" data-reorder-url="{{ route('admin.categories.reorder') }}" data-csrf-token="{{ csrf_token() }}">
                <thead>
                    <tr>
                        <th scope="col" class="category-order">Sıra</th>
                        <th scope="col">Taşı</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Slug</th>
                        <th scope="col">Ürün Sayısı</th>
                        <th scope="col">Durum</th>
                        <th scope="col">İşlemler</th>
                    </tr>
                </thead>

                <tbody>
                    @foreach ($categories as $category)
                    <tr data-category-id="{{ $category->id }}">
                        <td class="category-order">{{ $loop->iteration }}</td>
                        <td class="category-drag">
                            <span class="category-grip" title="Sürükleyerek taşı" aria-hidden="true"><i class="bi bi-grip-vertical"></i></span>
                        </td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->slug }}</td>
                        <td>{{ $category->products_count }}</td>

                        <td>
                            @if ($category->is_active)
                            <span class="badge text-bg-success">Aktif</span>

                            @else
                            <span class="badge text-bg-secondary">Pasif</span>
                            @endif
                        </td>

                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-warning btn-sm">
                                    Düzenle
                                </a>


                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                    onsubmit="return confirm('Bu kategori ve bağlı tüm ürünleri silinecek. Devam etmek istiyor musun?');"
                                    class="mb-0">
                                    @csrf

                                    @method('DELETE')

                                    <button type="submit" class="btn btn-danger btn-sm">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    @endforeach

                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('vendor/datatables/dataTables.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.bootstrap5.min.js') }}"></script>
<script src="{{ asset('vendor/datatables/dataTables.rowReorder.min.js') }}"></script>
<script src="{{ asset('adminlte/js/category-order.js') }}"></script>
@endpush
