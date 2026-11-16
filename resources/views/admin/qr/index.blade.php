@extends('admin.layouts.master')

@section('title', 'QR Kod')

@section('page-title', 'QR Kod')

@section('content')

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Müşteri Menü QR Kodu</h3>
    </div>

    <div class="card-body">
        <div class="row align-items-center g-4">
            <div class="col-md-4 text-center">
                <img
                    src="{{ $qrImage }}"
                    alt="Müşteri menüsünü açan QR kod"
                    class="img-fluid border rounded"
                    width="320"
                    height="320">
            </div>

            <div class="col-md-8">
                @if (session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif

                <form method="POST" action="{{ route('admin.qr.update') }}" class="mb-3">
                    @csrf
                    @method('PUT')

                    <label for="menu-url" class="form-label">Menü bağlantısı</label>

                    <input
                        id="menu-url"
                        type="url"
                        name="menu_url"
                        value="{{ old('menu_url', $menuUrl) }}"
                        class="form-control"
                        placeholder="http://192.168.1.35:8000/menu"
                        maxlength="2048"
                        required>

                    @error('menu_url')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror

                    <button type="submit" class="btn btn-primary mt-3">
                        Kaydet ve QR oluştur
                    </button>
                </form>

                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.qr.download') }}" class="btn btn-outline-primary">
                        PNG olarak indir
                    </a>

                    <a
                        href="{{ $menuUrl }}"
                        class="btn btn-outline-secondary"
                        target="_blank"
                        rel="noopener">
                        Menüyü aç
                    </a>
                </div>


            </div>
        </div>
    </div>
</div>

@endsection