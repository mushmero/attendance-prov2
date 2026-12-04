<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->date('holiday_date');
            $table->string('country_code', 10)->nullable();
            $table->string('state', 100)->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->boolean('is_paid')->default(true);
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->timestamps();

            $table->index(['holiday_date', 'country_code', 'state'], 'idx_holidays_date_location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
