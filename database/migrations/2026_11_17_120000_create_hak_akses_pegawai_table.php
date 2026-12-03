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
        Schema::create('hak_akses_pegawai', function (Blueprint $table) {
            $table->id('id_hak_akses');
            $table->unsignedBigInteger('user_id')->unique()->comment('ID user dari bkkr3927_simply2.users');
            $table->unsignedBigInteger('pegawai_id')->nullable()->comment('ID pegawai dari bkkr3927_simply2.pegawai');
            $table->string('role', 50)->default('Petugas Pelayanan')->comment('Superadmin, Admin, Petugas Pelayanan, Kasir, Logistik, Viewer, Custom');
            $table->boolean('is_superadmin')->default(false)->comment('Apakah akun ini memiliki status Superadmin');
            $table->boolean('is_aktif')->default(true)->comment('Apakah pegawai diizinkan login/mengakses sistem SISOVI');
            
            // Hak Akses Fitur / Modul SISOVI
            $table->boolean('akses_antrian')->default(true)->comment('Akses Antrian & Cetak Tiket');
            $table->boolean('akses_pemeriksaan')->default(true)->comment('Akses Pemeriksaan Kesehatan & Screening');
            $table->boolean('akses_billing')->default(true)->comment('Akses Kode Billing');
            $table->boolean('akses_pembayaran')->default(true)->comment('Akses Kasir & Pembayaran');
            $table->boolean('akses_rekonsiliasi')->default(true)->comment('Akses Rekonsiliasi Pengeluaran');
            $table->boolean('akses_master_pelayanan')->default(false)->comment('Akses Master Pelayanan & Kontrol Unit Kerja');
            $table->boolean('akses_master_screening')->default(false)->comment('Akses Pertanyaan Screening');
            $table->boolean('akses_penerimaan_stok')->default(false)->comment('Akses Penerimaan Stok Vaksin Pusat');
            $table->boolean('akses_mutasi_stok')->default(false)->comment('Akses Mutasi Stok Vaksin');
            $table->boolean('akses_laporan_stok')->default(true)->comment('Akses Dashboard & Laporan Stok Vaksin');
            $table->boolean('akses_kontrol_pegawai')->default(false)->comment('Akses Halaman Kontrol Pegawai & Hak Akses');
            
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
        Schema::dropIfExists('hak_akses_pegawai');
    }
};
