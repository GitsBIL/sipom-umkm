<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel master zona_pengiriman
        if (! Schema::hasTable('zona_pengiriman')) {
            Schema::create('zona_pengiriman', function (Blueprint $table) {
                $table->engine = 'InnoDB';
                $table->charset = 'utf8mb4';
                $table->collation = 'utf8mb4_unicode_ci';

                $table->increments('id_zona');
                $table->string('nama_zona', 120);
                $table->enum('kategori_jarak', ['Dekat', 'Sedang', 'Jauh']);
                $table->string('keterangan_area', 255)->nullable();
                $table->decimal('tarif_ongkir', 12, 2)->default('0.00');
                $table->unsignedInteger('urutan')->default(1);
                $table->boolean('status_aktif')->default(true)->index('idx_zona_status_aktif');
            });

            DB::statement('ALTER TABLE zona_pengiriman ADD CONSTRAINT chk_zona_tarif_ongkir CHECK (tarif_ongkir >= 0)');
        }

        // 2. Isi 3 zona generik default hanya jika tabel masih kosong
        if (DB::table('zona_pengiriman')->count() === 0) {
            DB::table('zona_pengiriman')->insert([
                [
                    'nama_zona' => 'Sekitar Kecamatan',
                    'kategori_jarak' => 'Dekat',
                    'keterangan_area' => 'Area pusat & desa/kelurahan sekitar kecamatan toko',
                    'tarif_ongkir' => '5000.00',
                    'urutan' => 1,
                    'status_aktif' => 1,
                ],
                [
                    'nama_zona' => 'Sekitar Kabupaten',
                    'kategori_jarak' => 'Sedang',
                    'keterangan_area' => 'Area kecamatan lain dalam satu kabupaten',
                    'tarif_ongkir' => '10000.00',
                    'urutan' => 2,
                    'status_aktif' => 1,
                ],
                [
                    'nama_zona' => 'Luar Kabupaten',
                    'kategori_jarak' => 'Jauh',
                    'keterangan_area' => 'Area perbatasan & luar kabupaten (sesuai jangkauan kurir)',
                    'tarif_ongkir' => '15000.00',
                    'urutan' => 3,
                    'status_aktif' => 1,
                ],
            ]);
        }

        // 3. Tambahkan kolom snapshot id_zona & nama_zona_snapshot pada tabel pesanan
        if (! Schema::hasColumn('pesanan', 'id_zona')) {
            DB::statement('ALTER TABLE pesanan ADD COLUMN id_zona INT UNSIGNED NULL AFTER rute_pengiriman');
            DB::statement('ALTER TABLE pesanan ADD INDEX idx_pesanan_id_zona (id_zona)');
        }

        if (! Schema::hasColumn('pesanan', 'nama_zona_snapshot')) {
            DB::statement('ALTER TABLE pesanan ADD COLUMN nama_zona_snapshot VARCHAR(120) NULL AFTER id_zona');
        }

        $fkExists = DB::selectOne("
            SELECT CONSTRAINT_NAME
            FROM information_schema.TABLE_CONSTRAINTS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'pesanan'
              AND CONSTRAINT_NAME = 'fk_pesanan_zona'
              AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        ");

        if (! $fkExists) {
            DB::statement('
                ALTER TABLE pesanan
                ADD CONSTRAINT fk_pesanan_zona
                FOREIGN KEY (id_zona) REFERENCES zona_pengiriman(id_zona)
                ON DELETE RESTRICT
                ON UPDATE CASCADE
            ');
        }

        // 4. Backfill otomatis data existing pesanan ke zona default
        $zonaDekat = DB::table('zona_pengiriman')->where('nama_zona', 'Sekitar Kecamatan')->first()
            ?? DB::table('zona_pengiriman')->where('kategori_jarak', 'Dekat')->orderBy('urutan')->first();
        $zonaSedang = DB::table('zona_pengiriman')->where('nama_zona', 'Sekitar Kabupaten')->first()
            ?? DB::table('zona_pengiriman')->where('kategori_jarak', 'Sedang')->orderBy('urutan')->first();
        $zonaJauh = DB::table('zona_pengiriman')->where('nama_zona', 'Luar Kabupaten')->first()
            ?? DB::table('zona_pengiriman')->where('kategori_jarak', 'Jauh')->orderBy('urutan')->first();

        if ($zonaDekat) {
            DB::table('pesanan')
                ->where('rute_pengiriman', 'Jarak Dekat')
                ->whereNull('id_zona')
                ->update([
                    'id_zona' => $zonaDekat->id_zona,
                    'nama_zona_snapshot' => $zonaDekat->nama_zona,
                ]);
        }

        if ($zonaSedang) {
            DB::table('pesanan')
                ->where('rute_pengiriman', 'Jarak Menengah')
                ->whereNull('id_zona')
                ->update([
                    'id_zona' => $zonaSedang->id_zona,
                    'nama_zona_snapshot' => $zonaSedang->nama_zona,
                ]);
        }

        if ($zonaJauh) {
            DB::table('pesanan')
                ->where('rute_pengiriman', 'Jarak Jauh')
                ->whereNull('id_zona')
                ->update([
                    'id_zona' => $zonaJauh->id_zona,
                    'nama_zona_snapshot' => $zonaJauh->nama_zona,
                ]);
        }

        DB::table('pesanan')
            ->where('rute_pengiriman', 'Ambil Sendiri')
            ->whereNull('nama_zona_snapshot')
            ->update([
                'id_zona' => null,
                'nama_zona_snapshot' => 'Ambil di Tempat',
            ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('pesanan')) {
            $fkExists = DB::selectOne("
                SELECT CONSTRAINT_NAME
                FROM information_schema.TABLE_CONSTRAINTS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'pesanan'
                  AND CONSTRAINT_NAME = 'fk_pesanan_zona'
                  AND CONSTRAINT_TYPE = 'FOREIGN KEY'
            ");

            if ($fkExists) {
                DB::statement('ALTER TABLE pesanan DROP FOREIGN KEY fk_pesanan_zona');
            }

            try {
                DB::statement('ALTER TABLE pesanan DROP INDEX idx_pesanan_id_zona');
            } catch (\Throwable $e) {
                // Abaikan jika index sudah tidak ada
            }

            if (Schema::hasColumn('pesanan', 'nama_zona_snapshot')) {
                DB::statement('ALTER TABLE pesanan DROP COLUMN nama_zona_snapshot');
            }

            if (Schema::hasColumn('pesanan', 'id_zona')) {
                DB::statement('ALTER TABLE pesanan DROP COLUMN id_zona');
            }
        }

        Schema::dropIfExists('zona_pengiriman');
    }
};