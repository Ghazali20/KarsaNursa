<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_applications', function (Blueprint $table): void {
            $table->timestamp('start_reminder_sent_at')->nullable()->after('worker_rated_at');
        });
    }

    public function down(): void
    {
        Schema::table('task_applications', function (Blueprint $table): void {
            $table->dropColumn('start_reminder_sent_at');
        });
    }
};
