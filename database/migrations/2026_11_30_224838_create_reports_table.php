
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();

            // Jenis laporan: user_report atau work_dispute.
            $table->string('type', 30)->index();

            // Identitas pelapor.
            $table->foreignId('reporter_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('reporter_name_snapshot', 255);
            $table->string('reporter_role_snapshot', 30);

            // Pihak yang dilaporkan atau menjadi lawan sengketa.
            $table->foreignId('reported_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('reported_user_name_snapshot', 255)->nullable();

            // Relasi pekerjaan, jika laporan berupa sengketa pekerjaan.
            $table->foreignId('task_application_id')
                ->nullable()
                ->constrained('task_applications')
                ->nullOnDelete();

            // Snapshot agar riwayat tetap terbaca jika data asal terhapus.
            $table->string('task_title_snapshot', 150)->nullable();
            $table->unsignedBigInteger('worker_id_snapshot')->nullable();
            $table->string('worker_name_snapshot', 255)->nullable();
            $table->unsignedBigInteger('employer_id_snapshot')->nullable();
            $table->string('employer_name_snapshot', 255)->nullable();
            $table->unsignedBigInteger('payment_amount_snapshot')->nullable();

            // Isi pengaduan.
            $table->string('category', 50);
            $table->string('subject', 150);
            $table->text('description');

            // Status: pending, in_progress, resolved, rejected.
            $table->string('status', 30)->default('pending')->index();

            // Admin yang menangani laporan.
            $table->foreignId('assigned_admin_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('admin_resolution_note')->nullable();
            $table->timestamp('resolved_at')->nullable();

            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
