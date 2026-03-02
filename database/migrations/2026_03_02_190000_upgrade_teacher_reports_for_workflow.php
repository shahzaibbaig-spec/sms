<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('teacher_reports')) {
            return;
        }

        Schema::table('teacher_reports', function (Blueprint $table): void {
            if (! Schema::hasColumn('teacher_reports', 'student_id')) {
                $table->foreignId('student_id')->nullable()->constrained()->nullOnDelete();
                $table->index('student_id');
            }

            if (! Schema::hasColumn('teacher_reports', 'report_date')) {
                $table->date('report_date')->nullable();
                $table->index('report_date');
            }

            if (! Schema::hasColumn('teacher_reports', 'workflow_status')) {
                $table->enum('workflow_status', ['draft', 'submitted', 'approved'])->default('draft');
                $table->index('workflow_status');
            }

            if (! Schema::hasColumn('teacher_reports', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->index('approved_by');
            }

            if (! Schema::hasColumn('teacher_reports', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }

            if (! Schema::hasColumn('teacher_reports', 'principal_comments')) {
                $table->text('principal_comments')->nullable();
            }
        });

        if (Schema::hasColumn('teacher_reports', 'report_date')) {
            DB::statement("UPDATE teacher_reports SET report_date = date(COALESCE(submitted_at, created_at, CURRENT_TIMESTAMP)) WHERE report_date IS NULL");
        }

        if (Schema::hasColumn('teacher_reports', 'workflow_status')) {
            DB::statement("UPDATE teacher_reports SET workflow_status = CASE WHEN status = 'submitted' THEN 'submitted' ELSE 'draft' END WHERE workflow_status IS NULL OR workflow_status = ''");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('teacher_reports')) {
            return;
        }

        Schema::table('teacher_reports', function (Blueprint $table): void {
            if (Schema::hasColumn('teacher_reports', 'principal_comments')) {
                $table->dropColumn('principal_comments');
            }

            if (Schema::hasColumn('teacher_reports', 'approved_at')) {
                $table->dropColumn('approved_at');
            }

            if (Schema::hasColumn('teacher_reports', 'approved_by')) {
                $table->dropIndex(['approved_by']);
                $table->dropConstrainedForeignId('approved_by');
            }

            if (Schema::hasColumn('teacher_reports', 'workflow_status')) {
                $table->dropIndex(['workflow_status']);
                $table->dropColumn('workflow_status');
            }

            if (Schema::hasColumn('teacher_reports', 'report_date')) {
                $table->dropIndex(['report_date']);
                $table->dropColumn('report_date');
            }

            if (Schema::hasColumn('teacher_reports', 'student_id')) {
                $table->dropIndex(['student_id']);
                $table->dropConstrainedForeignId('student_id');
            }
        });
    }
};

