<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('releases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->string('name', 200);
            $table->string('version', 60);
            $table->text('description')->nullable();
            $table->string('status', 40)->default('draft');
            $table->date('planned_release_date')->nullable();
            $table->date('actual_release_date')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'version'], 'releases_project_version_unique');
            $table->index(['project_id', 'status'], 'releases_project_status_idx');
            $table->index(['planned_release_date'], 'releases_planned_date_idx');
        });

        Schema::create('release_status_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->restrictOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('comment')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['release_id', 'created_at'], 'release_history_release_created_idx');
        });

        Schema::create('release_tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('release_id')->constrained('releases')->restrictOnDelete();
            $table->foreignId('ticket_id')->constrained('tickets')->restrictOnDelete();
            $table->foreignId('added_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['release_id', 'ticket_id'], 'release_tickets_unique');
            $table->index(['ticket_id'], 'release_tickets_ticket_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('release_tickets');
        Schema::dropIfExists('release_status_history');
        Schema::dropIfExists('releases');
    }
};
