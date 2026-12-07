<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_payments', function (Blueprint $table) {
            $table->string('status', 50)->default('pending_employer_transfer')->change();
            $table->unsignedBigInteger('admin_fee')->default(0)->after('amount');
            $table->unsignedBigInteger('total_paid_by_employer')->default(0)->after('admin_fee');
            $table->string('employer_transfer_proof_path')->nullable()->after('total_paid_by_employer');
            $table->timestamp('admin_validated_at')->nullable()->after('employer_transfer_proof_path');
            $table->foreignId('validated_by')->nullable()->after('admin_validated_at')->constrained('users')->nullOnDelete();
            $table->string('admin_disbursement_proof_path')->nullable()->after('validated_by');
            $table->timestamp('disbursed_at')->nullable()->after('admin_disbursement_proof_path');
            $table->text('validation_note')->nullable()->after('disbursed_at');
        });
    }

    public function down(): void
    {
        Schema::table('task_payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('validated_by');
            $table->dropColumn([
                'admin_fee',
                'total_paid_by_employer',
                'employer_transfer_proof_path',
                'admin_validated_at',
                'admin_disbursement_proof_path',
                'disbursed_at',
                'validation_note',
            ]);
        });
    }
};
