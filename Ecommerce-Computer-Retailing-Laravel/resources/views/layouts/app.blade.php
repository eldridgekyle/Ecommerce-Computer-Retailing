<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07111f">
    <title>@yield('title', 'Computer parts, chosen with care') · SiliconVault</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/app.css') }}" rel="stylesheet">
</head>
<body>
@php($isAdmin = request()->routeIs('admin.*'))
<nav class="navbar navbar-expand-lg navbar-dark site-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand brand-mark" href="{{ $isAdmin ? route('admin.dashboard') : route('home') }}"><span class="brand-symbol"><i class="bi bi-cpu-fill"></i></span> SiliconVault @if($isAdmin)<span class="admin-label">ADMIN</span>@endif</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNavigation" aria-controls="siteNavigation" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="siteNavigation">
            @unless($isAdmin)
                <form class="nav-search mx-lg-auto my-3 my-lg-0" action="{{ route('home') }}" method="get">
                    <i class="bi bi-search"></i>
                    <input type="search" name="q" value="{{ request('q') }}" aria-label="Search products" placeholder="Search processors, GPUs, memory...">
                </form>
            @endunless
            <div class="navbar-nav {{ $isAdmin ? 'ms-auto' : '' }} align-items-lg-center gap-lg-2">
                @if($isAdmin)
                    <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
                    <a class="nav-link" href="{{ route('admin.products.index') }}">Products</a>
                    <a class="nav-link" href="{{ route('admin.orders.index') }}">Orders</a>
                    <a class="nav-link" href="{{ route('home') }}">View shop</a>
                @else
                    <a class="nav-link" href="{{ route('home') }}#catalog">Shop</a>
                    <a class="nav-link cart-link" href="{{ route('cart.index') }}"><i class="bi bi-bag"></i> Cart <span class="cart-count">{{ collect(session('cart', []))->sum(fn ($quantity) => max(0, (int) $quantity)) }}</span></a>
                    @auth
                        @if(auth()->user()->role === 'admin')
                            <a class="nav-link" href="{{ route('admin.dashboard') }}">Admin</a>
                        @else
                            <a class="nav-link" href="{{ route('orders.index') }}">My orders</a>
                        @endif
                    @endauth
                @endif
                @auth
                    <form action="{{ route('logout') }}" method="post" class="ms-lg-1">
                        @csrf
                        <button class="btn btn-sm btn-outline-light rounded-pill px-3" type="submit">Sign out</button>
                    </form>
                @else
                    @unless($isAdmin)
                        <a class="nav-link" href="{{ route('login') }}">Sign in</a>
                        <a class="btn btn-sm btn-gradient rounded-pill px-3" href="{{ route('register') }}">Create account</a>
                    @endunless
                @endauth
            </div>
        </div>
    </div>
</nav>
<main class="{{ $isAdmin ? 'admin-main' : '' }}">
    @if(session('status') || $errors->any())
        <div class="container pt-3">
            @if(session('status'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-warning alert-dismissible fade show" role="alert">
                    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
        </div>
    @endif
    @yield('content')
</main>
<footer class="site-footer mt-5">
    <div class="container py-4 d-flex flex-column flex-md-row justify-content-between gap-2">
        <span class="brand-mark"><span class="brand-symbol"><i class="bi bi-cpu-fill"></i></span> SiliconVault</span>
        <span class="text-secondary">Thoughtful parts for your next build. · {{ now()->year }}</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
