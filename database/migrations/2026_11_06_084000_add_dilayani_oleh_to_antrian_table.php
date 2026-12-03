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
        Schema::table('antrian', function (Blueprint $table) {
            if (!Schema::hasColumn('antrian', 'dilayani_oleh')) {
                $table->string('dilayani_oleh')->nullable()->after('loket');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('antrian', function (Blueprint $table) {
            if (Schema::hasColumn('antrian', 'dilayani_oleh')) {
                $table->dropColumn('dilayani_oleh');
            }
        });
    }
};

