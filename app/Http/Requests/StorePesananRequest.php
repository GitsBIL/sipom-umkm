<?php

namespace App\Http\Requests;

use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StorePesananRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawItems = $this->input('items', []);
        $filteredItems = [];

        if (is_array($rawItems)) {
            foreach ($rawItems as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $qty = $item['qty'] ?? null;

                if ($qty === null || $qty === '' || $qty === '0' || $qty === 0) {
                    continue;
                }

                $filteredItems[] = [
                    'id_menu' => $item['id_menu'] ?? null,
                    'qty' => $qty,
                    'catatan_item' => $item['catatan_item'] ?? null,
                ];
            }
        }

        $caraTerima = $this->input('cara_terima');
        $caraTerima = is_string($caraTerima) && trim($caraTerima) !== ''
            ? strtolower(trim($caraTerima))
            : null;

        $idZona = $this->input('id_zona');
        $idZona = ($idZona === '' || $idZona === null) ? null : $idZona;

        $rutePengiriman = $this->input('rute_pengiriman');
        $rutePengiriman = is_string($rutePengiriman) && trim($rutePengiriman) !== ''
            ? trim($rutePengiriman)
            : null;

        $isAmbilSendiri = $caraTerima === 'ambil'
            || ($caraTerima === null && $idZona === null && $rutePengiriman === 'Ambil Sendiri');

        $alamatLengkap = trim((string) $this->input('alamat_lengkap', ''));
        if ($isAmbilSendiri && $alamatLengkap === '') {
            $alamatLengkap = 'Ambil di tempat';
        }

        $this->merge([
            'no_wa' => Pesanan::normalizeNoWa((string) $this->input('no_wa', '')),
            'cara_terima' => $caraTerima,
            'id_zona' => $isAmbilSendiri ? null : $idZona,
            'rute_pengiriman' => $isAmbilSendiri ? 'Ambil Sendiri' : $rutePengiriman,
            'alamat_lengkap' => $alamatLengkap,
            'items' => $filteredItems,
        ]);
    }

    public function rules(): array
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();
        $caraTerima = $this->input('cara_terima');
        $rutePengiriman = $this->input('rute_pengiriman');

        $isAmbilSendiri = $caraTerima === 'ambil'
            || ($caraTerima === null && $this->input('id_zona') === null && $rutePengiriman === 'Ambil Sendiri');

        // Wajib pilih id_zona bila mode kirim (atau bila tidak memakai fallback rute_pengiriman lama)
        $requireZona = ! $isAmbilSendiri && ($caraTerima === 'kirim' || $rutePengiriman === null);

        return [
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/', 'max:20'],
            'alamat_lengkap' => ['required', 'string', 'max:500'],
            'cara_terima' => ['nullable', 'in:ambil,kirim'],
            'id_zona' => [
                $requireZona ? 'required' : 'nullable',
                'integer',
                Rule::exists('zona_pengiriman', 'id_zona')->where('status_aktif', 1),
            ],
            'rute_pengiriman' => [
                $isAmbilSendiri || $this->filled('id_zona') ? 'nullable' : 'required',
                Rule::in(Pesanan::RUTE_LIST),
            ],
            'tanggal_po' => ['required', 'date', 'after_or_equal:' . $today],
            'catatan_order' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'distinct', 'exists:menu,id_menu'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.catatan_item' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_pelanggan.required' => 'Nama pelanggan wajib diisi.',
            'nama_pelanggan.max' => 'Nama pelanggan maksimal 100 karakter.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Format Nomor WhatsApp harus diawali 08 atau 628 (10–15 digit angka).',
            'alamat_lengkap.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'alamat_lengkap.max' => 'Alamat lengkap maksimal 500 karakter.',
            'cara_terima.in' => 'Pilihan cara penerimaan pesanan tidak valid.',
            'id_zona.required' => 'Area pengiriman wajib dipilih untuk pesanan yang diantar.',
            'id_zona.integer' => 'Pilihan area pengiriman tidak valid.',
            'id_zona.exists' => 'Area pengiriman yang dipilih tidak tersedia atau sedang tidak aktif.',
            'rute_pengiriman.required' => 'Area / jarak pengiriman wajib dipilih.',
            'rute_pengiriman.in' => 'Pilihan jarak pengiriman tidak valid.',
            'tanggal_po.required' => 'Tanggal Pre-Order / PO wajib dipilih.',
            'tanggal_po.date' => 'Format tanggal Pre-Order / PO tidak valid.',
            'tanggal_po.after_or_equal' => 'Tanggal Pre-Order / PO tidak boleh sebelum hari ini.',
            'catatan_order.max' => 'Catatan pesanan maksimal 500 karakter.',
            'items.required' => 'Pilih minimal 1 menu dengan jumlah porsi minimal 1.',
            'items.min' => 'Pilih minimal 1 menu dengan jumlah porsi minimal 1.',
            'items.*.id_menu.required' => 'Menu yang dipilih tidak valid.',
            'items.*.id_menu.exists' => 'Menu yang dipilih tidak ditemukan.',
            'items.*.qty.required' => 'Jumlah porsi wajib diisi.',
            'items.*.qty.integer' => 'Jumlah porsi harus berupa bilangan bulat.',
            'items.*.qty.min' => 'Jumlah porsi minimal 1.',
            'items.*.qty.max' => 'Jumlah porsi maksimal 1.000 per menu.',
            'items.*.catatan_item.max' => 'Catatan item maksimal 255 karakter.',
        ];
    }
}