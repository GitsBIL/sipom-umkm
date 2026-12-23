<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'status_aktif')) {
            DB::statement('ALTER TABLE users ADD COLUMN status_aktif TINYINT(1) NOT NULL DEFAULT 1 AFTER role');
            DB::statement('ALTER TABLE users ADD INDEX idx_users_status_aktif (status_aktif)');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'status_aktif')) {
            try {
                DB::statement('ALTER TABLE users DROP INDEX idx_users_status_aktif');
            } catch (\Throwable $e) {
                // Abaikan jika index sudah tidak ada
            }

            DB::statement('ALTER TABLE users DROP COLUMN status_aktif');
        }
    }
};