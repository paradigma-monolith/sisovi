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
        // 1. Tabel mutasi_stok (Header)
        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->increments('id_mutasi_stok');
            $table->date('tanggal_mutasi')->index();
            $table->string('id_unit_kerja_asal', 50)->index();
            $table->string('id_unit_kerja_tujuan', 50)->index();
            $table->string('no_dokumen', 100);
            $table->text('catatan')->nullable();
            $table->string('status_penerimaan', 30)->default('Diterima')->index();
            $table->unsignedInteger('diterima_by')->nullable();
            $table->dateTime('diterima_at')->nullable()->index();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // 2. Tabel mutasi_stok_detail (Detail item vaksin & kuantitas)
        Schema::create('mutasi_stok_detail', function (Blueprint $table) {
            $table->increments('id_mutasi_stok_detail');
            $table->unsignedInteger('id_mutasi_stok')->index();
            $table->unsignedInteger('id_biaya')->index();
            $table->integer('qty')->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->foreign('id_mutasi_stok')
                ->references('id_mutasi_stok')
                ->on('mutasi_stok')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mutasi_stok_detail');
        Schema::dropIfExists('mutasi_stok');
    }
};
