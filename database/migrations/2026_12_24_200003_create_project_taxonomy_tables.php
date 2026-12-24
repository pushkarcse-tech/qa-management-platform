<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_modules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('code', 32);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'code'], 'project_modules_project_code_unique');
            $table->index(['project_id', 'is_active'], 'project_modules_project_active_index');
        });

        Schema::create('project_severities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->string('name', 60);
            $table->string('code', 32);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'code'], 'project_severities_project_code_unique');
        });

        Schema::create('project_priorities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->string('name', 60);
            $table->string('code', 32);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'code'], 'project_priorities_project_code_unique');
        });

        Schema::create('project_environments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->restrictOnDelete();
            $table->string('name', 60);
            $table->string('code', 32);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['project_id', 'code'], 'project_environments_project_code_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_environments');
        Schema::dropIfExists('project_priorities');
        Schema::dropIfExists('project_severities');
        Schema::dropIfExists('project_modules');
    }
};
