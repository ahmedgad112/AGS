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
            $table->string('code', 20)->nullable()->unique();
            $table->string('name');
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('project_category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description')->nullable();
            $table->text('requirements')->nullable();
            $table->string('status', 30)->index();
            $table->string('priority', 10)->index();
            $table->date('start_on')->nullable();
            $table->date('due_on')->nullable()->index();
            $table->date('delivered_on')->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedTinyInteger('progress_override')->nullable();
            $table->decimal('contract_value', 14, 2)->nullable();
            $table->char('currency', 3);
            $table->decimal('internal_cost', 14, 2)->nullable();
            $table->string('live_url')->nullable();
            $table->string('staging_url')->nullable();
            $table->string('repository_url')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('client_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'user_id']);
        });

        Schema::create('project_technologies', function (Blueprint $table) {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'technology_id']);
        });

        Schema::create('project_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('project_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('start_on')->nullable();
            $table->date('due_on')->nullable()->index();
            $table->unsignedSmallInteger('weight')->default(1);
            $table->unsignedTinyInteger('progress')->default(0);
            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('client_visible')->default(false);
            $table->timestamps();
        });

        Schema::create('project_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('body');
            $table->boolean('client_visible')->default(false);
            $table->timestamps();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('milestone_id')->nullable()->constrained('project_milestones')->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority', 10)->index();
            $table->string('status', 20)->index();
            $table->date('start_on')->nullable();
            $table->date('due_on')->nullable()->index();
            $table->decimal('estimated_hours', 7, 2)->nullable();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('task_assignees', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['task_id', 'user_id']);
        });

        Schema::create('task_dependencies', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('depends_on_id')->constrained('tasks')->cascadeOnDelete();
            $table->primary(['task_id', 'depends_on_id']);
        });

        Schema::create('task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('hours', 5, 2);
            $table->date('worked_on');
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('attachments', function (Blueprint $table) {
            $table->boolean('client_visible')->default(false);
        });

        Schema::table('portfolio_projects', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('portfolio_projects', fn (Blueprint $table) => $table->dropConstrainedForeignId('project_id'));
        Schema::table('attachments', fn (Blueprint $table) => $table->dropColumn('client_visible'));

        foreach ([
            'time_entries', 'task_comments', 'task_dependencies', 'task_assignees', 'tasks', 'project_updates',
            'project_milestones', 'project_status_histories', 'project_technologies', 'project_members', 'projects',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
