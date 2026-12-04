<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('module_attendances', function (Blueprint $table): void {
            $table->foreignId('shift_id')
                ->nullable()
                ->after('people_no')
                ->constrained('shifts')
                ->nullOnDelete();
            $table->dateTime('scheduled_in')->nullable()->after('shift_id');
            $table->dateTime('scheduled_out')->nullable()->after('scheduled_in');
            $table->unsignedInteger('late_minutes')->default(0)->after('status');
            $table->unsignedInteger('early_leave_minutes')->default(0)->after('late_minutes');
            $table->unsignedInteger('worked_minutes')->default(0)->after('early_leave_minutes');
            $table->unsignedInteger('overtime_minutes')->default(0)->after('worked_minutes');
            $table->boolean('is_holiday')->default(false)->after('overtime_minutes');
        });
    }

    public function down(): void
    {
        Schema::table('module_attendances', function (Blueprint $table): void {
            $table->dropForeign(['shift_id']);
            $table->dropColumn([
                'shift_id',
                'scheduled_in',
                'scheduled_out',
                'late_minutes',
                'early_leave_minutes',
                'worked_minutes',
                'overtime_minutes',
                'is_holiday',
            ]);
        });
    }
};
