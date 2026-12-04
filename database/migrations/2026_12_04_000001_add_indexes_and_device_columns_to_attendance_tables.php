<?php

declare(strict_types=1);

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
        Schema::table('module_attendances', function (Blueprint $table): void {
            $table->string('clock_method', 32)->default('kiosk')->after('status');
            $table->string('device_id', 128)->nullable()->after('clock_method');

            $table->index(['people_no', 'clock_in'], 'idx_attendances_people_clock_in');
            $table->index(['created_at', 'status'], 'idx_attendances_created_status');
        });

        Schema::table('module_people', function (Blueprint $table): void {
            $table->index(['people_no', 'user_id'], 'idx_people_no_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('module_attendances', function (Blueprint $table): void {
            $table->dropIndex('idx_attendances_people_clock_in');
            $table->dropIndex('idx_attendances_created_status');
            $table->dropColumn(['clock_method', 'device_id']);
        });

        Schema::table('module_people', function (Blueprint $table): void {
            $table->dropIndex('idx_people_no_user');
        });
    }
};
