<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Toplu Masa QR Kodları</title>
    <link rel="stylesheet" href="{{ asset('resto/css/vendor/bootstrap.min.css') }}">
    <style>
        body {
            background: #f6f7f9;
            padding: 24px;
        }
        .qr-print-card {
            background: #fff;
            border: 1px dashed #999;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            break-inside: avoid; 
        }
        .qr-print-card img {
            width: 200px;
            height: 200px;
            margin: 12px auto;
            display: block;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="container mb-4 d-flex justify-content-between align-items-center no-print">
        <h1 class="h4 mb-0">{{ $restaurant?->name ?? 'QR Menü' }} — Masa QR Kodları</h1>
        <button type="button" class="btn btn-primary" onclick="window.print()">Yazdır / PDF Kaydet</button>
    </div>

    <div class="container">
        <div class="row g-4">
            @foreach ($tableCards as $card)
                <div class="col-6 col-md-4">
                    <div class="qr-print-card">
                        <div class="small text-muted">{{ $restaurant?->name ?? 'QR Menü' }}</div>
                        <h2 class="h4 fw-bold mt-1 mb-0">{{ $card['table_number'] }}</h2>
                        <img src="{{ $card['qr_data_url'] }}" alt="{{ $card['table_number'] }} QR">
                        <div class="small text-muted">Menüyü açmak için QR kodu okutun</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</body>
</html>