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
        Schema::create('screening_kesehatan_detail', function (Blueprint $table) {
            $table->id('id_screening_kesehatan_detail');
            $table->foreignId('id_screening_kesehatan')->constrained('screening_kesehatan', 'id_screening_kesehatan')->cascadeOnDelete();
            $table->foreignId('id_pertanyaan_screening')->constrained('pertanyaan_screening', 'id_pertanyaan_screening');
            $table->boolean('jawaban'); // 1 untuk Ya, 0 untuk Tidak
            $table->text('keterangan_tambahan')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('screening_kesehatan_detail');
    }
};
