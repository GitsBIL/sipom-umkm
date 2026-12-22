@php
    $badgeKonfirmasi = (int) ($navCountMenungguKonfirmasi ?? 0);
    $badgeVerifikasi = (int) ($navCountMenungguVerifikasi ?? 0);
@endphp

<div class="sipom-sidebar-body">
    <div class="px-2 mb-3">
        <span class="sipom-role-pill sipom-role-pill-admin w-100 justify-content-center">
            ADMIN &middot; OPERASIONAL
        </span>
    </div>

    <div class="sipom-nav-section-label">Operasional Harian</div>
    <ul class="sipom-nav-list">
        <li>
            <a href="{{ route('admin.dashboard') }}"
               class="sipom-nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="3" width="7" height="9" rx="1"/>
                        <rect x="14" y="3" width="7" height="5" rx="1"/>
                        <rect x="14" y="12" width="7" height="9" rx="1"/>
                        <rect x="3" y="16" width="7" height="5" rx="1"/>
                    </svg>
                    <span>Dashboard</span>
                </span>
            </a>
        </li>

        <li>
            <a href="{{ route('admin.pesanan.index') }}"
               class="sipom-nav-link {{ request()->routeIs('admin.pesanan.index', 'admin.pesanan.show') ? 'active' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
                        <rect x="9" y="3" width="6" height="4" rx="1"/>
                        <path d="M9 12h6"/>
                        <path d="M9 16h6"/>
                    </svg>
                    <span>Pesanan PO</span>
                </span>
                @if ($badgeKonfirmasi > 0)
                    <span class="sipom-nav-badge" title="{{ $badgeKonfirmasi }} pesanan Menunggu Konfirmasi">
                        {{ $badgeKonfirmasi }}
                    </span>
                @endif
            </a>
        </li>

        <li>
            <a href="{{ route('admin.pesanan.create') }}"
               class="sipom-nav-link {{ request()->routeIs('admin.pesanan.create') ? 'active' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="9"/>
                        <line x1="12" y1="8" x2="12" y2="16"/>
                        <line x1="8" y1="12" x2="16" y2="12"/>
                    </svg>
                    <span>Catat Order WA</span>
                </span>
            </a>
        </li>

        <li>
            <a href="{{ route('admin.pembayaran.index') }}"
               class="sipom-nav-link {{ request()->routeIs('admin.pembayaran.*') ? 'active' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="2" y="5" width="20" height="14" rx="2"/>
                        <line x1="2" y1="10" x2="22" y2="10"/>
                        <path d="M7 15h4"/>
                    </svg>
                    <span>Validasi Pembayaran</span>
                </span>
                @if ($badgeVerifikasi > 0)
                    <span class="sipom-nav-badge" title="{{ $badgeVerifikasi }} pembayaran Menunggu Verifikasi">
                        {{ $badgeVerifikasi }}
                    </span>
                @endif
            </a>
        </li>

        <li>
            <a href="{{ route('admin.rekap-dapur.index') }}"
               class="sipom-nav-link {{ request()->routeIs('admin.rekap-dapur.*') ? 'active' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 11h16"/>
                        <path d="M6 11v6a3 3 0 0 0 3 3h6a3 3 0 0 0 3-3v-6"/>
                        <path d="M9 7V5"/>
                        <path d="M12 7V4"/>
                        <path d="M15 7V5"/>
                    </svg>
                    <span>Rekap Masak Dapur</span>
                </span>
            </a>
        </li>

        <li>
            <a href="{{ route('admin.biaya.index') }}"
               class="sipom-nav-link {{ request()->routeIs('admin.biaya.*') ? 'active' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 3h16v18l-3-2-2 2-3-2-3 2-2-2-3 2V3z"/>
                        <path d="M8 8h8"/>
                        <path d="M8 12h6"/>
                    </svg>
                    <span>Biaya Operasional</span>
                </span>
            </a>
        </li>
    </ul>

    <div class="sipom-nav-divider"></div>

    <div class="sipom-nav-section-label">Tautan Publik</div>
    <ul class="sipom-nav-list">
        <li>
            <a href="{{ route('public.home') }}" target="_blank" rel="noopener" class="sipom-nav-link">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                        <polyline points="15 3 21 3 21 9"/>
                        <line x1="10" y1="14" x2="21" y2="3"/>
                    </svg>
                    <span>Halaman Pelanggan</span>
                </span>
            </a>
        </li>
    </ul>
</div>

<div class="sipom-sidebar-footer">
    <div class="mb-2">
        <div class="fw-bold small text-truncate text-dark">{{ auth()->user()->nama }}</div>
        <div class="small text-muted text-truncate">{{ '@' . auth()->user()->username }} &middot; Admin</div>
    </div>
    <form method="POST" action="{{ route('logout') }}" class="m-0">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-danger w-100 d-inline-flex align-items-center justify-content-center gap-2 fw-semibold">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                <polyline points="16 17 21 12 16 7"/>
                <line x1="21" y1="12" x2="9" y2="12"/>
            </svg>
            Keluar
        </button>
    </form>
</div>