<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people_credentials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('people_id')->constrained('module_people')->cascadeOnDelete();
            $table->string('credential_type', 30);
            $table->string('credential_uid', 191);
            $table->string('label', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('revoked_at')->nullable();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->timestamps();

            $table->unique(['credential_type', 'credential_uid'], 'idx_people_credentials_type_uid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people_credentials');
    }
};
