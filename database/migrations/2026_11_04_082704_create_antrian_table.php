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
        Schema::create('antrian', function (Blueprint $table) {
            $table->id('id_antrian');
            $table->foreignId('id_pendaftaran')->constrained('pendaftaran', 'id_pendaftaran')->cascadeOnDelete();
            $table->unsignedBigInteger('id_petugas')->nullable();
            $table->date('tanggal_pelayanan');
            $table->string('no_antrian');
            $table->enum('status', ['menunggu', 'dipanggil', 'sedang_dilayani', 'selesai'])->default('menunggu');
            $table->enum('loket', ['pemeriksaan kesehatan', 'pembayaran', 'pengambilan icv']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('antrian');
    }
};
