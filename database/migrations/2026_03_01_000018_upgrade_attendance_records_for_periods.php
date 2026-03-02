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
        if (! Schema::hasTable('attendance_records')) {
            return;
        }

        Schema::table('attendance_records', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance_records', 'marked_at')) {
                $table->timestamp('marked_at')->nullable()->after('remarks');
            }
        });

        if (Schema::hasColumn('attendance_records', 'created_at') && Schema::hasColumn('attendance_records', 'marked_at')) {
            DB::statement('UPDATE attendance_records SET marked_at = created_at WHERE marked_at IS NULL');
        }

        try {
            Schema::table('attendance_records', function (Blueprint $table) {
                $table->index('marked_at', 'attendance_records_marked_at_idx');
            });
        } catch (\Throwable) {
        }

        try {
            Schema::table('attendance_records', function (Blueprint $table) {
                $table->index('status', 'attendance_records_status_idx');
            });
        } catch (\Throwable) {
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('attendance_records')) {
            return;
        }

        try {
            Schema::table('attendance_records', function (Blueprint $table) {
                $table->dropIndex('attendance_records_marked_at_idx');
            });
        } catch (\Throwable) {
        }

        try {
            Schema::table('attendance_records', function (Blueprint $table) {
                $table->dropIndex('attendance_records_status_idx');
            });
        } catch (\Throwable) {
        }

        Schema::table('attendance_records', function (Blueprint $table) {
            if (Schema::hasColumn('attendance_records', 'marked_at')) {
                $table->dropColumn('marked_at');
            }
        });
    }
};

