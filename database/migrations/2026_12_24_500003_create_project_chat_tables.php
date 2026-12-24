<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->unique()->constrained('projects')->restrictOnDelete();
            $table->string('name', 150);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Append-only membership periods: NO unique(group_id, user_id) so rejoining creates a brand-new period.
        Schema::create('chat_group_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('chat_groups')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('group_role', 20)->default('member');
            $table->timestamp('joined_at');
            $table->timestamp('history_access_from');
            $table->unsignedBigInteger('history_after_message_id')->default(0);
            $table->timestamp('removed_at')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('removed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');

            $table->index(['group_id', 'user_id', 'removed_at'], 'chat_group_members_active_lookup_index');
            $table->index(['user_id', 'removed_at'], 'chat_group_members_user_active_index');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('chat_groups')->restrictOnDelete();
            $table->foreignId('sender_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->restrictOnDelete();
            $table->timestamp('created_at');

            $table->index(['group_id', 'created_at', 'id'], 'chat_messages_group_created_id_index');
            $table->index(['group_id', 'id'], 'chat_messages_group_id_index');
        });

        // Unread cursor strictly scoped to a single membership period.
        Schema::create('chat_group_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('chat_groups')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('membership_id')->unique()->constrained('chat_group_members')->restrictOnDelete();
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->timestamp('updated_at');

            $table->index(['user_id', 'group_id'], 'chat_group_reads_user_group_index');
        });

        // Backfill default project chat group + initial membership period for existing active project members.
        $now = now();
        $projects = DB::table('projects')->select('id', 'name', 'code', 'created_by')->get();

        foreach ($projects as $project) {
            $groupId = DB::table('chat_groups')->insertGetId([
                'project_id' => $project->id,
                'name' => "{$project->name} ({$project->code})",
                'created_by' => $project->created_by,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $activeMembers = DB::table('project_members')
                ->where('project_id', $project->id)
                ->where('status', 'active')
                ->get();

            foreach ($activeMembers as $member) {
                DB::table('chat_group_members')->insert([
                    'group_id' => $groupId,
                    'user_id' => $member->user_id,
                    'group_role' => 'member',
                    'joined_at' => $now,
                    'history_access_from' => $now,
                    'history_after_message_id' => 0,
                    'removed_at' => null,
                    'added_by' => $member->added_by,
                    'created_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_group_reads');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_group_members');
        Schema::dropIfExists('chat_groups');
    }
};
