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
        Schema::create('panggilan', function (Blueprint $table) {
            $table->id('id_panggilan');
            $table->unsignedBigInteger('id_pendaftaran')->nullable();
            $table->string('nomor_antrian');
            $table->string('nama_pengguna_jasa');
            $table->string('dilayani_oleh')->nullable();
            $table->string('loket')->nullable();
            $table->string('status')->default('1');
            $table->date('tanggal');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('panggilan');
    }
};
