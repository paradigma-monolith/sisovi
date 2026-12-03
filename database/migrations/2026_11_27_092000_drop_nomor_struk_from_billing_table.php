<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasColumn('billing', 'nomor_struk')) {
            Schema::table('billing', function (Blueprint $table) {
                $table->dropColumn('nomor_struk');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasColumn('billing', 'nomor_struk')) {
            Schema::table('billing', function (Blueprint $table) {
                $table->string('nomor_struk', 50)->nullable()->after('kode_billing');
            });
        }
    }
};
