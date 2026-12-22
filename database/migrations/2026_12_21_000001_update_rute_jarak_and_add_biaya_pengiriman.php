<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Perluas sementara ENUM agar nilai lama dan baru sama-sama valid saat migrasi data
        DB::statement("ALTER TABLE pelanggan MODIFY COLUMN rute_default ENUM('Area PT', 'Area Perumahan', 'Ambil Sendiri', 'Jarak Dekat', 'Jarak Menengah', 'Jarak Jauh') NOT NULL");
        DB::statement("ALTER TABLE pesanan MODIFY COLUMN rute_pengiriman ENUM('Area PT', 'Area Perumahan', 'Ambil Sendiri', 'Jarak Dekat', 'Jarak Menengah', 'Jarak Jauh') NOT NULL");

        // 2. Migrasikan data existing ke tier jarak generik secara aman
        DB::statement("UPDATE pelanggan SET rute_default = 'Jarak Dekat' WHERE rute_default = 'Area Perumahan'");
        DB::statement("UPDATE pelanggan SET rute_default = 'Jarak Menengah' WHERE rute_default = 'Area PT'");

        DB::statement("UPDATE pesanan SET rute_pengiriman = 'Jarak Dekat' WHERE rute_pengiriman = 'Area Perumahan'");
        DB::statement("UPDATE pesanan SET rute_pengiriman = 'Jarak Menengah' WHERE rute_pengiriman = 'Area PT'");

        // 3. Kunci ENUM menjadi 4 nilai baku tier jarak generik
        DB::statement("ALTER TABLE pelanggan MODIFY COLUMN rute_default ENUM('Ambil Sendiri', 'Jarak Dekat', 'Jarak Menengah', 'Jarak Jauh') NOT NULL");
        DB::statement("ALTER TABLE pesanan MODIFY COLUMN rute_pengiriman ENUM('Ambil Sendiri', 'Jarak Dekat', 'Jarak Menengah', 'Jarak Jauh') NOT NULL");

        // 4. Tambahkan kolom biaya_pengiriman setelah catatan_order pada tabel pesanan
        if (! Schema::hasColumn('pesanan', 'biaya_pengiriman')) {
            DB::statement('ALTER TABLE pesanan ADD COLUMN biaya_pengiriman DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER catatan_order');
            DB::statement('ALTER TABLE pesanan ADD CONSTRAINT chk_pesanan_biaya_pengiriman CHECK (biaya_pengiriman >= 0)');
        }
    }

    public function down(): void
    {
        // 1. Perluas sementara ENUM untuk rollback data
        DB::statement("ALTER TABLE pelanggan MODIFY COLUMN rute_default ENUM('Area PT', 'Area Perumahan', 'Ambil Sendiri', 'Jarak Dekat', 'Jarak Menengah', 'Jarak Jauh') NOT NULL");
        DB::statement("ALTER TABLE pesanan MODIFY COLUMN rute_pengiriman ENUM('Area PT', 'Area Perumahan', 'Ambil Sendiri', 'Jarak Dekat', 'Jarak Menengah', 'Jarak Jauh') NOT NULL");

        // 2. Kembalikan data ke 3 zona awal
        DB::statement("UPDATE pelanggan SET rute_default = 'Area Perumahan' WHERE rute_default = 'Jarak Dekat'");
        DB::statement("UPDATE pelanggan SET rute_default = 'Area PT' WHERE rute_default IN ('Jarak Menengah', 'Jarak Jauh')");

        DB::statement("UPDATE pesanan SET rute_pengiriman = 'Area Perumahan' WHERE rute_pengiriman = 'Jarak Dekat'");
        DB::statement("UPDATE pesanan SET rute_pengiriman = 'Area PT' WHERE rute_pengiriman IN ('Jarak Menengah', 'Jarak Jauh')");

        // 3. Kembalikan ENUM awal (3 nilai)
        DB::statement("ALTER TABLE pelanggan MODIFY COLUMN rute_default ENUM('Area PT', 'Area Perumahan', 'Ambil Sendiri') NOT NULL");
        DB::statement("ALTER TABLE pesanan MODIFY COLUMN rute_pengiriman ENUM('Area PT', 'Area Perumahan', 'Ambil Sendiri') NOT NULL");

        // 4. Hapus constraint dan kolom biaya_pengiriman
        if (Schema::hasColumn('pesanan', 'biaya_pengiriman')) {
            try {
                DB::statement('ALTER TABLE pesanan DROP CONSTRAINT chk_pesanan_biaya_pengiriman');
            } catch (\Throwable $e) {
                // Abaikan jika constraint tidak ada pada versi engine tertentu
            }

            DB::statement('ALTER TABLE pesanan DROP COLUMN biaya_pengiriman');
        }
    }
};