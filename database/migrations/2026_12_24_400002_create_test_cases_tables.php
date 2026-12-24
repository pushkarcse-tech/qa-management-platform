<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_test_case_counters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained('projects')->restrictOnDelete();
            $table->unsignedBigInteger('next_number')->default(1);
            $table->timestamps();
        });

        Schema::create('test_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->unsignedBigInteger('case_no');
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->text('preconditions')->nullable();
            $table->text('test_steps');
            $table->text('expected_result');
            $table->foreignId('priority_id')->constrained('project_priorities')->restrictOnDelete();
            $table->string('status', 30)->default('ready')->index();
            $table->foreignId('assigned_tester_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'case_no'], 'test_cases_project_case_no_unique');
            $table->index(['project_id', 'ticket_id'], 'test_cases_project_ticket_index');
            $table->index(['project_id', 'assigned_tester_id', 'status'], 'test_cases_project_assignee_status_index');
        });

        Schema::create('test_case_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_case_id')->constrained('test_cases')->restrictOnDelete();
            $table->string('event_type', 50);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('comment')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');

            $table->index(['test_case_id', 'created_at'], 'test_case_history_case_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_case_history');
        Schema::dropIfExists('test_cases');
        Schema::dropIfExists('project_test_case_counters');
    }
};
