<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('test_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('test_case_id')->constrained('test_cases')->restrictOnDelete();
            $table->unsignedInteger('execution_no');
            $table->foreignId('executed_by')->constrained('users')->restrictOnDelete();
            $table->string('result', 20); // pass | fail | blocked
            $table->text('observations')->nullable();
            $table->timestamp('executed_at');
            $table->string('review_status', 20)->default('pending'); // pending | accepted | retest_requested
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('review_comment')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('created_at');

            $table->unique(['test_case_id', 'execution_no'], 'test_executions_case_no_unique');
            $table->index(['project_id', 'review_status', 'executed_at'], 'test_executions_project_review_index');
            $table->index(['executed_by', 'executed_at'], 'test_executions_tester_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('test_executions');
    }
};
