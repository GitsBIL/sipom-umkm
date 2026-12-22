@extends('layouts.public')

@section('title', 'Login Admin / Owner')

@section('content')
<div class="login-wrapper">
    <div class="card card-sipom">
        <div class="card-body p-4">
            <div class="text-center mb-4">
                <h1 class="h4 fw-bold mb-1">Masuk ke SIPOM-UMKM</h1>
                <p class="text-muted small mb-0">
                    Khusus staf internal <strong>Admin</strong> dan <strong>Owner</strong>.
                    Pelanggan tidak memerlukan login untuk melakukan Pre-Order / PO.
                </p>
            </div>

            <form method="POST" action="{{ route('login.process') }}" novalidate>
                @csrf

                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">Username</label>
                    <input type="text"
                           id="username"
                           name="username"
                           value="{{ old('username') }}"
                           class="form-control @error('username') is-invalid @enderror"
                           placeholder="Masukkan username"
                           maxlength="50"
                           autocomplete="username"
                           required
                           autofocus>
                    @error('username')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Kata Sandi</label>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="Masukkan kata sandi"
                           autocomplete="current-password"
                           required>
                    @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <button type="submit" class="btn btn-sipom w-100 fw-semibold">
                    Masuk
                </button>
            </form>

            <div class="mt-3 pt-3 border-top text-center">
                <small class="text-muted">
                    Proteksi akun aktif: 5 kali percobaan gagal berturut-turut akan mengunci akun selama 15 menit.
                </small>
            </div>
        </div>
    </div>
</div>
@endsection