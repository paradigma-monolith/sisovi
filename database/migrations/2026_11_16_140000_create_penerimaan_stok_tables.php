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
        // 1. Tabel penerimaan_stok (Header)
        Schema::create('penerimaan_stok', function (Blueprint $table) {
            $table->increments('id_penerimaan_stok');
            $table->date('tanggal_penerimaan')->index();
            $table->string('id_unit_kerja', 50)->index();
            $table->string('no_dokumen', 100);
            $table->string('sumber_penerimaan', 100)->index();
            $table->text('catatan')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
        });

        // 2. Tabel penerimaan_stok_detail (Detail item vaksin & kuantitas)
        Schema::create('penerimaan_stok_detail', function (Blueprint $table) {
            $table->increments('id_penerimaan_stok_detail');
            $table->unsignedInteger('id_penerimaan_stok')->index();
            $table->unsignedInteger('id_biaya')->index();
            $table->integer('qty')->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamps();

            $table->foreign('id_penerimaan_stok')
                ->references('id_penerimaan_stok')
                ->on('penerimaan_stok')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penerimaan_stok_detail');
        Schema::dropIfExists('penerimaan_stok');
    }
};
