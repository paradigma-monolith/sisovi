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
        Schema::table('pengguna_jasa', function (Blueprint $table) {
            if (Schema::hasColumn('pengguna_jasa', 'id_negara_tujuan')) {
                $table->renameColumn('id_negara_tujuan', 'negara_tujuan');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengguna_jasa', function (Blueprint $table) {
            if (Schema::hasColumn('pengguna_jasa', 'negara_tujuan')) {
                $table->renameColumn('negara_tujuan', 'id_negara_tujuan');
            }
        });
    }
};
