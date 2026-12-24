<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 16)->unique();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->date('start_date')->nullable();
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'name'], 'projects_status_name_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
