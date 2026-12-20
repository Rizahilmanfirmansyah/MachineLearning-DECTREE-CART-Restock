@props(['title' => 'UMKM Restock CART'])
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'UMKM Restock CART' }}</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('styles')
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-white border-bottom shadow-sm">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="{{ route('products.index') }}">UMKM Restock CART</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#appNavbar" aria-controls="appNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="appNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('products.index') ? 'active' : '' }}" href="{{ route('products.index') }}">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('datasets.*') ? 'active' : '' }}" href="{{ route('datasets.index') }}">Datasets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('models.*') ? 'active' : '' }}" href="{{ route('models.index') }}">Models</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('tree.*') ? 'active' : '' }}" href="{{ route('tree.index') }}">Tree</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('predict.*') ? 'active' : '' }}" href="{{ route('predict.index') }}">Predict</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('guide.*') ? 'active' : '' }}" href="{{ route('guide.index') }}">Panduan</a>
                    </li>
                </ul>
                @auth
                    <div class="d-flex align-items-center gap-3">
                        <span class="text-secondary small">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}" class="m-0">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm">Logout</button>
                        </form>
                    </div>
                @endauth
            </div>
        </div>
    </nav>

    <main class="container-fluid px-4 py-4">
        <div class="mx-auto" style="max-width: 1400px;">
            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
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

            {{ $slot }}
        </div>
    </main>

    @livewireScripts
    @stack('scripts')
</body>
</html>
