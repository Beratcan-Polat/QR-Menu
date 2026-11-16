<!doctype html>
<html lang="tr" data-bs-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Girişi | QR Menü</title>
    <link rel="stylesheet" href="{{ asset('adminlte/css/adminlte.css') }}">
</head>

<body class="login-page bg-body-secondary">
    <main class="login-box">
        <h1 class="login-logo">
            <span class="fw-bold">QR Menü</span>
        </h1>

        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">Yönetim paneline giriş yap</p>
                <form method="POST" action="{{ route('panel.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">E-posta</label>
                        <input
                            id="email"
                            type="email"
                            name="email"
                            value="{{ old('email') }}"
                            @class([ 'form-control' , 'is-invalid'=> $errors->has('email'),
                        ])
                        autocomplete="username"
                        required
                        autofocus
                        >

                        @error('email')
                        <div class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Şifre</label>
                        <input
                            id="password"
                            type="password"
                            name="password"
                            @class([ 'form-control' , 'is-invalid'=> $errors->has('password'),
                        ])
                        autocomplete="current-password"
                        required
                        >

                        @error('password')
                        <div class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">Giriş yap</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>

</html>