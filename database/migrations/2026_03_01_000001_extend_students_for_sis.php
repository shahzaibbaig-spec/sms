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
        if (! Schema::hasTable('students')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'admission_no')) {
                $table->string('admission_no')->nullable()->after('admission_number');
            }

            if (! Schema::hasColumn('students', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('last_name');
            }

            if (! Schema::hasColumn('students', 'gender')) {
                $table->string('gender', 20)->nullable()->after('date_of_birth');
            }

            if (! Schema::hasColumn('students', 'admission_date')) {
                $table->date('admission_date')->nullable()->after('gender');
            }

            if (! Schema::hasColumn('students', 'nationality')) {
                $table->string('nationality', 100)->nullable()->after('admission_date');
            }

            if (! Schema::hasColumn('students', 'religion')) {
                $table->string('religion', 100)->nullable()->after('nationality');
            }

            if (! Schema::hasColumn('students', 'class_id')) {
                $table->foreignId('class_id')->nullable()->after('current_class_id')->constrained('school_classes')->nullOnDelete();
            }
        });

        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'admission_no')) {
                $table->unique('admission_no');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('students')) {
            return;
        }

        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'admission_no')) {
                $table->dropUnique(['admission_no']);
            }

            if (Schema::hasColumn('students', 'class_id')) {
                $table->dropConstrainedForeignId('class_id');
            }

        });

        Schema::table('students', function (Blueprint $table) {
            $columns = [
                'admission_no',
                'date_of_birth',
                'gender',
                'admission_date',
                'nationality',
                'religion',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('students', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
