<?php

namespace App\Http\Requests;

use App\Models\Pembayaran;
use App\Models\Pesanan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_pesanan' => strtoupper(trim((string) $this->input('kode_pesanan', ''))),
            'no_wa' => Pesanan::normalizeNoWa((string) $this->input('no_wa', '')),
        ]);
    }

    public function rules(): array
    {
        $isTunai = $this->input('metode_bayar') === Pembayaran::METODE_TUNAI;

        return [
            'kode_pesanan' => ['required', 'string', 'max:30'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{8,13}$/', 'max:20'],
            'metode_bayar' => ['required', Rule::in(Pembayaran::METODE_BAYAR_OPTIONS)],
            'nominal_bayar' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'bukti_transfer' => [
                $isTunai ? 'nullable' : 'required',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'mimetypes:image/jpeg,image/png,application/pdf',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_pesanan.required' => 'Kode pesanan wajib diisi.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Format Nomor WhatsApp tidak valid.',
            'metode_bayar.required' => 'Metode pembayaran wajib dipilih.',
            'metode_bayar.in' => 'Metode pembayaran yang dipilih tidak valid.',
            'nominal_bayar.required' => 'Nominal pembayaran wajib diisi.',
            'nominal_bayar.numeric' => 'Nominal pembayaran harus berupa angka.',
            'nominal_bayar.gt' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
            'nominal_bayar.max' => 'Nominal pembayaran melebihi batas yang diizinkan.',
            'bukti_transfer.required' => 'Bukti transfer wajib diunggah untuk metode pembayaran non-Tunai.',
            'bukti_transfer.file' => 'File bukti transfer tidak valid.',
            'bukti_transfer.mimes' => 'Format bukti transfer harus JPG, JPEG, PNG, atau PDF (SVG dan skrip ditolak).',
            'bukti_transfer.mimetypes' => 'Tipe konten file bukti transfer tidak diizinkan. Gunakan JPG, PNG, atau PDF asli.',
            'bukti_transfer.max' => 'Ukuran file bukti transfer maksimal 2 MB.',
        ];
    }
}