<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use App\Models\LogReply;
use App\Models\SentReminder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;
use Carbon\Carbon;

class ComprehensiveSystemTest extends TestCase
{
    use RefreshDatabase;

    private $adminRole;
    private $managerRole;
    private $employeeRole;
    
    private $admin;
    private $manager;
    private $employee;
    private $project;
    private $task;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // 1. Database Design & RBAC Setup
        $this->adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->managerRole = Role::create(['name' => 'Project Manager', 'slug' => 'manager']);
        $this->employeeRole = Role::create(['name' => 'Employee', 'slug' => 'employee']);

        $this->admin = User::create([
            'name' => 'Alice Admin',
            'email' => 'alice@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->adminRole->id
        ]);

        $this->manager = User::create([
            'name' => 'Bob Manager',
            'email' => 'bob@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->managerRole->id
        ]);

        $this->employee = User::create([
            'name' => 'Charlie Employee',
            'email' => 'charlie@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->employeeRole->id
        ]);

        $this->project = Project::create([
            'name' => 'System Migration',
            'description' => 'Migrate systems.',
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addDays(30),
            'status' => 'active',
            'manager_id' => $this->manager->id
        ]);

        $this->task = Task::create([
            'name' => 'Database Backup',
            'description' => 'Backup before migration.',
            'priority' => 'critical',
            'status' => 'in_progress',
            'deadline' => Carbon::now()->addHours(20), // 20 hours from now
            'project_id' => $this->project->id,
            'estimated_hours' => 5.0,
            'created_by' => $this->manager->id
        ]);

        $this->task->assignees()->attach($this->employee->id);
    }

    /** @test */
    public function test_rbac_rules_for_reports()
    {
        // 1. Admin can access reports
        $response = $this->actingAs($this->admin)->get('/reports');
        $response->assertStatus(200);

        // 2. Manager can access reports
        $response = $this->actingAs($this->manager)->get('/reports');
        $response->assertStatus(200);

        // 3. Employee CANNOT access reports
        $response = $this->actingAs($this->employee)->get('/reports');
        $response->assertStatus(403);
    }

    /** @test */
    public function test_api_design_for_ajax_kanban_status_update()
    {
        // Act: employee updates task status via Ajax
        $response = $this->actingAs($this->employee)->postJson("/tasks/{$this->task->id}/status-ajax", [
            'status' => 'completed'
        ]);

        // Assert: correct JSON response structure
        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'Status updated successfully.',
            'old_status' => 'in_progress',
            'new_status' => 'completed'
        ]);

        // Verify changes in database
        $this->assertDatabaseHas('tasks', [
            'id' => $this->task->id,
            'status' => 'completed'
        ]);
    }

    /** @test */
    public function test_background_job_and_email_notification_logic_deadline_reminders()
    {
        // Ensure mail is faked
        Mail::fake();

        // Run artisan command
        Artisan::call('task:send-reminders');

        // Since task deadline is 20 hours away, it should trigger 24h & 12h employee reminders, and 24h manager reminders
        // Let's verify that a reminder record has been recorded
        $this->assertDatabaseHas('sent_reminders', [
            'task_id' => $this->task->id,
            'reminder_type' => 'employee_24h'
        ]);

        $this->assertDatabaseHas('sent_reminders', [
            'task_id' => $this->task->id,
            'reminder_type' => 'manager_24h'
        ]);
    }

    /** @test */
    public function test_overdue_email_notification_logic()
    {
        // Arrange: Make the task overdue
        $this->task->update([
            'deadline' => Carbon::now()->subHours(5)
        ]);

        Mail::fake();

        // Run command
        Artisan::call('task:send-reminders');

        // Verify sent reminders
        $this->assertDatabaseHas('sent_reminders', [
            'task_id' => $this->task->id,
            'reminder_type' => 'overdue_employee'
        ]);

        $this->assertDatabaseHas('sent_reminders', [
            'task_id' => $this->task->id,
            'reminder_type' => 'overdue_manager'
        ]);
    }

    /** @test */
    public function test_manager_can_reply_to_work_log()
    {
        // 1. Employee submits a work log
        $workLog = WorkLog::create([
            'task_id' => $this->task->id,
            'user_id' => $this->employee->id,
            'description' => 'Configured pg_dump script.',
            'hours_worked' => 2.50
        ]);

        // 2. Manager replies to the work log
        $response = $this->actingAs($this->manager)->post("/work-logs/{$workLog->id}/reply", [
            'reply' => 'Looks good, run a dry-run test first.'
        ]);

        $response->assertRedirect();

        // Verify reply is stored in the database
        $this->assertDatabaseHas('log_replies', [
            'work_log_id' => $workLog->id,
            'user_id' => $this->manager->id,
            'reply' => 'Looks good, run a dry-run test first.'
        ]);

        // Verify an audit log was recorded
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->manager->id,
            'action' => 'logreply_created',
            'entity_type' => 'LogReply'
        ]);
    }
}
