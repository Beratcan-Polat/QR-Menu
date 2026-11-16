@extends('admin.layouts.master')

@section('title', 'Menü Ayarları')

@section('page-title', 'Menü Ayarları')

@section('content')
@if (session('success'))
<div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

@if (session('warning'))
<div class="alert alert-warning" role="status">{{ session('warning') }}</div>
@endif

@if ($errors->any())
<div class="alert alert-danger" role="alert">
    <ul class="mb-0">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title">Menü logosu</h3>
                </div>
                <div class="card-body">
                    <div class="border rounded bg-light p-4 text-center mb-3">
                        @if ($setting?->logo)
                        <img src="{{ asset('storage/' . $setting->logo) }}" alt="Mevcut menü logosu" class="img-fluid menu-logo-preview">
                        @else
                        <div class="menu-default-logo mx-auto" role="img" aria-label="Varsayılan Resto logosu"></div>
                        @endif
                    </div>
                    <label for="logo" class="form-label">Yeni logo</label>
                    <input id="logo" type="file" name="logo" class="form-control" accept="image/jpeg,image/png,image/webp" aria-describedby="logo-help">
                    <div id="logo-help" class="form-text">JPG, PNG veya WebP. Şeffaf arka plan için PNG kullanabilirsiniz.</div>
                    @if ($setting?->logo)
                    <div class="form-check mt-3">
                        <input id="remove-logo" type="checkbox" name="remove_logo" value="1" class="form-check-input" @checked(old('remove_logo'))>
                        <label for="remove-logo" class="form-check-label">Varsayılan logoya dön</label>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header">
                    <h3 class="card-title">Menü üst görseli</h3>
                </div>
                <div class="card-body">
                    <img src="{{ $setting?->banner ? asset('storage/' . $setting->banner) : asset('resto/img/hero_bg_2.jpg') }}" alt="Mevcut menü üst görseli" class="menu-banner-preview border rounded mb-3">
                    <label for="banner" class="form-label">Yeni üst görsel</label>
                    <input id="banner" type="file" name="banner" class="form-control" accept="image/jpeg,image/png,image/webp" aria-describedby="banner-help">
                    <div id="banner-help" class="form-text">JPG, PNG veya WebP. Geniş, yatay bir görsel kullanmanız önerilir.</div>
                    @if ($setting?->banner)
                    <div class="form-check mt-3">
                        <input id="remove-banner" type="checkbox" name="remove_banner" value="1" class="form-check-input" @checked(old('remove_banner'))>
                        <label for="remove-banner" class="form-check-label">Varsayılan üst görsele dön</label>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <br>
    <br>

    <div class="d-flex flex-wrap gap-2 mb-4">
        <button type="submit" class="btn btn-primary">Değişiklikleri kaydet</button>
        <a href="{{ route('menu.index') }}" class="btn btn-outline-secondary" target="_blank" rel="noopener">Menüyü aç</a>
    </div>
</form>
@endsection

@push('styles')
<link rel="stylesheet" href="{{ asset('adminlte/css/menu-settings.css') }}">
@endpush
