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
            $table->decimal('tinggi_badan', 6, 2)->nullable()->change();
            $table->decimal('berat_badan', 6, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengguna_jasa', function (Blueprint $table) {
            $table->integer('tinggi_badan')->nullable()->change();
            $table->integer('berat_badan')->nullable()->change();
        });
    }
};
