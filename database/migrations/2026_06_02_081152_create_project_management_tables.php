<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Projects
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('planning'); // planning, active, completed, archived
            $table->foreignId('manager_id')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });

        // 2. Tasks
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('priority')->default('medium'); // low, medium, high, critical
            $table->string('status')->default('todo'); // todo, in_progress, in_review, completed, blocked
            $table->dateTime('deadline');
            $table->foreignId('project_id')->constrained('projects')->onDelete('cascade');
            $table->decimal('estimated_hours', 8, 2)->default(0.00);
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });

        // 3. Task Assignments
        Schema::create('task_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();
        });

        // 4. Work Logs
        Schema::create('work_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('description');
            $table->decimal('hours_worked', 8, 2);
            $table->string('attachment_path')->nullable();
            $table->timestamps();
        });

        // 5. Log Replies
        Schema::create('log_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_log_id')->constrained('work_logs')->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->text('reply');
            $table->timestamps();
        });

        // 6. Sent Reminders (to prevent duplicate emails)
        Schema::create('sent_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->onDelete('cascade');
            $table->string('reminder_type'); // e.g. employee_48h, employee_24h, employee_12h, employee_1h, manager_24h, overdue_employee, overdue_manager
            $table->timestamp('sent_at')->useCurrent();
            $table->timestamps();
        });

        // 7. Audit Logs
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('action'); // e.g. login, project_created, project_updated, task_created, task_assigned, status_changed, log_submitted, manager_reply
            $table->string('entity_type')->nullable(); // e.g. Project, Task, WorkLog, LogReply, User
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->text('previous_value')->nullable(); // JSON
            $table->text('new_value')->nullable(); // JSON
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('sent_reminders');
        Schema::dropIfExists('log_replies');
        Schema::dropIfExists('work_logs');
        Schema::dropIfExists('task_assignments');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('projects');
    }
};
