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
        Schema::table('teacher_assignments', function (Blueprint $table): void {
            if (! Schema::hasColumn('teacher_assignments', 'class_id')) {
                $table->foreignId('class_id')->nullable()->after('teacher_id')->constrained('school_classes')->nullOnDelete();
            }

            if (! Schema::hasColumn('teacher_assignments', 'academic_year_id')) {
                $table->foreignId('academic_year_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('teacher_assignments', 'period_id')) {
                $table->foreignId('period_id')->nullable()->after('academic_year_id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('teacher_assignments', 'day_of_week')) {
                $table->unsignedTinyInteger('day_of_week')->nullable()->after('period_id');
            }
        });

        if (
            Schema::hasColumn('teacher_assignments', 'class_id') &&
            Schema::hasColumn('teacher_assignments', 'academic_class_id') &&
            Schema::hasColumn('teacher_assignments', 'section_id')
        ) {
            $rows = DB::table('teacher_assignments')
                ->select(['id', 'academic_class_id', 'section_id'])
                ->whereNull('class_id')
                ->whereNotNull('academic_class_id')
                ->whereNotNull('section_id')
                ->get();

            foreach ($rows as $row) {
                $classId = DB::table('school_classes')
                    ->where('academic_class_id', $row->academic_class_id)
                    ->where('section_id', $row->section_id)
                    ->value('id');

                if ($classId) {
                    DB::table('teacher_assignments')
                        ->where('id', $row->id)
                        ->update(['class_id' => $classId]);
                }
            }
        }

        if (Schema::hasColumn('teacher_assignments', 'academic_year_id')) {
            $currentAcademicYearId = DB::table('academic_years')
                ->where('is_current', 1)
                ->value('id');

            if ($currentAcademicYearId) {
                DB::table('teacher_assignments')
                    ->whereNull('academic_year_id')
                    ->update(['academic_year_id' => $currentAcademicYearId]);
            }
        }

        Schema::table('teacher_assignments', function (Blueprint $table): void {
            if (! $this->hasIndex('teacher_assignments', 'teacher_assignments_class_id_index') && Schema::hasColumn('teacher_assignments', 'class_id')) {
                $table->index('class_id');
            }

            if (! $this->hasIndex('teacher_assignments', 'teacher_assignments_academic_year_id_index') && Schema::hasColumn('teacher_assignments', 'academic_year_id')) {
                $table->index('academic_year_id');
            }

            if (! $this->hasIndex('teacher_assignments', 'teacher_assignments_period_id_index') && Schema::hasColumn('teacher_assignments', 'period_id')) {
                $table->index('period_id');
            }

            if (! $this->hasIndex('teacher_assignments', 'teacher_assignments_day_of_week_index') && Schema::hasColumn('teacher_assignments', 'day_of_week')) {
                $table->index('day_of_week');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teacher_assignments', function (Blueprint $table): void {
            if ($this->hasIndex('teacher_assignments', 'teacher_assignments_day_of_week_index')) {
                $table->dropIndex('teacher_assignments_day_of_week_index');
            }

            if ($this->hasIndex('teacher_assignments', 'teacher_assignments_period_id_index')) {
                $table->dropIndex('teacher_assignments_period_id_index');
            }

            if ($this->hasIndex('teacher_assignments', 'teacher_assignments_academic_year_id_index')) {
                $table->dropIndex('teacher_assignments_academic_year_id_index');
            }

            if ($this->hasIndex('teacher_assignments', 'teacher_assignments_class_id_index')) {
                $table->dropIndex('teacher_assignments_class_id_index');
            }

            if (Schema::hasColumn('teacher_assignments', 'day_of_week')) {
                $table->dropColumn('day_of_week');
            }

            if (Schema::hasColumn('teacher_assignments', 'period_id')) {
                $table->dropConstrainedForeignId('period_id');
            }

            if (Schema::hasColumn('teacher_assignments', 'academic_year_id')) {
                $table->dropConstrainedForeignId('academic_year_id');
            }

            if (Schema::hasColumn('teacher_assignments', 'class_id')) {
                $table->dropConstrainedForeignId('class_id');
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $rows = DB::select("PRAGMA index_list('{$table}')");
        foreach ($rows as $row) {
            if (($row->name ?? null) === $indexName) {
                return true;
            }
        }

        return false;
    }
};

