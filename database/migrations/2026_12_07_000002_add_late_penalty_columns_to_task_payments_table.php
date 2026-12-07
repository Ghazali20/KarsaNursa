<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_payments', function (Blueprint $table): void {
            $table->unsignedInteger('base_wage')->default(0)->after('task_application_id');
            $table->unsignedInteger('late_minutes')->default(0)->after('base_wage');
            $table->unsignedTinyInteger('late_penalty_percent')->default(0)->after('late_minutes');
            $table->unsignedInteger('late_penalty_amount')->default(0)->after('late_penalty_percent');
        });
    }

    public function down(): void
    {
        Schema::table('task_payments', function (Blueprint $table): void {
            $table->dropColumn([
                'base_wage',
                'late_minutes',
                'late_penalty_percent',
                'late_penalty_amount',
            ]);
        });
    }
};
