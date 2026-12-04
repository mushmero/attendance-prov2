<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('device_uid', 100)->unique();
            $table->string('type', 30)->default('kiosk');
            $table->string('location', 150)->nullable();
            $table->json('allowed_methods');
            $table->string('api_token_hash', 64);
            $table->text('hmac_secret')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('last_heartbeat_at')->nullable();
            $table->json('ip_whitelist')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedInteger('geofence_radius_meters')->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
