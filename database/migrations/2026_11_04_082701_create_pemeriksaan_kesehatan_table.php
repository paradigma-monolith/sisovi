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
        Schema::create('pemeriksaan_kesehatan', function (Blueprint $table) {
            $table->id('id_pemeriksaan_kesehatan');
            $table->foreignId('id_pendaftaran')->constrained('pendaftaran', 'id_pendaftaran')->cascadeOnDelete();
            $table->enum('hasil_pemeriksaan', ['disetujui', 'ditunda', 'ditolak']);
            $table->text('catatan_petugas')->nullable();
            $table->dateTime('tanggal_pemeriksaan');
            $table->string('nama_dokter')->nullable();
            $table->unsignedBigInteger('id_petugas')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pemeriksaan_kesehatan');
    }
};
