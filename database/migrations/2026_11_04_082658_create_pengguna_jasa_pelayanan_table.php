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
        Schema::create('pengguna_jasa_pelayanan', function (Blueprint $table) {
            $table->id('id_pengguna_jasa_pelayanan');
            $table->foreignId('id_pendaftaran')->constrained('pendaftaran', 'id_pendaftaran')->cascadeOnDelete();
            $table->foreignId('id_jenis_pelayanan_unit_kerja')->constrained('jenis_pelayanan_unit_kerja', 'id_jenis_pelayanan_unit_kerja');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengguna_jasa_pelayanan');
    }
};
