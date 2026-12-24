<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->unsignedBigInteger('ticket_no');
            $table->string('code', 32)->unique();
            $table->string('title', 200);
            $table->text('description');
            $table->foreignId('module_id')->nullable()->constrained('project_modules')->restrictOnDelete();
            $table->foreignId('severity_id')->constrained('project_severities')->restrictOnDelete();
            $table->foreignId('priority_id')->constrained('project_priorities')->restrictOnDelete();
            $table->foreignId('environment_id')->nullable()->constrained('project_environments')->restrictOnDelete();
            $table->string('build_version', 100)->nullable();
            $table->string('fix_build_version', 100)->nullable();
            $table->text('resolution_note')->nullable();
            $table->string('status', 40)->default('open')->index();
            $table->foreignId('raised_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('current_assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('current_reverifier_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('reopen_count')->default(0);
            $table->timestamp('raised_at');
            $table->timestamp('picked_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'ticket_no'], 'tickets_project_ticket_no_unique');
            $table->index(['project_id', 'status', 'created_at'], 'tickets_project_status_created_index');
            $table->index(['project_id', 'current_assignee_id', 'status'], 'tickets_project_assignee_status_index');
            $table->index(['project_id', 'severity_id', 'created_at'], 'tickets_project_severity_created_index');
            $table->index(['raised_by', 'created_at'], 'tickets_raised_by_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
