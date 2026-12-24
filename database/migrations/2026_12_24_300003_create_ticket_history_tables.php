<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('to_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->text('reason')->nullable();
            $table->timestamp('assigned_at');
            $table->timestamp('ended_at')->nullable();

            $table->index(['ticket_id', 'assigned_at'], 'ticket_assignments_ticket_assigned_index');
        });

        Schema::create('ticket_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('comment')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at');

            $table->index(['ticket_id', 'created_at'], 'ticket_status_history_ticket_created_index');
        });

        Schema::create('ticket_validations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->foreignId('developer_id')->constrained('users')->restrictOnDelete();
            $table->string('result', 20);
            $table->text('reason')->nullable();
            $table->timestamp('decided_at');

            $table->index(['ticket_id', 'decided_at'], 'ticket_validations_ticket_decided_index');
        });

        Schema::create('ticket_reverifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->foreignId('original_tester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_tester_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('reassigned_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('reassignment_reason')->nullable();
            $table->string('result', 20)->nullable();
            $table->text('comment')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('created_at');

            $table->index(['ticket_id', 'created_at'], 'ticket_reverifications_ticket_created_index');
        });

        Schema::create('ticket_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['ticket_id', 'created_at'], 'ticket_comments_ticket_created_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_comments');
        Schema::dropIfExists('ticket_reverifications');
        Schema::dropIfExists('ticket_validations');
        Schema::dropIfExists('ticket_status_history');
        Schema::dropIfExists('ticket_assignments');
    }
};
