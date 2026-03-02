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
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_template_id')
                ->constrained('report_card_templates')
                ->restrictOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->restrictOnDelete();
            $table->foreignId('class_id')->constrained('school_classes')->restrictOnDelete();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->string('term');
            $table->decimal('total_marks', 8, 2)->default(0);
            $table->decimal('obtained_marks', 8, 2)->default(0);
            $table->decimal('percentage', 5, 2)->default(0);
            $table->string('overall_grade')->nullable();
            $table->decimal('attendance_percentage', 5, 2)->nullable();
            $table->text('teacher_remark')->nullable();
            $table->text('principal_remark')->nullable();
            $table->enum('status', ['draft', 'reviewed', 'approved', 'published'])->default('draft');
            $table->foreignId('generated_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamps();

            $table->index(['academic_year_id', 'class_id', 'section_id'], 'report_cards_year_class_section_idx');
            $table->index(['status', 'term'], 'report_cards_status_term_idx');
            $table->index(['student_id', 'academic_year_id'], 'report_cards_student_year_idx');
            $table->index('approved_at');
            $table->unique(['student_id', 'academic_year_id', 'term'], 'report_cards_student_year_term_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_cards');
    }
};

