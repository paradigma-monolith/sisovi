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
        Schema::create('jenis_pelayanan_unit_kerja', function (Blueprint $table) {
            $table->id('id_jenis_pelayanan_unit_kerja');
            $table->foreignId('id_jenis_pelayanan')->constrained('jenis_pelayanan', 'id_jenis_pelayanan')->cascadeOnDelete();
            $table->unsignedBigInteger('id_unit_kerja');
            $table->boolean('is_tersedia')->default(true);
            $table->boolean('is_pendaftaran_buka')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jenis_pelayanan_unit_kerja');
    }
};
