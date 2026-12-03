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
        Schema::table('pengambilan_icv', function (Blueprint $table) {
            if (!Schema::hasColumn('pengambilan_icv', 'jenis_icv')) {
                $table->string('jenis_icv', 100)->nullable()->after('id_pendaftaran');
            }
            if (!Schema::hasColumn('pengambilan_icv', 'nomor_buku_icv')) {
                $table->string('nomor_buku_icv')->nullable()->after('nomor_sertifikat_icv');
            }
            if (!Schema::hasColumn('pengambilan_icv', 'tanggal_diambil')) {
                $table->dateTime('tanggal_diambil')->nullable()->after('status_ambil');
            }
            if (!Schema::hasColumn('pengambilan_icv', 'catatan')) {
                $table->text('catatan')->nullable()->after('id_petugas');
            }
        });

        Schema::table('hak_akses_pegawai', function (Blueprint $table) {
            if (!Schema::hasColumn('hak_akses_pegawai', 'akses_icv')) {
                $table->boolean('akses_icv')->default(true)->after('akses_pembayaran')->comment('Akses Input & Pengambilan ICV');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pengambilan_icv', function (Blueprint $table) {
            $cols = array_filter(
                ['jenis_icv', 'nomor_buku_icv', 'tanggal_diambil', 'catatan'],
                fn (string $col) => Schema::hasColumn('pengambilan_icv', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('hak_akses_pegawai', function (Blueprint $table) {
            if (Schema::hasColumn('hak_akses_pegawai', 'akses_icv')) {
                $table->dropColumn('akses_icv');
            }
        });
    }
};
