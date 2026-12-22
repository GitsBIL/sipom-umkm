<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Akses Ditolak — SIPOM-UMKM</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/sipom.css') }}">
</head>
<body class="d-flex align-items-center justify-content-center p-4">
    <div class="card card-sipom text-center p-4 p-md-5" style="max-width: 500px; width: 100%;">
        <div class="display-5 fw-bold text-danger mb-2">403</div>
        <h1 class="h4 fw-bold mb-2">Akses Ditolak</h1>
        <p class="text-muted mb-4">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses untuk membuka halaman atau data ini.' }}
        </p>
        <div class="d-flex justify-content-center gap-2">
            @auth
                <a href="{{ auth()->user()->isOwner() ? route('owner.dashboard') : route('admin.dashboard') }}"
                   class="btn btn-sipom">
                    Kembali ke Dashboard
                </a>
            @else
                <a href="{{ route('public.home') }}" class="btn btn-sipom">
                    Kembali ke Beranda
                </a>
            @endauth
        </div>
    </div>
</body>
</html>