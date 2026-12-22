<?php

namespace App\Http\Requests;

use App\Models\BiayaOperasional;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBiayaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'tanggal_biaya' => ['required', 'date'],
            'kategori_biaya' => ['required', Rule::in(BiayaOperasional::KATEGORI_OPTIONS)],
            'deskripsi_biaya' => ['required', 'string', 'max:255'],
            'nominal_biaya' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal_biaya.required' => 'Tanggal biaya operasional wajib diisi.',
            'tanggal_biaya.date' => 'Format tanggal biaya operasional tidak valid.',
            'kategori_biaya.required' => 'Kategori biaya operasional wajib dipilih.',
            'kategori_biaya.in' => 'Kategori biaya operasional tidak valid.',
            'deskripsi_biaya.required' => 'Deskripsi biaya operasional wajib diisi.',
            'deskripsi_biaya.max' => 'Deskripsi biaya operasional maksimal 255 karakter.',
            'nominal_biaya.required' => 'Nominal biaya operasional wajib diisi.',
            'nominal_biaya.numeric' => 'Nominal biaya operasional harus berupa angka.',
            'nominal_biaya.gt' => 'Nominal biaya operasional harus lebih besar dari Rp 0.',
            'nominal_biaya.max' => 'Nominal biaya operasional melebihi batas yang diizinkan.',
        ];
    }
}