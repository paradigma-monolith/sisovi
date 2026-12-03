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
        Schema::create('unit_kerja_vaksinasi', function (Blueprint $table) {
            $table->id('id_unit_kerja_vaksinasi');
            $table->unsignedBigInteger('id_unit_kerja')->unique()->comment('ID unit kerja dari master_unit_kerja SIMPLY2');
            $table->boolean('is_vaksinasi')->default(true)->comment('Apakah unit kerja ini menyediakan pelayanan vaksinasi internasional');
            $table->string('catatan', 255)->nullable();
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
        Schema::dropIfExists('unit_kerja_vaksinasi');
    }
};

