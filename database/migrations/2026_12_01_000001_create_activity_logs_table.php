<?php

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
        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $table) {
                $table->id();
                $table->string('log_code')->nullable()->unique();
                $table->string('category')->default('system');
                $table->string('title')->nullable();
                $table->string('description');
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('actor_name')->default('Sistem');
                $table->string('subject_type')->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->boolean('is_sensitive')->default(false);
                $table->string('ip_address')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });

            return;
        }

        Schema::table('activity_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('activity_logs', 'log_code')) {
                $table->string('log_code')->nullable()->unique()->after('id');
            }
            if (! Schema::hasColumn('activity_logs', 'category')) {
                $table->string('category')->default('system')->after('log_code');
            }
            if (! Schema::hasColumn('activity_logs', 'title')) {
                $table->string('title')->nullable()->after('category');
            }
            if (! Schema::hasColumn('activity_logs', 'actor_id')) {
                $table->foreignId('actor_id')->nullable()->after('description')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('activity_logs', 'actor_name')) {
                $table->string('actor_name')->default('Sistem')->after('actor_id');
            }
            if (! Schema::hasColumn('activity_logs', 'is_sensitive')) {
                $table->boolean('is_sensitive')->default(false)->after('subject_id');
            }
            if (! Schema::hasColumn('activity_logs', 'metadata')) {
                $table->json('metadata')->nullable()->after('ip_address');
            }
            if (Schema::hasColumn('activity_logs', 'user_name_snapshot')) {
                $table->string('user_name_snapshot')->nullable()->change();
            }
            if (Schema::hasColumn('activity_logs', 'user_role_snapshot')) {
                $table->string('user_role_snapshot', 30)->nullable()->change();
            }
            if (Schema::hasColumn('activity_logs', 'action')) {
                $table->string('action', 100)->nullable()->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
