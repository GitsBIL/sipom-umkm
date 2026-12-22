<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isOwner();
    }

    public function rules(): array
    {
        return [
            'nama_menu' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'harga_jual' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'modal_hpp' => ['required', 'numeric', 'gte:0', 'max:9999999999.99'],
            'kuota_harian' => ['required', 'integer', 'min:1', 'max:100000'],
            'status_aktif' => ['required', 'in:0,1'],
            'gambar' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:2048',
            ],
            'hapus_gambar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'nama_menu.max' => 'Nama menu maksimal 120 karakter.',
            'deskripsi.max' => 'Deskripsi menu maksimal 1.000 karakter.',
            'harga_jual.required' => 'Harga jual wajib diisi.',
            'harga_jual.numeric' => 'Harga jual harus berupa angka yang valid.',
            'harga_jual.gt' => 'Harga jual harus lebih besar dari Rp 0.',
            'harga_jual.max' => 'Harga jual melebihi batas nominal yang diizinkan.',
            'modal_hpp.required' => 'Modal / HPP wajib diisi.',
            'modal_hpp.numeric' => 'Modal / HPP harus berupa angka yang valid.',
            'modal_hpp.gte' => 'Modal / HPP tidak boleh bernilai negatif.',
            'modal_hpp.max' => 'Modal / HPP melebihi batas nominal yang diizinkan.',
            'kuota_harian.required' => 'Kuota harian wajib diisi.',
            'kuota_harian.integer' => 'Kuota harian harus berupa bilangan bulat.',
            'kuota_harian.min' => 'Kuota harian minimal 1 porsi.',
            'kuota_harian.max' => 'Kuota harian maksimal 100.000 porsi.',
            'status_aktif.required' => 'Status menu wajib dipilih.',
            'status_aktif.in' => 'Pilihan status menu tidak valid.',
            'gambar.file' => 'File gambar menu tidak valid.',
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Format gambar menu harus JPG, JPEG, PNG, atau WEBP (SVG dan skrip ditolak).',
            'gambar.mimetypes' => 'Tipe konten file gambar tidak diizinkan. Gunakan gambar JPG, PNG, atau WEBP asli.',
            'gambar.max' => 'Ukuran gambar menu maksimal 2 MB.',
        ];
    }
}