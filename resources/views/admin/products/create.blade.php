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

        <div class="card-footer">
            <button type="submit" class="btn btn-primary" @disabled($categories->isEmpty())>Kaydet</button>
            <a href="{{ route('admin.products.index') }}" class="btn btn-secondary">
                Vazgeç
            </a>
        </div>
    </form>
</div>
@endsection
