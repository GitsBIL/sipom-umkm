<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — SIPOM-UMKM</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/sipom.css') }}">
    <style>
        html,
        body {
            overflow-x: hidden;
            max-width: 100%;
        }

        .staff-sidebar {
            --bs-offcanvas-width: 264px;
            background-color: #FFFFFF;
            border-right: 1px solid #D1D5DB;
        }

        @media (min-width: 992px) {
            .staff-sidebar {
                position: fixed !important;
                top: 0;
                left: 0;
                bottom: 0;
                width: 264px !important;
                height: 100vh;
                z-index: 1030;
                display: flex !important;
                flex-direction: column;
            }

            .staff-sidebar .offcanvas-body {
                display: flex;
                flex-direction: column;
                padding: 0;
                overflow-y: auto;
                height: 100%;
            }

            .staff-main {
                margin-left: 264px;
            }
        }

        @media (max-width: 991.98px) {
            .staff-sidebar .offcanvas-body {
                display: flex;
                flex-direction: column;
                padding: 0;
                height: 100%;
            }

            .staff-main {
                margin-left: 0;
            }

            body.has-admin-bottom-nav .staff-main {
                padding-bottom: 84px;
            }
        }

        .staff-main {
            min-height: 100vh;
            min-width: 0;
            max-width: 100%;
            overflow-x: clip;
            display: flex;
            flex-direction: column;
        }

        .staff-topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            background-color: #005123;
            color: #FFFFFF;
            padding: 0.75rem 1rem;
            box-shadow: 0 2px 10px rgba(0, 81, 35, 0.16);
            max-width: 100%;
        }

        @media (min-width: 992px) {
            .staff-topbar {
                padding: 0.85rem 1.5rem;
            }
        }

        .staff-topbar.is-owner {
            border-top: 4px solid #FC6018;
        }

        .staff-role-badge-owner {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.72rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background-color: #FFF1EB;
            color: #A83900;
            border: 1px solid #FC6018;
            white-space: nowrap;
        }

        .staff-role-badge-admin {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.25rem 0.72rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            background-color: #E6F4EA;
            color: #005123;
            border: 1px solid #A7D7B7;
            white-space: nowrap;
        }

        .staff-menu-btn {
            background-color: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.32);
            color: #FFFFFF;
            min-width: 42px;
            min-height: 42px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.55rem;
        }

        .staff-menu-btn:hover,
        .staff-menu-btn:focus {
            background-color: rgba(255, 255, 255, 0.24);
            color: #FFFFFF;
        }

        .staff-content {
            flex: 1 1 auto;
            padding: 1rem;
            min-width: 0;
        }

        @media (min-width: 992px) {
            .staff-content {
                padding: 1.5rem 1.75rem;
            }
        }

        /* Bottom Navigation Bar Khusus HP untuk Admin */
        .admin-bottom-nav {
            background-color: #FFFFFF;
            border-top: 1px solid #D1D5DB;
            box-shadow: 0 -4px 14px rgba(17, 24, 39, 0.08);
            z-index: 1030;
            padding: 0.35rem 0.25rem calc(0.35rem + env(safe-area-inset-bottom, 0px));
        }

        .admin-bottom-nav-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.2rem;
        }

        .admin-bottom-nav-item {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.18rem;
            min-height: 54px;
            border-radius: 0.65rem;
            text-decoration: none;
            color: #4B5563;
            font-size: 0.72rem;
            font-weight: 700;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .admin-bottom-nav-item.is-active {
            background-color: #E6F4EA;
            color: #005123;
        }

        .admin-bottom-badge {
            position: absolute;
            top: 4px;
            right: calc(50% - 20px);
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 9999px;
            background-color: #FC6018;
            color: #FFFFFF;
            font-size: 0.65rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }
    </style>
    @stack('styles')
</head>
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
    $bottomBadgeKonfirmasi = (int) ($navCountMenungguKonfirmasi ?? 0);
    $bottomBadgeVerifikasi = (int) ($navCountMenungguVerifikasi ?? 0);
@endphp
<body class="{{ ! $isOwner ? 'has-admin-bottom-nav' : '' }}">

{{-- Sidebar Kiri: Tetap di Desktop (>=992px) & Offcanvas Drawer di HP (<992px) --}}
<aside class="offcanvas-lg offcanvas-start staff-sidebar"
       tabindex="-1"
       id="staffSidebar"
       aria-labelledby="staffSidebarLabel">
    <div class="sipom-sidebar-header">
        <a href="{{ $isOwner ? route('owner.dashboard') : route('admin.dashboard') }}"
           class="sipom-brand"
           id="staffSidebarLabel">
            <span class="sipom-brand-mark {{ $isOwner ? 'owner-mark' : '' }}" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 11h18"/>
                    <path d="M5 11v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/>
                    <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                </svg>
            </span>
            <span>
                <span class="sipom-brand-title d-block">SIPOM-UMKM</span>
                <span class="sipom-brand-sub d-block">{{ $isOwner ? 'Panel Owner' : 'Panel Admin' }}</span>
            </span>
        </a>
        <button type="button"
                class="btn-close d-lg-none"
                data-bs-dismiss="offcanvas"
                data-bs-target="#staffSidebar"
                aria-label="Tutup navigasi"></button>
    </div>

    <div class="offcanvas-body">
        @if ($isOwner)
            @include('partials.nav-owner')
        @else
            @include('partials.nav-admin')
        @endif
    </div>
</aside>

{{-- Area Konten Kanan --}}
<div class="staff-main">
    <header class="staff-topbar {{ $isOwner ? 'is-owner' : '' }}">
        <div class="d-flex align-items-start align-items-sm-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2 gap-sm-3 min-w-0 flex-grow-1">
                <button type="button"
                        class="staff-menu-btn d-lg-none flex-shrink-0"
                        data-bs-toggle="offcanvas"
                        data-bs-target="#staffSidebar"
                        aria-controls="staffSidebar"
                        aria-label="Buka menu navigasi">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <div class="min-w-0">
                    <div class="fw-bold text-truncate" style="font-size: 0.96rem;">
                        {{ $sapaan }}, {{ $user->nama }}
                    </div>
                    <div class="small text-truncate" style="color: rgba(255, 255, 255, 0.84);">
                        <span id="sipom-realtime-clock" class="tabular-nums">
                            {{ $nowWib->translatedFormat('l, d F Y') }} · {{ $nowWib->format('H:i:s') }} WIB
                        </span>
                    </div>
                    <div class="mt-1 d-sm-none">
                        @if ($isOwner)
                            <span class="staff-role-badge-owner">OWNER · KEUANGAN</span>
                        @else
                            <span class="staff-role-badge-admin">ADMIN · OPERASIONAL</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-none d-sm-block flex-shrink-0">
                @if ($isOwner)
                    <span class="staff-role-badge-owner">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2l3 7h7l-5.5 4 2 7L12 16l-6.5 4 2-7L2 9h7z"/>
                        </svg>
                        OWNER · KEUANGAN
                    </span>
                @else
                    <span class="staff-role-badge-admin">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="16" rx="2"/>
                            <path d="M7 9h10M7 13h6"/>
                        </svg>
                        ADMIN · OPERASIONAL
                    </span>
                @endif
            </div>
        </div>
    </header>

    <main class="staff-content">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                <strong>Berhasil:</strong> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                <strong>Perhatian:</strong> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm" role="alert">
                <strong>Informasi:</strong> {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if (session('info'))
            <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm" role="alert">
                {{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                <strong>Mohon periksa kembali isian berikut:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer-sipom px-3 px-lg-4 py-3 mt-auto">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 text-center text-sm-start">
            <span><strong>SIPOM-UMKM</strong> — Sistem Pengelolaan Pre-Order / PO Kuliner UMKM</span>
            <span class="small">Zona Waktu: WIB (Asia/Jakarta)</span>
        </div>
    </footer>
</div>

{{-- Bottom Navigation Bar Khusus HP untuk Admin --}}
@if (! $isOwner)
    <nav class="admin-bottom-nav fixed-bottom d-lg-none" aria-label="Navigasi cepat Admin">
        <div class="admin-bottom-nav-grid">
            <a href="{{ route('admin.dashboard') }}"
               class="admin-bottom-nav-item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
                <span>Beranda</span>
            </a>

            <a href="{{ route('admin.pesanan.index') }}"
               class="admin-bottom-nav-item {{ request()->routeIs('admin.pesanan.*') ? 'is-active' : '' }}">
                @if ($bottomBadgeKonfirmasi > 0)
                    <span class="admin-bottom-badge tabular-nums">{{ $bottomBadgeKonfirmasi }}</span>
                @endif
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                    <rect x="9" y="3" width="6" height="4" rx="1"/>
                    <path d="M9 12h6M9 16h6"/>
                </svg>
                <span>Pesanan</span>
            </a>

            <a href="{{ route('admin.pembayaran.index') }}"
               class="admin-bottom-nav-item {{ request()->routeIs('admin.pembayaran.*') ? 'is-active' : '' }}">
                @if ($bottomBadgeVerifikasi > 0)
                    <span class="admin-bottom-badge tabular-nums">{{ $bottomBadgeVerifikasi }}</span>
                @endif
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="20" height="14" rx="2"/>
                    <line x1="2" y1="10" x2="22" y2="10"/>
                    <path d="M7 15h4"/>
                </svg>
                <span>Bayar</span>
            </a>

            <a href="{{ route('admin.rekap-dapur.index') }}"
               class="admin-bottom-nav-item {{ request()->routeIs('admin.rekap-dapur.*') ? 'is-active' : '' }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 11h16"/>
                    <path d="M6 11v6a3 3 0 0 0 3 3h6a3 3 0 0 0 3-3v-6"/>
                    <path d="M9 7V5M12 7V4M15 7V5"/>
                </svg>
                <span>Dapur</span>
            </a>
        </div>
    </nav>
@endif

<script src="{{ asset('assets/js/bootstrap.bundle.min.js') }}"></script>
<script>
(function () {
    const el = document.getElementById('sipom-realtime-clock');
    if (!el) return;

    function updateClock() {
        const now = new Date();
        const tanggal = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        }).format(now);

        const jam = new Intl.DateTimeFormat('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: false
        }).format(now).replace(/\./g, ':');

        el.textContent = `${tanggal} · ${jam} WIB`;
    }

    updateClock();
    setInterval(updateClock, 1000);
})();
</script>
@stack('scripts')
</body>
</html>