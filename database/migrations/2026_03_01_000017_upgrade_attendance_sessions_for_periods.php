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
        if (! Schema::hasTable('attendance_sessions')) {
            return;
        }

        Schema::table('attendance_sessions', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance_sessions', 'attendance_date')) {
                $table->date('attendance_date')->nullable()->after('date');
            }

            if (! Schema::hasColumn('attendance_sessions', 'period_id')) {
                $table->foreignId('period_id')->nullable()->after('id')->constrained('periods')->nullOnDelete();
            }

            if (! Schema::hasColumn('attendance_sessions', 'class_id')) {
                $table->foreignId('class_id')->nullable()->after('period_id')->constrained('school_classes')->nullOnDelete();
            }

            if (! Schema::hasColumn('attendance_sessions', 'subject_id')) {
                $table->foreignId('subject_id')->nullable()->after('section_id')->constrained()->nullOnDelete();
            }

            if (! Schema::hasColumn('attendance_sessions', 'teacher_id')) {
                $table->foreignId('teacher_id')->nullable()->after('subject_id')->constrained('teachers')->nullOnDelete();
            }

            if (! Schema::hasColumn('attendance_sessions', 'status')) {
                $table->enum('status', ['draft', 'submitted', 'locked'])->default('draft')->after('teacher_id');
            }

            if (! Schema::hasColumn('attendance_sessions', 'submitted_at')) {
                $table->timestamp('submitted_at')->nullable()->after('status');
            }

            if (! Schema::hasColumn('attendance_sessions', 'locked_at')) {
                $table->timestamp('locked_at')->nullable()->after('submitted_at');
            }

            if (! Schema::hasColumn('attendance_sessions', 'locked_by')) {
                $table->foreignId('locked_by')->nullable()->after('locked_at')->constrained('users')->nullOnDelete();
            }
        });

        // Copy legacy values to new columns to keep existing data usable.
        if (Schema::hasColumn('attendance_sessions', 'date') && Schema::hasColumn('attendance_sessions', 'attendance_date')) {
            DB::statement('UPDATE attendance_sessions SET attendance_date = date WHERE attendance_date IS NULL');
        }

        if (Schema::hasColumn('attendance_sessions', 'taken_by_teacher_id') && Schema::hasColumn('attendance_sessions', 'teacher_id')) {
            DB::statement('UPDATE attendance_sessions SET teacher_id = taken_by_teacher_id WHERE teacher_id IS NULL');
        }

        if (Schema::hasColumn('attendance_sessions', 'is_locked') && Schema::hasColumn('attendance_sessions', 'status')) {
            DB::table('attendance_sessions')
                ->where('is_locked', true)
                ->update([
                    'status' => 'locked',
                    'submitted_at' => DB::raw('COALESCE(submitted_at, updated_at, created_at)'),
                    'locked_at' => DB::raw('COALESCE(locked_at, updated_at, created_at)'),
                ]);
        }

        if (
            Schema::hasColumn('attendance_sessions', 'academic_class_id') &&
            Schema::hasColumn('attendance_sessions', 'section_id') &&
            Schema::hasColumn('attendance_sessions', 'class_id')
        ) {
            $legacyRows = DB::table('attendance_sessions')
                ->select(['id', 'academic_class_id', 'section_id'])
                ->whereNull('class_id')
                ->whereNotNull('academic_class_id')
                ->whereNotNull('section_id')
                ->get();

            foreach ($legacyRows as $legacyRow) {
                $schoolClassId = DB::table('school_classes')
                    ->where('academic_class_id', $legacyRow->academic_class_id)
                    ->where('section_id', $legacyRow->section_id)
                    ->value('id');

                if ($schoolClassId) {
                    DB::table('attendance_sessions')
                        ->where('id', $legacyRow->id)
                        ->update(['class_id' => $schoolClassId]);
                }
            }
        }

        // Drop old "one session per day" unique to allow period-by-period sessions.
        try {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropUnique('attendance_sessions_academic_class_id_section_id_date_unique');
            });
        } catch (\Throwable) {
            // Ignore if the index name differs between database engines.
        }

        $this->addIndexSafely('attendance_sessions', function (Blueprint $table): void {
            $table->index('attendance_date', 'attendance_sessions_attendance_date_idx');
        });
        $this->addIndexSafely('attendance_sessions', function (Blueprint $table): void {
            $table->index(['class_id', 'section_id'], 'attendance_sessions_class_section_idx');
        });
        $this->addIndexSafely('attendance_sessions', function (Blueprint $table): void {
            $table->index(['teacher_id', 'attendance_date'], 'attendance_sessions_teacher_date_idx');
        });
        $this->addIndexSafely('attendance_sessions', function (Blueprint $table): void {
            $table->index('status', 'attendance_sessions_status_idx');
        });
        $this->addIndexSafely('attendance_sessions', function (Blueprint $table): void {
            $table->unique(
                ['attendance_date', 'period_id', 'class_id', 'section_id', 'subject_id'],
                'attendance_sessions_period_slot_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('attendance_sessions')) {
            return;
        }

        try {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->dropUnique('attendance_sessions_period_slot_unique');
            });
        } catch (\Throwable) {
        }

        $this->dropIndexSafely('attendance_sessions', 'attendance_sessions_attendance_date_idx');
        $this->dropIndexSafely('attendance_sessions', 'attendance_sessions_class_section_idx');
        $this->dropIndexSafely('attendance_sessions', 'attendance_sessions_teacher_date_idx');
        $this->dropIndexSafely('attendance_sessions', 'attendance_sessions_status_idx');

        Schema::table('attendance_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('attendance_sessions', 'locked_by')) {
                $table->dropConstrainedForeignId('locked_by');
            }

            if (Schema::hasColumn('attendance_sessions', 'teacher_id')) {
                $table->dropConstrainedForeignId('teacher_id');
            }

            if (Schema::hasColumn('attendance_sessions', 'subject_id')) {
                $table->dropConstrainedForeignId('subject_id');
            }

            if (Schema::hasColumn('attendance_sessions', 'class_id')) {
                $table->dropConstrainedForeignId('class_id');
            }

            if (Schema::hasColumn('attendance_sessions', 'period_id')) {
                $table->dropConstrainedForeignId('period_id');
            }

            if (Schema::hasColumn('attendance_sessions', 'attendance_date')) {
                $table->dropColumn('attendance_date');
            }

            if (Schema::hasColumn('attendance_sessions', 'status')) {
                $table->dropColumn('status');
            }

            if (Schema::hasColumn('attendance_sessions', 'submitted_at')) {
                $table->dropColumn('submitted_at');
            }

            if (Schema::hasColumn('attendance_sessions', 'locked_at')) {
                $table->dropColumn('locked_at');
            }
        });

        // Restore legacy unique index for old daily session behavior.
        try {
            Schema::table('attendance_sessions', function (Blueprint $table) {
                $table->unique(['academic_class_id', 'section_id', 'date']);
            });
        } catch (\Throwable) {
        }
    }

    private function addIndexSafely(string $tableName, \Closure $callback): void
    {
        try {
            Schema::table($tableName, $callback);
        } catch (\Throwable) {
            // Ignore duplicate/engine-specific index errors.
        }
    }

    private function dropIndexSafely(string $tableName, string $indexName): void
    {
        try {
            Schema::table($tableName, function (Blueprint $table) use ($indexName): void {
                $table->dropIndex($indexName);
            });
        } catch (\Throwable) {
            // Ignore if index is missing.
        }
    }
};
