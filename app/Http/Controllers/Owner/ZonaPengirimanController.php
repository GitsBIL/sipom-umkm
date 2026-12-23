<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use App\Models\ZonaPengiriman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ZonaPengirimanController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'semua');

        if (! in_array($status, ['semua', 'aktif', 'nonaktif'], true)) {
            $status = 'semua';
        }

        $query = ZonaPengiriman::query()
            ->withCount('pesanan');

        if ($status === 'aktif') {
            $query->where('status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('status_aktif', false);
        }

        $zonaList = $query
            ->orderBy('urutan')
            ->orderBy('id_zona')
            ->get();

        $totalArea = ZonaPengiriman::count();
        $totalAktif = ZonaPengiriman::where('status_aktif', true)->count();
        $totalNonaktif = ZonaPengiriman::where('status_aktif', false)->count();
        $nextUrutan = ((int) ZonaPengiriman::max('urutan')) + 1;

        return view('owner.zona.index', [
            'zonaList' => $zonaList,
            'status' => $status,
            'totalArea' => $totalArea,
            'totalAktif' => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
            'nextUrutan' => max(1, $nextUrutan),
            'kategoriList' => ZonaPengiriman::KATEGORI_LIST,
            'minPorsiGratisOngkir' => Pesanan::MIN_PORSI_GRATIS_ONGKIR,
            'minSubtotalGratisOngkir' => Pesanan::MIN_SUBTOTAL_GRATIS_ONGKIR,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->cleanTarifInput($request);

        $validated = $request->validate([
            'nama_zona' => ['required', 'string', 'max:120'],
            'kategori_jarak' => ['required', Rule::in(ZonaPengiriman::KATEGORI_LIST)],
            'keterangan_area' => ['nullable', 'string', 'max:255'],
            'tarif_ongkir' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'urutan' => ['required', 'integer', 'min:1', 'max:9999'],
            'status_aktif' => ['required', 'in:0,1'],
        ], [
            'nama_zona.required' => 'Nama daerah / area pengiriman wajib diisi.',
            'nama_zona.max' => 'Nama daerah maksimal 120 karakter.',
            'kategori_jarak.required' => 'Kategori jarak wajib dipilih.',
            'kategori_jarak.in' => 'Kategori jarak tidak valid.',
            'keterangan_area.max' => 'Keterangan cakupan area maksimal 255 karakter.',
            'tarif_ongkir.required' => 'Tarif ongkir wajib diisi.',
            'tarif_ongkir.numeric' => 'Tarif ongkir harus berupa angka.',
            'tarif_ongkir.min' => 'Tarif ongkir tidak boleh kurang dari Rp 0.',
            'tarif_ongkir.max' => 'Tarif ongkir melebihi batas yang diizinkan.',
            'urutan.required' => 'Nomor urutan tampil wajib diisi.',
            'urutan.integer' => 'Nomor urutan harus berupa bilangan bulat.',
            'urutan.min' => 'Nomor urutan minimal 1.',
            'status_aktif.required' => 'Status area wajib dipilih.',
            'status_aktif.in' => 'Status area tidak valid.',
        ]);

        $zona = ZonaPengiriman::create([
            'nama_zona' => trim($validated['nama_zona']),
            'kategori_jarak' => $validated['kategori_jarak'],
            'keterangan_area' => isset($validated['keterangan_area']) && trim((string) $validated['keterangan_area']) !== ''
                ? trim((string) $validated['keterangan_area'])
                : null,
            'tarif_ongkir' => bcadd((string) $validated['tarif_ongkir'], '0', 2),
            'urutan' => (int) $validated['urutan'],
            'status_aktif' => (bool) ((int) $validated['status_aktif']),
        ]);

        // Redirect bersih ke Semua agar area baru langsung tampil
        return redirect()->route('owner.zona.index')
            ->with('success', 'Area pengiriman "' . $zona->nama_zona . '" berhasil ditambahkan.');
    }

    public function update(Request $request, ZonaPengiriman $zona): RedirectResponse
    {
        $this->cleanTarifInput($request);

        $validated = $request->validate([
            'nama_zona' => ['required', 'string', 'max:120'],
            'kategori_jarak' => ['required', Rule::in(ZonaPengiriman::KATEGORI_LIST)],
            'keterangan_area' => ['nullable', 'string', 'max:255'],
            'tarif_ongkir' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'urutan' => ['required', 'integer', 'min:1', 'max:9999'],
            'status_aktif' => ['required', 'in:0,1'],
        ], [
            'nama_zona.required' => 'Nama daerah / area pengiriman wajib diisi.',
            'nama_zona.max' => 'Nama daerah maksimal 120 karakter.',
            'kategori_jarak.required' => 'Kategori jarak wajib dipilih.',
            'kategori_jarak.in' => 'Kategori jarak tidak valid.',
            'keterangan_area.max' => 'Keterangan cakupan area maksimal 255 karakter.',
            'tarif_ongkir.required' => 'Tarif ongkir wajib diisi.',
            'tarif_ongkir.numeric' => 'Tarif ongkir harus berupa angka.',
            'tarif_ongkir.min' => 'Tarif ongkir tidak boleh kurang dari Rp 0.',
            'tarif_ongkir.max' => 'Tarif ongkir melebihi batas yang diizinkan.',
            'urutan.required' => 'Nomor urutan tampil wajib diisi.',
            'urutan.integer' => 'Nomor urutan harus berupa bilangan bulat.',
            'urutan.min' => 'Nomor urutan minimal 1.',
            'status_aktif.required' => 'Status area wajib dipilih.',
            'status_aktif.in' => 'Status area tidak valid.',
        ]);

        $zona->update([
            'nama_zona' => trim($validated['nama_zona']),
            'kategori_jarak' => $validated['kategori_jarak'],
            'keterangan_area' => isset($validated['keterangan_area']) && trim((string) $validated['keterangan_area']) !== ''
                ? trim((string) $validated['keterangan_area'])
                : null,
            'tarif_ongkir' => bcadd((string) $validated['tarif_ongkir'], '0', 2),
            'urutan' => (int) $validated['urutan'],
            'status_aktif' => (bool) ((int) $validated['status_aktif']),
        ]);

        return redirect()->route('owner.zona.index')
            ->with(
                'success',
                'Area pengiriman "' . $zona->nama_zona . '" berhasil diperbarui. Ongkir pesanan lama tetap aman.'
            );
    }

    public function toggleStatus(ZonaPengiriman $zona): RedirectResponse
    {
        $zona->status_aktif = ! $zona->status_aktif;
        $zona->save();

        $pesan = $zona->status_aktif
            ? 'Area "' . $zona->nama_zona . '" berhasil diaktifkan kembali dan tampil untuk pembeli.'
            : 'Area "' . $zona->nama_zona . '" disembunyikan dari pembeli. Pesanan lama tetap aman.';

        return redirect()->route('owner.zona.index')
            ->with('success', $pesan);
    }

    private function cleanTarifInput(Request $request): void
    {
        $raw = trim((string) $request->input('tarif_ongkir', ''));
        if ($raw !== '') {
            $cleaned = str_replace(['.', ' '], '', $raw);
            $request->merge(['tarif_ongkir' => $cleaned]);
        }
    }
}