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
        Schema::create('report_card_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->enum('grading_scale_type', ['percentage', 'grade', 'gpa', 'custom'])->default('percentage');
            $table->boolean('show_attendance')->default(true);
            $table->boolean('show_teacher_remarks')->default(true);
            $table->boolean('show_principal_signature')->default(true);
            $table->json('layout_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('grading_scale_type');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('report_card_templates');
    }
};

