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
        if (!Schema::hasTable('petugas')) {
            Schema::create('petugas', function (Blueprint $table) {
                $table->id('id_petugas');
                $table->unsignedBigInteger('user_id')->unique();
                $table->unsignedBigInteger('pegawai_id')->nullable()->index();
                $table->string('nip', 50)->nullable()->index();
                $table->string('nama', 255)->nullable();
                $table->string('foto_profil', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('petugas');
    }
};

