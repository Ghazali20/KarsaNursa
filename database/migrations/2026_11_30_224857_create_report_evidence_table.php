
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_evidences', function (Blueprint $table) {
            $table->id();

            // Bukti terhubung ke laporan.
            $table->foreignId('report_id')
                ->constrained('reports')
                ->cascadeOnDelete();

            // Pengunggah bukti.
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('uploader_name_snapshot', 255);

            // Lokasi penyimpanan file privat.
            $table->string('disk', 30)->default('local');
            $table->string('file_path');
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');

            $table->text('caption')->nullable();

            $table->timestamps();

            $table->index('report_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_evidences');
    }
};
