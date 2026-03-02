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
        Schema::create('timetable_slots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon ... 7=Sun
            $table->foreignId('period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_class_id')->constrained('academic_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->enum('slot_type', ['class_teacher', 'subject'])->default('subject');
            $table->string('notes', 500)->nullable();
            $table->timestamps();

            $table->index(['day_of_week', 'academic_class_id', 'section_id'], 'timetable_slots_day_class_section_idx');
            $table->index(['day_of_week', 'teacher_id'], 'timetable_slots_day_teacher_idx');
            $table->index(['day_of_week', 'subject_id'], 'timetable_slots_day_subject_idx');
            $table->unique(['day_of_week', 'period_id', 'academic_class_id', 'section_id'], 'timetable_slots_class_period_unique');
            $table->unique(['day_of_week', 'period_id', 'teacher_id'], 'timetable_slots_teacher_period_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetable_slots');
    }
};

