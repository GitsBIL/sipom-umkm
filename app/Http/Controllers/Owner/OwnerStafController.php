<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OwnerStafController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));

        if (! in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }

        $query = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->withCount('logStatusPesanan');

        if ($status === 'aktif') {
            $query->where('status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('status_aktif', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('username', 'like', '%' . $search . '%');
            });
        }

        $stafList = $query
            ->orderByDesc('status_aktif')
            ->orderBy('nama')
            ->get();

        $totalAdmin = User::where('role', User::ROLE_ADMIN)->count();
        $totalAktif = User::where('role', User::ROLE_ADMIN)->where('status_aktif', true)->count();
        $totalNonaktif = User::where('role', User::ROLE_ADMIN)->where('status_aktif', false)->count();

        return view('owner.staf.index', [
            'stafList' => $stafList,
            'status' => $status,
            'search' => $search,
            'totalAdmin' => $totalAdmin,
            'totalAktif' => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => strtolower(trim((string) $request->input('username', ''))),
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9._-]+$/',
                'unique:users,username',
            ],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ], [
            'nama.required' => 'Nama staf Admin wajib diisi.',
            'nama.max' => 'Nama staf maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau tanda hubung (tanpa spasi).',
            'username.unique' => 'Username sudah digunakan akun lain. Pilih username berbeda.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.max' => 'Kata sandi maksimal 100 karakter.',
        ]);

        $staf = User::create([
            'nama' => trim($validated['nama']),
            'username' => $validated['username'],
            'password' => Hash::make($validated['password']),
            'role' => User::ROLE_ADMIN,
            'status_aktif' => true,
            'failed_attempts' => 0,
            'locked_until' => null,
        ]);

        // Redirect bersih ke Semua agar akun baru langsung terlihat
        return redirect()->route('owner.staf.index')
            ->with('success', 'Akun staf Admin "' . $staf->nama . '" (@' . $staf->username . ') berhasil ditambahkan.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        if (! $user->isAdmin() || $user->id_user === $request->user()->id_user) {
            abort(403, 'Hanya akun staf Admin yang dapat diubah dari halaman ini.');
        }

        $request->merge([
            'username' => strtolower(trim((string) $request->input('username', ''))),
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->id_user, 'id_user'),
            ],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'nama.required' => 'Nama staf Admin wajib diisi.',
            'nama.max' => 'Nama staf maksimal 100 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, garis bawah, atau tanda hubung (tanpa spasi).',
            'username.unique' => 'Username sudah digunakan akun lain. Pilih username berbeda.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.max' => 'Kata sandi maksimal 100 karakter.',
        ]);

        $user->nama = trim($validated['nama']);
        $user->username = $validated['username'];

        $gantiPassword = isset($validated['password']) && $validated['password'] !== '';
        if ($gantiPassword) {
            $user->password = Hash::make($validated['password']);
            $user->failed_attempts = 0;
            $user->locked_until = null;
        }

        $user->save();

        $pesan = $gantiPassword
            ? 'Data dan kata sandi staf Admin "' . $user->nama . '" berhasil diperbarui.'
            : 'Data staf Admin "' . $user->nama . '" berhasil diperbarui.';

        return redirect()->route('owner.staf.index')
            ->with('success', $pesan);
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if (! $user->isAdmin() || $user->id_user === $request->user()->id_user) {
            abort(403, 'Hanya akun staf Admin yang dapat diubah statusnya.');
        }

        $user->status_aktif = ! $user->status_aktif;

        if ($user->status_aktif) {
            // Reset kunci lockout lama agar staf dapat langsung masuk kembali
            $user->failed_attempts = 0;
            $user->locked_until = null;
        }

        $user->save();

        $pesan = $user->status_aktif
            ? 'Akun staf Admin "' . $user->nama . '" berhasil diaktifkan kembali.'
            : 'Akun staf Admin "' . $user->nama . '" telah dinonaktifkan. Riwayat kerjanya tetap tersimpan aman.';

        return redirect()->route('owner.staf.index')
            ->with('success', $pesan);
    }
}