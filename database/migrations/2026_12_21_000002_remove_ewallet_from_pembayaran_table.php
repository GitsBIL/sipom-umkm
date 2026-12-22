<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Konversi seluruh data pembayaran lama berlabel E-Wallet menjadi QRIS
        DB::statement("UPDATE pembayaran SET metode_bayar = 'QRIS' WHERE metode_bayar = 'E-Wallet'");

        // Kunci ENUM metode_bayar menjadi 3 metode baku
        DB::statement("ALTER TABLE pembayaran MODIFY COLUMN metode_bayar ENUM('Transfer Bank', 'QRIS', 'Tunai') NOT NULL");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE pembayaran MODIFY COLUMN metode_bayar ENUM('Transfer Bank', 'QRIS', 'E-Wallet', 'Tunai') NOT NULL");
    }
};