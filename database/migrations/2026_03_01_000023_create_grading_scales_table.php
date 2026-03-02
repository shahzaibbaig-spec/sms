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
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('min_percentage', 5, 2);
            $table->decimal('max_percentage', 5, 2);
            $table->string('grade');
            $table->decimal('gpa', 3, 2)->nullable();
            $table->timestamps();

            $table->index('grade');
            $table->index(['name', 'min_percentage', 'max_percentage'], 'grading_scales_name_range_idx');
            $table->unique(['name', 'grade', 'min_percentage', 'max_percentage'], 'grading_scales_unique_rule');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grading_scales');
    }
};

