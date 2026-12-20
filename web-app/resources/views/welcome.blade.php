<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'UMKM Restock CART') }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-body-tertiary">
    <div class="container min-vh-100 d-flex align-items-center justify-content-center py-5">
        <div class="card app-card border-0 shadow-sm w-100" style="max-width: 720px;">
            <div class="card-body p-4 p-md-5 text-center">
                <span class="badge text-bg-primary mb-3">CART Decision Tree</span>
                <h1 class="h2 fw-bold mb-3">UMKM Restock CART</h1>
                <p class="text-secondary mb-4">
                    Prioritas restock berbasis decision tree untuk stok, penjualan, dan margin UMKM.
                </p>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    @auth
                        <a href="{{ route('products.index') }}" class="btn btn-primary">Buka aplikasi</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary">Masuk</a>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</body>
</html>
