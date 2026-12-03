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
        Schema::table('pemeriksaan_kesehatan', function (Blueprint $table) {
            if (!Schema::hasColumn('pemeriksaan_kesehatan', 'sistol')) {
                $table->integer('sistol')->nullable()->after('id_petugas');
            }
            if (!Schema::hasColumn('pemeriksaan_kesehatan', 'diastol')) {
                $table->integer('diastol')->nullable()->after('sistol');
            }
            if (!Schema::hasColumn('pemeriksaan_kesehatan', 'suhu')) {
                $table->decimal('suhu', 4, 1)->nullable()->after('diastol');
            }
            if (!Schema::hasColumn('pemeriksaan_kesehatan', 'heartrate')) {
                $table->integer('heartrate')->nullable()->after('suhu');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pemeriksaan_kesehatan', function (Blueprint $table) {
            $table->dropColumn(['sistol', 'diastol', 'suhu', 'heartrate']);
        });
    }
};

