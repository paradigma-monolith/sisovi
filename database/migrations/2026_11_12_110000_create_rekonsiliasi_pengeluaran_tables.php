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
        Schema::create('rekonsiliasi_pengeluaran', function (Blueprint $table) {
            $table->increments('id_rekonsiliasi');
            $table->date('tanggal_rekonsiliasi')->index();
            $table->string('id_unit_kerja', 50)->index();
            $table->text('catatan')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();

            $table->unique(['tanggal_rekonsiliasi', 'id_unit_kerja'], 'rekonsiliasi_tanggal_unit_unique');
        });

        Schema::create('rekonsiliasi_pengeluaran_detail', function (Blueprint $table) {
            $table->increments('id_detail');
            $table->unsignedInteger('id_rekonsiliasi')->index();
            $table->unsignedInteger('id_biaya')->index();
            $table->string('nama_layanan_snapshot', 255);
            $table->integer('sisovi_jumlah')->default(0);
            $table->integer('realisasi_jumlah')->default(0);
            $table->integer('selisih')->default(0);
            $table->timestamps();

            $table->foreign('id_rekonsiliasi')
                ->references('id_rekonsiliasi')
                ->on('rekonsiliasi_pengeluaran')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rekonsiliasi_pengeluaran_detail');
        Schema::dropIfExists('rekonsiliasi_pengeluaran');
    }
};

