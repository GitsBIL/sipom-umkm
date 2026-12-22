<div class="sipom-sidebar-body">
    <div class="px-2 mb-3">
        <span class="sipom-role-pill sipom-role-pill-owner w-100 justify-content-center">
            OWNER &middot; KEUANGAN
        </span>
    </div>

    <div class="sipom-nav-section-label">Keuangan &amp; Master Data</div>
    <ul class="sipom-nav-list">
        <li>
            <a href="{{ route('owner.dashboard') }}"
               class="sipom-nav-link {{ request()->routeIs('owner.dashboard') ? 'active-owner' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 3v18h18"/>
                        <path d="M7 15l4-4 3 3 5-6"/>
                    </svg>
                    <span>Dashboard Keuangan</span>
                </span>
            </a>
        </li>

        <li>
            <a href="{{ route('owner.menu.index') }}"
               class="sipom-nav-link {{ request()->routeIs('owner.menu.*') ? 'active-owner' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 6h16"/>
                        <path d="M4 12h16"/>
                        <path d="M4 18h10"/>
                        <circle cx="18" cy="18" r="2"/>
                    </svg>
                    <span>Master Menu &amp; HPP</span>
                </span>
            </a>
        </li>

        <li>
            <a href="{{ route('owner.zona.index') }}"
               class="sipom-nav-link {{ request()->routeIs('owner.zona.*') ? 'active-owner' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                        <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <span>Area &amp; Ongkir</span>
                </span>
            </a>
        </li>

        <li>
            <a href="{{ route('owner.laporan.rekap-dapur') }}"
               class="sipom-nav-link {{ request()->routeIs('owner.laporan.rekap-dapur*') ? 'active-owner' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 11h16"/>
                        <path d="M6 11v6a3 3 0 0 0 3 3h6a3 3 0 0 0 3-3v-6"/>
                        <path d="M9 7V5"/>
                        <path d="M12 7V4"/>
                        <path d="M15 7V5"/>
                    </svg>
                    <span>Rekap Dapur (Read-Only)</span>
                </span>
            </a>
        </li>

        <li>
            <a href="{{ route('owner.laporan.laba-rugi') }}"
               class="sipom-nav-link {{ request()->routeIs('owner.laporan.laba-rugi*') ? 'active-owner' : '' }}">
                <span class="sipom-nav-link-inner">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="4" y="3" width="16" height="18" rx="2"/>
                        <path d="M8 8h8"/>
                        <path d="M8 12h8"/>
                        <path d="M8 16h5"/>
                    </svg>
                    <span>Laporan Laba Bersih</span>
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
        <div class="small text-muted text-truncate">{{ '@' . auth()->user()->username }} &middot; Owner</div>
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