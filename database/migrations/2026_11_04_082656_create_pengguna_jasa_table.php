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
        Schema::create('pengguna_jasa', function (Blueprint $table) {
            $table->id('id_pengguna_jasa');
            $table->string('negara_tujuan')->nullable();
            $table->date('tanggal_berangkat')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->string('no_passport')->nullable();
            $table->string('nama');
            $table->string('nama_passport')->nullable();
            $table->string('email')->nullable();
            $table->string('no_hp')->nullable();
            $table->integer('usia')->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->integer('tinggi_badan')->nullable(); // dalam cm
            $table->integer('berat_badan')->nullable(); // dalam kg
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengguna_jasa');
    }
};
