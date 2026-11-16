@extends('admin.layouts.master')

@section('title', 'Profilim')

@section('page-title', 'Profilim')

@section('content')

@if (session('success'))
<div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Profil Bilgileri</h3>
            </div>

            <form method="POST" action="{{ route('admin.profile.update') }}">
                @csrf
                @method('PUT')

                <div class="card-body">
                    <div class="mb-3">
                        <label for="name" class="form-label">İsim</label>

                        <input
                            id="name"
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            class="form-control"
                            autocomplete="name"
                            maxlength="255"
                            required>

                        @error('name')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">E-posta</label>

                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            class="form-control"
                            autocomplete="username"
                            maxlength="255"
                            required>

                        <div class="form-text">Giriş yaparken bu e-posta adresini kullanacaksınız.</div>

                        @error('email')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Bilgileri güncelle</button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Şifre Değiştir</h3>
            </div>

            <form method="POST" action="{{ route('admin.profile.password') }}">
                @csrf
                @method('PUT')

                <div class="card-body">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Mevcut şifre</label>

                        <input
                            id="current_password"
                            type="password"
                            name="current_password"
                            class="form-control"
                            autocomplete="current-password"
                            required>

                        @error('current_password')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Yeni şifre</label>

                        <input
                            id="password"
                            type="password"
                            name="password"
                            class="form-control"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required>

                        <div class="form-text">En az 8 karakter olmalıdır.</div>

                        @error('password')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Yeni şifre tekrarı</label>

                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            class="form-control"
                            autocomplete="new-password"
                            minlength="8"
                            maxlength="72"
                            required>
                    </div>
                </div>

                <div class="card-footer">
                    <button type="submit" class="btn btn-primary">Şifreyi güncelle</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
