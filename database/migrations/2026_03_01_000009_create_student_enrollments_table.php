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
        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $table->string('roll_no')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('student_id');
            $table->index('academic_year_id');
            $table->index('class_id');
            $table->index('section_id');
            $table->unique(['student_id', 'academic_year_id'], 'student_academic_year_unique');
            $table->unique(['academic_year_id', 'class_id', 'section_id', 'roll_no'], 'year_class_section_roll_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('student_enrollments');
    }
};
