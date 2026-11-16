@extends('admin.layouts.master')

@section('title', 'Ürünler')

@section('page-title', 'Ürünler')

@section('content')

@if (session('success'))
<div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

@if (session('warning'))
<div class="alert alert-warning" role="alert">{{ session('warning') }}</div>
@endif

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title float-none">Ürün Listesi</h3>
        <a href="{{ route('admin.products.create') }}" class="btn btn-primary btn-sm ms-auto">
            Yeni Ürün
        </a>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Fotoğraf</th>
                        <th scope="col">Ürün</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Fiyat</th>
                        <th scope="col">Durum</th>
                        <th scope="col">İşlemler</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($products as $product)
                    <tr>
                        <td>{{ $product->id }}</td>
                        <td>
                            @if ($product->image)
                            <img
                                src="{{ asset('storage/' . $product->image) }}"
                                alt="{{ $product->name }}"
                                width="64"
                                height="64"
                                class="rounded object-fit-cover"
                                loading="lazy">
                            @else

                            <i class="bi bi-image text-body-secondary fs-3" aria-hidden="true"></i>
                            <span class="small text-body-secondary">Fotoğraf yok</span>

                            @endif
                        </td>

                        <td>{{ $product->name }}</td>
                        <td>{{ $product->category->name }}</td>

                        <td class="text-nowrap">
                            {{ number_format((float) $product->price, 2, ',', '.') }} TL
                        </td>

                        <td>
                            @if ($product->is_available)
                            <span class="badge text-bg-success">Stokta Var</span>

                            @else
                            <span class="badge text-bg-danger">Tükendi</span>

                            @endif
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-warning btn-sm">
                                    Düzenle
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('admin.products.destroy', $product) }}"
                                    onsubmit="return confirm('Bu ürün ve fotoğrafı silinecek. Devam etmek istiyor musun?');"
                                    class="mb-0">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-danger btn-sm">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>

                    @empty

                    <tr>
                        <td colspan="7" class="text-center text-body-secondary py-4">
                            Henüz ürün eklenmemiş.
                        </td>
                    </tr>

                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($products->hasPages())

    <div class="card-footer">
        {{ $products->links('pagination::bootstrap-5') }}
    </div>

    @endif
</div>

@endsection
