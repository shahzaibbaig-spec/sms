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
        Schema::create('lesson_planner_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role_context', 20); // teacher|principal
            $table->string('plan_type', 20); // single|pbl|custom
            $table->string('grade', 120);
            $table->json('request_payload');
            $table->longText('lesson_plan');
            $table->json('grounding_chunks')->nullable();
            $table->string('logo_path')->nullable();
            $table->json('presentation_slides')->nullable();
            $table->boolean('presentation_with_images')->default(true);
            $table->string('quiz_type', 80)->nullable();
            $table->longText('quiz_text')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'role_context'], 'lesson_planner_entries_user_role_idx');
            $table->index(['role_context', 'created_at'], 'lesson_planner_entries_role_created_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_planner_entries');
    }
};

