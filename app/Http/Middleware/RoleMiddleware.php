<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
        }

        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Akses ditolak. Peran akun Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        return $next($request);
    }
}