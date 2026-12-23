<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMenuRequest;
use App\Http\Requests\UpdateMenuRequest;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    private const MIME_EXTENSION_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        if (! in_array($status, ['all', 'aktif', 'nonaktif'], true)) {
            $status = 'all';
        }

        $query = Menu::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama_menu', 'like', '%' . $search . '%')
                    ->orWhere('deskripsi', 'like', '%' . $search . '%');
            });
        }

        if ($status === 'aktif') {
            $query->where('status_aktif', true);
        } elseif ($status === 'nonaktif') {
            $query->where('status_aktif', false);
        }

        $menus = $query
            ->orderByDesc('status_aktif')
            ->orderBy('nama_menu')
            ->paginate(12)
            ->withQueryString();

        $totalMenu = Menu::count();
        $totalAktif = Menu::where('status_aktif', true)->count();
        $totalNonaktif = Menu::where('status_aktif', false)->count();

        return view('owner.menu.index', [
            'menus' => $menus,
            'search' => $search,
            'status' => $status,
            'totalMenu' => $totalMenu,
            'totalAktif' => $totalAktif,
            'totalNonaktif' => $totalNonaktif,
        ]);
    }

    public function create(): View
    {
        return view('owner.menu.create');
    }

    public function store(StoreMenuRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $gambarFilename = null;

        if ($request->hasFile('gambar')) {
            $gambarFilename = $this->saveMenuImage($request->file('gambar'));
        }

        $menu = Menu::create([
            'nama_menu' => trim($validated['nama_menu']),
            'deskripsi' => isset($validated['deskripsi']) && trim($validated['deskripsi']) !== ''
                ? trim($validated['deskripsi'])
                : null,
            'harga_jual' => bcadd((string) $validated['harga_jual'], '0', 2),
            'modal_hpp' => bcadd((string) $validated['modal_hpp'], '0', 2),
            'kuota_harian' => (int) $validated['kuota_harian'],
            'status_aktif' => (bool) ((int) $validated['status_aktif']),
            'gambar' => $gambarFilename,
        ]);

        // Redirect bersih ke daftar Semua agar menu baru langsung terlihat
        return redirect()->route('owner.menu.index')
            ->with('success', 'Menu "' . $menu->nama_menu . '" berhasil ditambahkan.');
    }

    public function edit(Menu $menu): View
    {
        return view('owner.menu.edit', [
            'menu' => $menu,
        ]);
    }

    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $validated = $request->validated();
        $oldGambar = $menu->gambar;
        $newGambar = $oldGambar;
        $shouldDeleteOldImage = false;

        if ($request->hasFile('gambar')) {
            $newGambar = $this->saveMenuImage($request->file('gambar'));
            $shouldDeleteOldImage = $oldGambar !== null;
        } elseif ($request->boolean('hapus_gambar')) {
            $newGambar = null;
            $shouldDeleteOldImage = $oldGambar !== null;
        }

        $menu->update([
            'nama_menu' => trim($validated['nama_menu']),
            'deskripsi' => isset($validated['deskripsi']) && trim($validated['deskripsi']) !== ''
                ? trim($validated['deskripsi'])
                : null,
            'harga_jual' => bcadd((string) $validated['harga_jual'], '0', 2),
            'modal_hpp' => bcadd((string) $validated['modal_hpp'], '0', 2),
            'kuota_harian' => (int) $validated['kuota_harian'],
            'status_aktif' => (bool) ((int) $validated['status_aktif']),
            'gambar' => $newGambar,
        ]);

        if ($shouldDeleteOldImage) {
            $this->deleteMenuImage($oldGambar);
        }

        return redirect()->route('owner.menu.index')
            ->with(
                'success',
                'Menu "' . $menu->nama_menu . '" berhasil diperbarui. Harga pesanan lama tetap aman.'
            );
    }

    public function toggleStatus(Menu $menu): RedirectResponse
    {
        $menu->status_aktif = ! $menu->status_aktif;
        $menu->save();

        $pesan = $menu->status_aktif
            ? 'Menu "' . $menu->nama_menu . '" berhasil diaktifkan kembali dan tampil untuk pembeli.'
            : 'Menu "' . $menu->nama_menu . '" disembunyikan dari pembeli. Pesanan lama tetap aman.';

        return redirect()->route('owner.menu.index')
            ->with('success', $pesan);
    }

    private function saveMenuImage(UploadedFile $file): string
    {
        $mimeType = (string) $file->getMimeType();
        $extension = self::MIME_EXTENSION_MAP[$mimeType] ?? 'jpg';
        $filename = 'menu-' . Str::uuid()->toString() . '.' . $extension;

        $destinationDir = public_path('uploads/menu');
        if (! File::isDirectory($destinationDir)) {
            File::makeDirectory($destinationDir, 0755, true);
        }

        $file->move($destinationDir, $filename);

        return $filename;
    }

    private function deleteMenuImage(?string $filename): void
    {
        if ($filename === null || trim($filename) === '') {
            return;
        }

        $safePath = public_path('uploads/menu/' . basename($filename));
        if (File::isFile($safePath)) {
            File::delete($safePath);
        }
    }
}