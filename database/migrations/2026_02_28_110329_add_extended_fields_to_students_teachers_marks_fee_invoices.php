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
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('academic_class_id')->nullable()->after('current_class_id')->constrained('academic_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('academic_class_id')->constrained()->nullOnDelete();
            $table->string('name')->nullable()->after('admission_number');
            $table->string('father_name')->nullable()->after('name');
            $table->string('phone')->nullable()->after('father_name');
            $table->string('status')->default('active')->after('is_active');
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->string('name')->nullable()->after('employee_id');
            $table->string('cnic')->nullable()->after('name');
            $table->string('designation')->nullable()->after('cnic');
            $table->foreignId('salary_profile_id')->nullable()->after('base_salary')->constrained()->nullOnDelete();
            $table->date('joining_date')->nullable()->after('joined_on');
        });

        Schema::table('marks', function (Blueprint $table) {
            $table->foreignId('exam_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('academic_class_id')->nullable()->after('school_class_id')->constrained('academic_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('academic_class_id')->constrained()->nullOnDelete();
            $table->decimal('obtained_marks', 6, 2)->nullable()->after('marks_obtained');
            $table->boolean('is_locked')->default(false)->after('remarks');
        });

        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->unsignedTinyInteger('month')->nullable()->after('invoice_month');
            $table->unsignedSmallInteger('year')->nullable()->after('month');
            $table->decimal('amount_paid', 10, 2)->default(0)->after('amount');
            $table->string('payment_status')->default('unpaid')->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropConstrainedForeignId('academic_class_id');
            $table->dropConstrainedForeignId('section_id');
            $table->dropColumn(['name', 'father_name', 'phone', 'status']);
        });

        Schema::table('teachers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('salary_profile_id');
            $table->dropColumn(['name', 'cnic', 'designation', 'joining_date']);
        });

        Schema::table('marks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exam_id');
            $table->dropConstrainedForeignId('academic_class_id');
            $table->dropConstrainedForeignId('section_id');
            $table->dropColumn(['obtained_marks', 'is_locked']);
        });

        Schema::table('fee_invoices', function (Blueprint $table) {
            $table->dropColumn(['month', 'year', 'amount_paid', 'payment_status']);
        });
    }
};
