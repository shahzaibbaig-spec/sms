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
        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salary_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('gross', 10, 2);
            $table->decimal('deductions', 10, 2)->default(0);
            $table->decimal('net', 10, 2);
            $table->string('status')->default('generated');
            $table->timestamps();

            $table->unique(['payroll_run_id', 'teacher_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payroll_items');
    }
};
