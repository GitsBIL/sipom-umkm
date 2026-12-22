<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_menu');
            $table->string('nama_menu', 120);
            $table->text('deskripsi')->nullable();
            $table->decimal('harga_jual', 12, 2);
            $table->decimal('modal_hpp', 12, 2);
            $table->unsignedInteger('kuota_harian');
            $table->boolean('status_aktif')->default(true)->index('idx_menu_status_aktif');
            $table->string('gambar', 255)->nullable();
        });

        DB::statement('ALTER TABLE menu ADD CONSTRAINT chk_menu_harga_jual CHECK (harga_jual > 0)');
        DB::statement('ALTER TABLE menu ADD CONSTRAINT chk_menu_modal_hpp CHECK (modal_hpp >= 0)');
        DB::statement('ALTER TABLE menu ADD CONSTRAINT chk_menu_kuota_harian CHECK (kuota_harian >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('menu');
    }
};