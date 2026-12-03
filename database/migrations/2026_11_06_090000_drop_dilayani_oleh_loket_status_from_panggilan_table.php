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
            $columnsToDrop = [];
            if (Schema::hasColumn('panggilan', 'dilayani_oleh')) {
                $columnsToDrop[] = 'dilayani_oleh';
            }
            if (Schema::hasColumn('panggilan', 'loket')) {
                $columnsToDrop[] = 'loket';
            }
            if (Schema::hasColumn('panggilan', 'status')) {
                $columnsToDrop[] = 'status';
            }
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('panggilan', function (Blueprint $table) {
            $table->string('dilayani_oleh')->nullable();
            $table->string('loket')->nullable();
            $table->string('status')->default('1');
        });
    }
};

