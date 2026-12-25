<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Rankly — Smart Social Publishing & Automation Platform')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/rankly-favicon.png') }}">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('/css/custom.css') }}">
    @stack('styles')
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light fixed-top" id="mainNavbar">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('marketing.home') }}">
            @if(file_exists(public_path('images/rankly-logo.png')))
            <img src="{{ asset('images/rankly-logo.png') }}" alt="Rankly logo" loading="eager" decoding="async">
            @endif
            <span>Rankly</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="publicNav">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('marketing.features') ? 'active' : '' }}" href="{{ route('marketing.features') }}">Features</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('marketing.pricing') ? 'active' : '' }}" href="{{ route('marketing.pricing') }}">Pricing</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('marketing.about') ? 'active' : '' }}" href="{{ route('marketing.about') }}">About</a></li>
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('marketing.contact') ? 'active' : '' }}" href="{{ route('marketing.contact') }}">Contact</a></li>
                @auth
                    <li class="nav-item ms-lg-2"><a class="btn btn-primary btn-sm" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-primary btn-sm" href="{{ route('register') }}">Get Started Free</a></li>
                @endauth
            </ul>
        </div>
    </div>
</nav>

<main style="padding-top: 76px;">
    @if(session('success'))
        <div class="container mt-4">
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif
    @yield('content')
</main>

<footer class="site-footer">
    <div class="container position-relative" style="z-index:1">
        <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center small">
            <span>&copy; {{ now()->year }} Rankly. All rights reserved.</span>
            <div class="d-flex gap-4">
                <a href="{{ route('marketing.privacy') }}" class="text-decoration-none" style="color:var(--pz-slate-400)">Privacy Policy</a>
                <a href="{{ route('marketing.terms') }}" class="text-decoration-none" style="color:var(--pz-slate-400)">Terms of Service</a>
                <a href="{{ route('marketing.data-deletion') }}" class="text-decoration-none" style="color:var(--pz-slate-400)">Data Deletion</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
@vite(['resources/js/animations.js'])
@stack('scripts')
</body>
</html>
