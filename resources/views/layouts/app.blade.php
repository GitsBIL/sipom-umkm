<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — SIPOM-UMKM</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/sipom.css') }}">
    @stack('styles')
</head>
<body>
@php
    $user = auth()->user();
    $isOwner = $user->isOwner();
    $nowWib = \Illuminate\Support\Carbon::now('Asia/Jakarta');
    $jam = $nowWib->hour;
    $sapaan = match (true) {
        $jam >= 4 && $jam < 11 => 'Selamat Pagi',
        $jam >= 11 && $jam < 15 => 'Selamat Siang',
        $jam >= 15 && $jam < 18 => 'Selamat Sore',
        default => 'Selamat Malam',
    };
@endphp

<div class="sipom-shell">
    <div class="sipom-sidebar-backdrop" id="sipomSidebarBackdrop" aria-hidden="true"></div>

    <aside class="sipom-sidebar" id="sipomSidebar" aria-label="Navigasi utama staf">
        <div class="sipom-sidebar-header">
            <a href="{{ $isOwner ? route('owner.dashboard') : route('admin.dashboard') }}" class="sipom-brand">
                <span class="sipom-brand-mark {{ $isOwner ? 'owner-mark' : '' }}" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 11h18"/>
                        <path d="M5 11v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>
                </span>
                <span>
                    <span class="sipom-brand-title d-block">SIPOM-UMKM</span>
                    <span class="sipom-brand-sub d-block">{{ $isOwner ? 'Portal Owner' : 'Portal Admin' }}</span>
                </span>
            </a>
            <button type="button"
                    class="btn btn-sm btn-light border d-lg-none"
                    id="sipomSidebarClose"
                    aria-label="Tutup menu navigasi">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"/>
                    <line x1="6" y1="6" x2="18" y2="18"/>
                </svg>
            </button>
        </div>

        @if ($isOwner)
            @include('partials.nav-owner')
        @else
            @include('partials.nav-admin')
        @endif
    </aside>

    <div class="sipom-main">
        <header class="sipom-topbar {{ $isOwner ? 'sipom-topbar-owner' : '' }}">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button type="button"
                        class="btn btn-sm btn-light border d-lg-none flex-shrink-0"
                        id="sipomSidebarToggle"
                        aria-label="Buka menu navigasi"
                        aria-controls="sipomSidebar"
                        aria-expanded="false">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <div class="min-w-0">
                    <div class="fw-bold text-truncate" style="font-size: 0.98rem;">
                        {{ $sapaan }}, {{ $user->nama }}
                    </div>
                    <div class="small text-muted">
                        {{ $nowWib->translatedFormat('l, d F Y') }} &middot; WIB
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                @if ($isOwner)
                    <span class="sipom-role-pill sipom-role-pill-owner">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2l3 7h7l-5.5 4 2 7L12 16l-6.5 4 2-7L2 9h7z"/>
                        </svg>
                        OWNER &middot; KEUANGAN
                    </span>
                @else
                    <span class="sipom-role-pill sipom-role-pill-admin">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M7 9h10"/>
                            <path d="M7 13h6"/>
                        </svg>
                        ADMIN &middot; OPERASIONAL
                    </span>
                @endif
            </div>
        </header>

        <main class="sipom-content">
            @include('partials.alerts')
            @yield('content')
        </main>

        <footer class="footer-sipom px-3 px-lg-4 py-3 mt-auto">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                <span><strong>SIPOM-UMKM</strong> &mdash; Sistem Pengendalian Pre-Order / PO &amp; Akurasi Margin UMKM Kuliner</span>
                <span class="small">Zona Waktu: WIB (Asia/Jakarta)</span>
            </div>
        </footer>
    </div>
</div>

<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script>
(function () {
    const sidebar = document.getElementById('sipomSidebar');
    const backdrop = document.getElementById('sipomSidebarBackdrop');
    const toggleBtn = document.getElementById('sipomSidebarToggle');
    const closeBtn = document.getElementById('sipomSidebarClose');

    function openDrawer() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.add('open');
        backdrop.classList.add('show');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
    }

    function closeDrawer() {
        if (!sidebar || !backdrop) return;
        sidebar.classList.remove('open');
        backdrop.classList.remove('show');
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
    }

    if (toggleBtn) toggleBtn.addEventListener('click', openDrawer);
    if (closeBtn) closeBtn.addEventListener('click', closeDrawer);
    if (backdrop) backdrop.addEventListener('click', closeDrawer);

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeDrawer();
    });
})();
</script>
@stack('scripts')
</body>
</html>