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
        Schema::table('school_classes', function (Blueprint $table) {
            $table->foreignId('academic_class_id')->nullable()->after('id')->constrained('academic_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('academic_class_id')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('academic_class_id');
            $table->dropConstrainedForeignId('section_id');
        });
    }
};
