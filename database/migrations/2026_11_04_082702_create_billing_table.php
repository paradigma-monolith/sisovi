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
        Schema::create('billing', function (Blueprint $table) {
            $table->id('id_billing');
            $table->foreignId('id_pendaftaran')->constrained('pendaftaran', 'id_pendaftaran')->cascadeOnDelete();
            $table->string('kode_billing')->unique();
            $table->decimal('total_biaya', 12, 2);
            $table->enum('status_pembayaran', ['belum_dibayar', 'sudah_dibayar', 'pengembalian_dana'])->default('belum_dibayar');
            $table->enum('metode_pembayaran', ['tunai', 'qris'])->nullable();
            $table->unsignedBigInteger('id_petugas_billing')->nullable();
            $table->unsignedBigInteger('id_petugas_kasir')->nullable();
            $table->dateTime('tanggal_tagihan');
            $table->dateTime('tanggal_bayar')->nullable();
            $table->text('catatan')->nullable()->comment('Keterangan pengembalian dana');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('billing');
    }
};
