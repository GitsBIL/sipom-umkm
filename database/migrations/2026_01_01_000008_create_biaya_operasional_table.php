<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biaya_operasional', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->increments('id_biaya');
            $table->unsignedInteger('id_user');
            $table->date('tanggal_biaya')->index('idx_biaya_tanggal');
            $table->enum('kategori_biaya', [
                'Belanja Pasar',
                'Gas',
                'Kemasan',
                'Transport',
                'Lainnya',
            ]);
            $table->string('deskripsi_biaya', 255);
            $table->decimal('nominal_biaya', 12, 2);

            $table->foreign('id_user', 'fk_biaya_operasional_user')
                ->references('id_user')
                ->on('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
        });

        DB::statement('ALTER TABLE biaya_operasional ADD CONSTRAINT chk_biaya_nominal CHECK (nominal_biaya > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('biaya_operasional');
    }
};