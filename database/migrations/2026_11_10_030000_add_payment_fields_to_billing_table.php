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
        Schema::table('billing', function (Blueprint $table) {
            if (!Schema::hasColumn('billing', 'nomor_struk')) {
                $table->string('nomor_struk', 50)->nullable()->after('kode_billing');
            }
            if (!Schema::hasColumn('billing', 'nominal_bayar')) {
                $table->decimal('nominal_bayar', 12, 2)->nullable()->after('total_biaya');
            }
            if (!Schema::hasColumn('billing', 'kembalian')) {
                $table->decimal('kembalian', 12, 2)->nullable()->after('nominal_bayar');
            }
        });

        // Ubah metode_pembayaran agar mendukung tunai, qris, debit, transfer
        try {
            DB::statement("ALTER TABLE `billing` MODIFY COLUMN `metode_pembayaran` VARCHAR(50) NULL");
        } catch (\Throwable $e) {
            // fallback ignore if already varchar
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('billing', function (Blueprint $table) {
            if (Schema::hasColumn('billing', 'nomor_struk')) {
                $table->dropColumn('nomor_struk');
            }
            if (Schema::hasColumn('billing', 'nominal_bayar')) {
                $table->dropColumn('nominal_bayar');
            }
            if (Schema::hasColumn('billing', 'kembalian')) {
                $table->dropColumn('kembalian');
            }
        });
    }
};

