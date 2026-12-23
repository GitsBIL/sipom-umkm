<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.max' => 'Username maksimal 50 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $username = trim($validated['username']);
        $now = Carbon::now('Asia/Jakarta');

        $user = User::where('username', $username)->first();

        if (! $user) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau kata sandi tidak sesuai.');
        }

        // Tolak login bila akun sedang dinonaktifkan oleh Owner
        if (! $user->isAktif()) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Akun Anda sedang dinonaktifkan. Hubungi Owner.');
        }

        // Jika masa penguncian 15 menit sudah berakhir, reset counter sebelum verifikasi ulang
        if ($user->locked_until !== null && ! $user->locked_until->isFuture()) {
            $user->failed_attempts = 0;
            $user->locked_until = null;
            $user->save();
        }

        if ($user->isLocked()) {
            $remainingMinutes = $user->remainingLockMinutes();
            $unlockTime = $user->locked_until->copy()->timezone('Asia/Jakarta')->format('H:i');

            return back()
                ->withInput($request->only('username'))
                ->with(
                    'error',
                    "Akun sedang dikunci sementara setelah 5 kali percobaan login gagal. Coba lagi dalam {$remainingMinutes} menit (pukul {$unlockTime} WIB)."
                );
        }

        if (! Hash::check($validated['password'], $user->password)) {
            $attempts = $user->failed_attempts + 1;
            $user->failed_attempts = $attempts;

            if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
                $lockedUntil = $now->copy()->addMinutes(self::LOCKOUT_MINUTES);
                $user->locked_until = $lockedUntil;
                $user->save();

                return back()
                    ->withInput($request->only('username'))
                    ->with(
                        'error',
                        'Percobaan login gagal 5 kali berturut-turut. Akun dikunci selama 15 menit hingga pukul '
                        . $lockedUntil->format('H:i') . ' WIB.'
                    );
            }

            $user->save();
            $remainingAttempts = self::MAX_FAILED_ATTEMPTS - $attempts;

            return back()
                ->withInput($request->only('username'))
                ->with(
                    'error',
                    "Username atau kata sandi tidak sesuai. Sisa percobaan sebelum akun dikunci: {$remainingAttempts} kali."
                );
        }

        $user->failed_attempts = 0;
        $user->locked_until = null;
        $user->save();

        Auth::login($user, false);
        $request->session()->regenerate();

        if ($user->isOwner()) {
            return redirect()->route('owner.dashboard')
                ->with('success', 'Selamat datang, ' . $user->nama . ' (Owner).');
        }

        return redirect()->route('admin.dashboard')
            ->with('success', 'Selamat datang, ' . $user->nama . ' (Admin).');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }
}