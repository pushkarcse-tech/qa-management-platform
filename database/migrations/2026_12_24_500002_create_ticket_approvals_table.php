<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('review_status', 30)->default('pending_review')->after('status')->index();
        });

        Schema::create('ticket_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->string('decision_type', 30); // ticket_review | final_completion
            $table->string('decision', 20); // approved | rejected | sent_back
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('comment')->nullable();
            $table->timestamp('decided_at');
            $table->timestamp('created_at');

            $table->index(['ticket_id', 'decision_type', 'decided_at'], 'ticket_approvals_ticket_type_index');
            $table->index(['project_id', 'decision_type', 'decided_at'], 'ticket_approvals_project_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_approvals');

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('review_status');
        });
    }
};
