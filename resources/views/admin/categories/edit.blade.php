@extends('admin.layouts.master')

@section('title', 'Kategori Düzenle')

@section('page-title', 'Kategori Düzenle')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Kategori Bilgileri</h3>
    </div>

    <form method="POST" action="{{ route('admin.categories.update', $category) }}">
        @csrf

        @method('PUT')

        <div class="card-body">
            <div class="mb-3">
                <label for="name" class="form-label">Kategori adı</label>

                <input
                    id="name"
                    type="text"
                    name="name"
                    value="{{ old('name', $category->name) }}"
                    class="form-control"
                    maxlength="255"
                    required>

                @error('name')
                <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <input type="hidden" name="is_active" value="0">

            <div class="form-check">
                <input
                    id="is_active"
                    type="checkbox"
                    name="is_active"
                    value="1"
                    class="form-check-input"
                    @checked(old('is_active', $category->is_active) == 1)>

                <label for="is_active" class="form-check-label">Kategori aktif</label>
            </div>

            @error('is_active')
            <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Güncelle</button>
            <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">
                Vazgeç
            </a>
        </div>
    </form>
</div>

@endsection