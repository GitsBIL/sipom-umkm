<?php

namespace Database\Seeders;

use App\Models\ZonaPengiriman;
use Illuminate\Database\Seeder;

class ZonaPengirimanSeeder extends Seeder
{
    public function run(): void
    {
        $defaultZones = [
            [
                'nama_zona' => 'Sekitar Kecamatan',
                'kategori_jarak' => ZonaPengiriman::KATEGORI_DEKAT,
                'keterangan_area' => 'Area pusat & desa/kelurahan sekitar kecamatan toko',
                'tarif_ongkir' => '5000.00',
                'urutan' => 1,
                'status_aktif' => true,
            ],
            [
                'nama_zona' => 'Sekitar Kabupaten',
                'kategori_jarak' => ZonaPengiriman::KATEGORI_SEDANG,
                'keterangan_area' => 'Area kecamatan lain dalam satu kabupaten',
                'tarif_ongkir' => '10000.00',
                'urutan' => 2,
                'status_aktif' => true,
            ],
            [
                'nama_zona' => 'Luar Kabupaten',
                'kategori_jarak' => ZonaPengiriman::KATEGORI_JAUH,
                'keterangan_area' => 'Area perbatasan & luar kabupaten (sesuai jangkauan kurir)',
                'tarif_ongkir' => '15000.00',
                'urutan' => 3,
                'status_aktif' => true,
            ],
        ];

        foreach ($defaultZones as $zone) {
            ZonaPengiriman::updateOrCreate(
                ['nama_zona' => $zone['nama_zona']],
                [
                    'kategori_jarak' => $zone['kategori_jarak'],
                    'keterangan_area' => $zone['keterangan_area'],
                    'tarif_ongkir' => $zone['tarif_ongkir'],
                    'urutan' => $zone['urutan'],
                    'status_aktif' => $zone['status_aktif'],
                ]
            );
        }
    }
}