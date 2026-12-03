<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('panggilan', function (Blueprint $table) {
            if (!Schema::hasColumn('panggilan', 'loket')) {
                $table->string('loket', 50)->nullable()->after('nama_pengguna_jasa');
            }
        });

        // Set default loket 'pemkes' untuk panggilan yang sudah ada sebelumnya
        DB::table('panggilan')->whereNull('loket')->update(['loket' => 'pemkes']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panggilan', function (Blueprint $table) {
            if (Schema::hasColumn('panggilan', 'loket')) {
                $table->dropColumn('loket');
            }
        });
    }
};

