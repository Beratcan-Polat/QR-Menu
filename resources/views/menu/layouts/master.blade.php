<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Menü') | QR Menü</title>
    <meta name="description" content="Güncel ürünlerimizi, fiyatlarımızı ve stok durumunu inceleyin.">

    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600&amp;family=Open+Sans:wght@400;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('resto/css/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('resto/css/style.min.css') }}">
    <link rel="stylesheet" href="{{ asset('resto/css/icomoon.css') }}">
    <link rel="stylesheet" href="{{ asset('resto/css/template-bs5.css') }}">
    <link rel="stylesheet" href="{{ asset('resto/css/resto-modern.css') }}">
    <link rel="stylesheet" href="{{ asset('resto/css/qr-menu.css') }}">
    @stack('styles')
</head>

<body class="qr-menu">
    @include('menu.layouts.header')

    <main id="menu">
        @yield('content')
    </main>

    @include('menu.layouts.footer')

    @include('menu.layouts.scripts')
    @stack('scripts')
</body>

</html>
