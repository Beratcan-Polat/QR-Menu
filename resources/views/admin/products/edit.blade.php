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
@endsection
