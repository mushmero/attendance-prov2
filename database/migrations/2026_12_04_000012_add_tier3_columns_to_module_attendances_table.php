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
            $table->string('idempotency_key', 64)->nullable()->unique()->after('device_id');
            $table->decimal('latitude', 10, 7)->nullable()->after('idempotency_key');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->json('metadata')->nullable()->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('module_attendances', function (Blueprint $table): void {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn(['idempotency_key', 'latitude', 'longitude', 'metadata']);
        });
    }
};
