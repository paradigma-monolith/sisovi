<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ubah enum status_pembayaran dari dibatalkan menjadi pengembalian_dana
        DB::statement("ALTER TABLE `billing` MODIFY COLUMN `status_pembayaran` ENUM('belum_dibayar', 'sudah_dibayar', 'pengembalian_dana') NOT NULL DEFAULT 'belum_dibayar'");

        // Tambah kolom catatan untuk keterangan pengembalian dana
        Schema::table('billing', function (Blueprint $table) {
            if (! Schema::hasColumn('billing', 'catatan')) {
                $table->text('catatan')->nullable()->after('tanggal_bayar')->comment('Keterangan pengembalian dana');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("ALTER TABLE `billing` MODIFY COLUMN `status_pembayaran` ENUM('belum_dibayar', 'sudah_dibayar', 'dibatalkan') NOT NULL DEFAULT 'belum_dibayar'");

        Schema::table('billing', function (Blueprint $table) {
            if (Schema::hasColumn('billing', 'catatan')) {
                $table->dropColumn('catatan');
            }
        });
    }
};
