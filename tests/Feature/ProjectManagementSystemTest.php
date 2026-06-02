<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Carbon\Carbon;

class ProjectManagementSystemTest extends TestCase
{
    use RefreshDatabase;

    private $adminRole;
    private $managerRole;
    private $employeeRole;

    protected function setUp(): void
    {
        parent::setUp();

        // Initialize Roles
        $this->adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $this->managerRole = Role::create(['name' => 'Project Manager', 'slug' => 'manager']);
        $this->employeeRole = Role::create(['name' => 'Employee', 'slug' => 'employee']);
    }

    /** @test */
    public function test_guests_are_redirected_to_login()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    /** @test */
    public function test_user_can_login_with_correct_credentials()
    {
        $user = User::create([
            'name' => 'Alice Admin',
            'email' => 'alice@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->adminRole->id
        ]);

        $response = $this->post('/login', [
            'email' => 'alice@system.com',
            'password' => 'password'
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        // Check that a login audit log was recorded
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'login'
        ]);
    }

    /** @test */
    public function test_admin_can_access_users_management_and_audit_logs()
    {
        $admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->adminRole->id
        ]);

        $response = $this->actingAs($admin)->get('/users');
        $response->assertStatus(200);

        $response2 = $this->actingAs($admin)->get('/audit-logs');
        $response2->assertStatus(200);
    }

    /** @test */
    public function test_employees_cannot_access_users_management_or_audit_logs()
    {
        $employee = User::create([
            'name' => 'John Doe',
            'email' => 'emp@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->employeeRole->id
        ]);

        $response = $this->actingAs($employee)->get('/users');
        $response->assertStatus(403); // Forbidden

        $response2 = $this->actingAs($employee)->get('/audit-logs');
        $response2->assertStatus(403);
    }

    /** @test */
    public function test_creating_a_project_logs_audit_events()
    {
        $admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->adminRole->id
        ]);

        $manager = User::create([
            'name' => 'Bob Manager',
            'email' => 'manager@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->managerRole->id
        ]);

        $response = $this->actingAs($admin)->post('/projects', [
            'name' => 'Website Redesign',
            'description' => 'Redo all layouts.',
            'start_date' => Carbon::now()->format('Y-m-d'),
            'end_date' => Carbon::now()->addDays(10)->format('Y-m-d'),
            'status' => 'active',
            'manager_id' => $manager->id
        ]);

        $response->assertRedirect('/projects');

        // Assert project exists
        $this->assertDatabaseHas('projects', [
            'name' => 'Website Redesign'
        ]);

        $project = Project::first();

        // Assert audit log exists for project creation
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'project_created',
            'entity_type' => 'Project',
            'entity_id' => $project->id
        ]);
    }

    /** @test */
    public function test_employees_can_submit_work_logs_on_assigned_tasks()
    {
        $manager = User::create([
            'name' => 'Bob Manager',
            'email' => 'manager@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->managerRole->id
        ]);

        $employee = User::create([
            'name' => 'John Doe',
            'email' => 'emp@system.com',
            'password' => bcrypt('password'),
            'role_id' => $this->employeeRole->id
        ]);

        $project = Project::create([
            'name' => 'Project X',
            'description' => 'Critical task.',
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addDays(5),
            'status' => 'active',
            'manager_id' => $manager->id
        ]);

        $task = Task::create([
            'name' => 'Code JWT module',
            'description' => 'JWT auth flow.',
            'priority' => 'critical',
            'status' => 'todo',
            'deadline' => Carbon::now()->addDays(2),
            'project_id' => $project->id,
            'estimated_hours' => 10.00,
            'created_by' => $manager->id
        ]);

        // Assign task to employee
        $task->assignees()->attach($employee->id);

        // Submit work log acting as employee
        $response = $this->actingAs($employee)->post("/tasks/{$task->id}/work-logs", [
            'hours_worked' => 4.5,
            'description' => 'Completed login controllers.'
        ]);

        $response->assertRedirect("/tasks/{$task->id}");

        // Verify work log exists
        $this->assertDatabaseHas('work_logs', [
            'task_id' => $task->id,
            'user_id' => $employee->id,
            'hours_worked' => 4.5,
            'description' => 'Completed login controllers.'
        ]);

        $workLog = WorkLog::first();

        // Verify audit log recorded for work log submission
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $employee->id,
            'action' => 'worklog_created',
            'entity_type' => 'WorkLog',
            'entity_id' => $workLog->id
        ]);
    }
}
