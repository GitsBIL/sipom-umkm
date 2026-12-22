<?php

namespace App\Providers;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer(['partials.nav-admin', 'layouts.app'], function (ViewInstance $view): void {
            if (! Auth::check() || Auth::user()?->role !== User::ROLE_ADMIN) {
                return;
            }

            // Cache per-request agar query badge hanya dijalankan sekali meski layouts.app memuat partials.nav-admin
            $request = request();
            $counts = $request->attributes->get('sipom_admin_nav_counts');

            if (! is_array($counts)) {
                $counts = [
                    'menunggu_konfirmasi' => Pesanan::tanpaHpp()
                        ->where('status_pesanan', Pesanan::STATUS_MENUNGGU_KONFIRMASI)
                        ->count(),
                    'menunggu_verifikasi' => Pembayaran::where('status_verifikasi', Pembayaran::STATUS_MENUNGGU_VERIFIKASI)
                        ->count(),
                ];

                $request->attributes->set('sipom_admin_nav_counts', $counts);
            }

            $view->with([
                'navCountMenungguKonfirmasi' => $counts['menunggu_konfirmasi'],
                'navCountMenungguVerifikasi' => $counts['menunggu_verifikasi'],
            ]);
        });
    }
}