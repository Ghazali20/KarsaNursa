<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('task_application_id')
                ->constrained('task_applications')
                ->cascadeOnDelete();
            $table->foreignId('task_id')
                ->constrained('tasks')
                ->cascadeOnDelete();
            $table->foreignId('reviewer_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('reviewee_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('reviewer_role', 20);
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['task_application_id', 'reviewer_role'], 'task_reviews_app_role_unique');
            $table->index(['reviewee_id', 'reviewer_role']);
        });

        Schema::table('worker_profiles', function (Blueprint $table): void {
            $table->decimal('rating_avg', 3, 2)->default(0)->after('account_holder_name');
            $table->unsignedInteger('rating_count')->default(0)->after('rating_avg');
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->decimal('rating_avg', 3, 2)->default(0)->after('address');
            $table->unsignedInteger('rating_count')->default(0)->after('rating_avg');
        });

        Schema::table('task_applications', function (Blueprint $table): void {
            $table->timestamp('employer_rated_at')->nullable()->after('proof_submitted_at');
            $table->timestamp('worker_rated_at')->nullable()->after('employer_rated_at');
        });
    }

    public function down(): void
    {
        Schema::table('task_applications', function (Blueprint $table): void {
            $table->dropColumn(['employer_rated_at', 'worker_rated_at']);
        });

        Schema::table('businesses', function (Blueprint $table): void {
            $table->dropColumn(['rating_avg', 'rating_count']);
        });

        Schema::table('worker_profiles', function (Blueprint $table): void {
            $table->dropColumn(['rating_avg', 'rating_count']);
        });

        Schema::dropIfExists('task_reviews');
    }
};
