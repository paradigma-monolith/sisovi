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
        Schema::table('panggilan', function (Blueprint $table) {
            if (!Schema::hasColumn('panggilan', 'id_pendaftaran')) {
                $table->unsignedBigInteger('id_pendaftaran')->nullable()->after('id_panggilan');
            }
            if (!Schema::hasColumn('panggilan', 'dilayani_oleh')) {
                $table->string('dilayani_oleh')->nullable()->after('nama_pengguna_jasa');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panggilan', function (Blueprint $table) {
            $table->dropColumn(['id_pendaftaran', 'dilayani_oleh']);
        });
    }
};

