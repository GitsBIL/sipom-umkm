<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pesan Pre-Order / PO') — SIPOM-UMKM</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/sipom.css') }}">
    @stack('styles')
</head>
<body class="d-flex flex-column @yield('body_class')">
    <header class="public-header">
        <div class="container public-header-inner">
            <a href="{{ route('public.home') }}" class="public-brand">
                <span class="public-brand-icon" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 11h18"/>
                        <path d="M5 11v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                </span>
                <span>
                    <span class="public-brand-name d-block">SIPOM-UMKM</span>
                    <span class="public-brand-tag d-none d-sm-block">Layanan Pre-Order / PO Kuliner Harian</span>
                </span>
            </a>

            <div>
                @if (request()->routeIs('public.tracking*'))
                    <a href="{{ route('public.home') }}" class="btn-public-nav">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 5v14"/>
                            <path d="M5 12h14"/>
                        </svg>
                        Pesan PO
                    </a>
                @else
                    <a href="{{ route('public.tracking') }}" class="btn-public-nav">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"/>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                        </svg>
                        Lacak Pesanan
                    </a>
                @endif
            </div>
        </div>
    </header>

    <main class="container py-4 flex-grow-1">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="footer-sipom py-3 mt-auto">
        <div class="container d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 text-center text-sm-start">
            <span>&copy; {{ date('Y') }} <strong>SIPOM-UMKM</strong> &mdash; Pemesanan Pre-Order / PO Kuliner Tanpa Login.</span>
            <span class="small">Jam Operasional Pemesanan &middot; WIB (Asia/Jakarta)</span>
        </div>
    </footer>

    <script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>
</html>