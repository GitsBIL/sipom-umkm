<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBiayaRequest;
use App\Models\BiayaOperasional;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BiayaOperasionalController extends Controller
{
    public function index(Request $request): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $defaultMulai = $now->copy()->startOfMonth()->toDateString();
        $defaultSelesai = $now->copy()->toDateString();

        $tanggalMulai = trim((string) $request->query('tanggal_mulai', $defaultMulai));
        $tanggalSelesai = trim((string) $request->query('tanggal_selesai', $defaultSelesai));
        $kategori = (string) $request->query('kategori', 'all');
        $search = trim((string) $request->query('q', ''));

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalMulai)) {
            $tanggalMulai = $defaultMulai;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSelesai)) {
            $tanggalSelesai = $defaultSelesai;
        }
        if ($tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }

        if (! in_array($kategori, array_merge(['all'], BiayaOperasional::KATEGORI_OPTIONS), true)) {
            $kategori = 'all';
        }

        $query = BiayaOperasional::query()
            ->with('user:id_user,nama')
            ->whereDate('tanggal_biaya', '>=', $tanggalMulai)
            ->whereDate('tanggal_biaya', '<=', $tanggalSelesai);

        if ($kategori !== 'all') {
            $query->where('kategori_biaya', $kategori);
        }

        if ($search !== '') {
            $query->where('deskripsi_biaya', 'like', '%' . $search . '%');
        }

        $totalPeriode = bcadd((string) (clone $query)->sum('nominal_biaya'), '0', 2);

        $ringkasanKategori = (clone $query)
            ->groupBy('kategori_biaya')
            ->select('kategori_biaya', DB::raw('SUM(nominal_biaya) AS total_nominal'), DB::raw('COUNT(*) AS jumlah_transaksi'))
            ->orderByDesc('total_nominal')
            ->get();

        $biayaList = $query
            ->orderByDesc('tanggal_biaya')
            ->orderByDesc('id_biaya')
            ->paginate(15)
            ->withQueryString();

        return view('admin.biaya.index', [
            'biayaList' => $biayaList,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
            'kategori' => $kategori,
            'search' => $search,
            'kategoriOptions' => BiayaOperasional::KATEGORI_OPTIONS,
            'totalPeriode' => $totalPeriode,
            'ringkasanKategori' => $ringkasanKategori,
        ]);
    }

    public function create(): View
    {
        return view('admin.biaya.create', [
            'today' => Carbon::now('Asia/Jakarta')->toDateString(),
            'kategoriOptions' => BiayaOperasional::KATEGORI_OPTIONS,
        ]);
    }

    public function store(StoreBiayaRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        BiayaOperasional::create([
            'id_user' => (int) $request->user()->id_user,
            'tanggal_biaya' => $validated['tanggal_biaya'],
            'kategori_biaya' => $validated['kategori_biaya'],
            'deskripsi_biaya' => trim($validated['deskripsi_biaya']),
            'nominal_biaya' => bcadd((string) $validated['nominal_biaya'], '0', 2),
        ]);

        return redirect()->route('admin.biaya.index')
            ->with('success', 'Biaya Operasional berhasil dicatat.');
    }

    public function edit(BiayaOperasional $biaya): View
    {
        return view('admin.biaya.edit', [
            'biaya' => $biaya,
            'kategoriOptions' => BiayaOperasional::KATEGORI_OPTIONS,
        ]);
    }

    public function update(StoreBiayaRequest $request, BiayaOperasional $biaya): RedirectResponse
    {
        $validated = $request->validated();

        $biaya->update([
            'tanggal_biaya' => $validated['tanggal_biaya'],
            'kategori_biaya' => $validated['kategori_biaya'],
            'deskripsi_biaya' => trim($validated['deskripsi_biaya']),
            'nominal_biaya' => bcadd((string) $validated['nominal_biaya'], '0', 2),
        ]);

        return redirect()->route('admin.biaya.index')
            ->with('success', 'Data Biaya Operasional berhasil diperbarui.');
    }
}