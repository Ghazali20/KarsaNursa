
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_actions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('report_id')
                ->constrained('reports')
                ->cascadeOnDelete();

            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('admin_name_snapshot', 255);

            // Contoh: assigned, status_changed, note_added,
            // resolved, rejected.
            $table->string('action', 30);

            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();

            $table->text('note')->nullable();

            $table->timestamps();

            $table->index(['report_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_actions');
    }
};
