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
        Schema::table('teachers', function (Blueprint $table): void {
            if (! Schema::hasColumn('teachers', 'designation')) {
                $table->string('designation')->nullable()->after('employee_id');
            }

            if (! Schema::hasColumn('teachers', 'qualification')) {
                $table->string('qualification')->nullable()->after('designation');
            }

            if (! Schema::hasColumn('teachers', 'specialization')) {
                $table->string('specialization')->nullable()->after('qualification');
            }

            if (! Schema::hasColumn('teachers', 'joining_date')) {
                $table->date('joining_date')->nullable()->after('phone');
            }

            if (! Schema::hasColumn('teachers', 'status')) {
                $table->enum('status', ['active', 'inactive'])->default('active')->after('joining_date');
            }

            if (! Schema::hasColumn('teachers', 'profile_photo')) {
                $table->string('profile_photo')->nullable()->after('status');
            }
        });

        if (Schema::hasColumn('teachers', 'status') && Schema::hasColumn('teachers', 'is_active')) {
            DB::table('teachers')
                ->where('is_active', 0)
                ->update(['status' => 'inactive']);
        }

        Schema::table('teachers', function (Blueprint $table): void {
            if (! $this->hasIndex('teachers', 'teachers_employee_id_index') && ! $this->hasIndex('teachers', 'teachers_employee_id_unique')) {
                $table->index('employee_id');
            }

            if (! $this->hasIndex('teachers', 'teachers_status_index') && Schema::hasColumn('teachers', 'status')) {
                $table->index('status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('teachers', function (Blueprint $table): void {
            if ($this->hasIndex('teachers', 'teachers_status_index')) {
                $table->dropIndex('teachers_status_index');
            }

            if ($this->hasIndex('teachers', 'teachers_employee_id_index')) {
                $table->dropIndex('teachers_employee_id_index');
            }

            $dropColumns = [];
            foreach (['qualification', 'specialization', 'status', 'profile_photo'] as $column) {
                if (Schema::hasColumn('teachers', $column)) {
                    $dropColumns[] = $column;
                }
            }

            if ($dropColumns !== []) {
                $table->dropColumn($dropColumns);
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

