<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('activity_logs')) {
            return;
        }

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();

            // Admin atau pengguna yang melakukan aktivitas.
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('user_name_snapshot');
            $table->string('user_role_snapshot', 30);

            // Jenis tindakan yang dilakukan.
            $table->string('action', 100)->index();

            // Data yang menjadi objek aktivitas.
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('subject_name_snapshot')->nullable();

            // Penjelasan dan perubahan data.
            $table->text('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();

            // Informasi teknis aktivitas.
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            $table->timestamps();

            // Mempermudah pencarian berdasarkan objek.
            $table->index(['subject_type', 'subject_id']);

            // Mempermudah pencarian riwayat per pengguna.
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
