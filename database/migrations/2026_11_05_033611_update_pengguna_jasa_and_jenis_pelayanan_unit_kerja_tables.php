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
        // 1. Hapus kolom id_unit_kerja dari pengguna_jasa
        Schema::table('pengguna_jasa', function (Blueprint $table) {
            if (Schema::hasColumn('pengguna_jasa', 'id_unit_kerja')) {
                $table->dropColumn('id_unit_kerja');
            }
        });

        // 2. Lepas foreign key lama di pengguna_jasa_pelayanan sebelum rename tabel
        Schema::table('pengguna_jasa_pelayanan', function (Blueprint $table) {
            $table->dropForeign('pengguna_jasa_pelayanan_id_pelayanan_unit_kerja_foreign');
        });

        // 3. Ganti nama tabel pelayanan_unit_kerja menjadi jenis_pelayanan_unit_kerja
        Schema::rename('pelayanan_unit_kerja', 'jenis_pelayanan_unit_kerja');

        // 4. Ubah id_pelayanan_unit_kerja menjadi id_jenis_pelayanan_unit_kerja pada tabel jenis_pelayanan_unit_kerja
        Schema::table('jenis_pelayanan_unit_kerja', function (Blueprint $table) {
            $table->renameColumn('id_pelayanan_unit_kerja', 'id_jenis_pelayanan_unit_kerja');
        });

        // 5. Ubah id_pelayanan_unit_kerja menjadi id_jenis_pelayanan_unit_kerja pada tabel pengguna_jasa_pelayanan dan buat foreign key baru
        Schema::table('pengguna_jasa_pelayanan', function (Blueprint $table) {
            $table->renameColumn('id_pelayanan_unit_kerja', 'id_jenis_pelayanan_unit_kerja');
            $table->foreign('id_jenis_pelayanan_unit_kerja')
                ->references('id_jenis_pelayanan_unit_kerja')
                ->on('jenis_pelayanan_unit_kerja');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Lepas foreign key baru di pengguna_jasa_pelayanan
        Schema::table('pengguna_jasa_pelayanan', function (Blueprint $table) {
            $table->dropForeign(['id_jenis_pelayanan_unit_kerja']);
            $table->renameColumn('id_jenis_pelayanan_unit_kerja', 'id_pelayanan_unit_kerja');
        });

        // 2. Kembalikan nama primary key di jenis_pelayanan_unit_kerja
        Schema::table('jenis_pelayanan_unit_kerja', function (Blueprint $table) {
            $table->renameColumn('id_jenis_pelayanan_unit_kerja', 'id_pelayanan_unit_kerja');
        });

        // 3. Kembalikan nama tabel ke pelayanan_unit_kerja
        Schema::rename('jenis_pelayanan_unit_kerja', 'pelayanan_unit_kerja');

        // 4. Buat ulang foreign key lama di pengguna_jasa_pelayanan
        Schema::table('pengguna_jasa_pelayanan', function (Blueprint $table) {
            $table->foreign('id_pelayanan_unit_kerja')
                ->references('id_pelayanan_unit_kerja')
                ->on('pelayanan_unit_kerja');
        });

        // 5. Kembalikan kolom id_unit_kerja di pengguna_jasa
        Schema::table('pengguna_jasa', function (Blueprint $table) {
            $table->unsignedBigInteger('id_unit_kerja')->nullable()->after('id_pengguna_jasa');
        });
    }
};
