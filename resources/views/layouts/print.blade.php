<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Cetak Laporan') — SIPOM-UMKM</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/print.css') }}">
</head>
<body class="p-3 p-md-4">
    <div class="no-print d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
        <span class="text-muted small">Pratinjau Cetak / Simpan sebagai PDF melalui dialog cetak browser.</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
            <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <header class="print-header d-flex justify-content-between align-items-end">
        <div>
            <h4 class="mb-0 fw-bold">SIPOM-UMKM</h4>
            <div class="small">@yield('subtitle', 'Laporan Operasional Pre-Order / PO')</div>
        </div>
        <div class="text-end small">
            <div>Dicetak: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</div>
            <div>Oleh: {{ auth()->check() ? auth()->user()->nama . ' (' . (auth()->user()->isOwner() ? 'Owner' : 'Admin') . ')' : '-' }}</div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>
</body>
</html>