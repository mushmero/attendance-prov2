<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('module_people', function (Blueprint $table): void {
            $table->foreignId('branch_id')
                ->nullable()
                ->after('unit_id')
                ->constrained('branches')
                ->nullOnDelete();

            $table->foreignId('supervisor_id')
                ->nullable()
                ->after('branch_id')
                ->constrained('module_people')
                ->nullOnDelete();

            $table->foreignId('account_user_id')
                ->nullable()
                ->unique()
                ->after('supervisor_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->string('employment_status', 20)
                ->default('active')
                ->after('account_user_id');

            $table->date('joined_at')
                ->nullable()
                ->after('employment_status');
        });
    }

    public function down(): void
    {
        Schema::table('module_people', function (Blueprint $table): void {
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['supervisor_id']);
            $table->dropForeign(['account_user_id']);
            $table->dropColumn([
                'branch_id',
                'supervisor_id',
                'account_user_id',
                'employment_status',
                'joined_at',
            ]);
        });
    }
};
