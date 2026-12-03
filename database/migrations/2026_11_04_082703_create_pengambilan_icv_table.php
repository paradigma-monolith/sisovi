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
        Schema::create('pengambilan_icv', function (Blueprint $table) {
            $table->id('id_pengambilan_icv');
            $table->foreignId('id_pendaftaran')->constrained('pendaftaran', 'id_pendaftaran')->cascadeOnDelete();
            $table->string('nomor_sertifikat_icv')->nullable();
            $table->enum('status_ambil', ['belum_diambil', 'sudah_diambil'])->default('belum_diambil');
            $table->unsignedBigInteger('id_petugas')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengambilan_icv');
    }
};
