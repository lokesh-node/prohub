<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\LogReply;
use App\Models\Project;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Roles
        $adminRole = Role::create(['name' => 'Admin', 'slug' => 'admin']);
        $managerRole = Role::create(['name' => 'Project Manager', 'slug' => 'manager']);
        $employeeRole = Role::create(['name' => 'Employee', 'slug' => 'employee']);

        // 2. Users
        $admin = User::create([
            'name' => 'System Admin',
            'email' => 'admin@system.com',
            'password' => Hash::make('password'),
            'role_id' => $adminRole->id,
        ]);

        $pm1 = User::create([
            'name' => 'Alice Johnson',
            'email' => 'pm1@system.com',
            'password' => Hash::make('password'),
            'role_id' => $managerRole->id,
        ]);

        $pm2 = User::create([
            'name' => 'Bob Smith',
            'email' => 'pm2@system.com',
            'password' => Hash::make('password'),
            'role_id' => $managerRole->id,
        ]);

        $emp1 = User::create([
            'name' => 'John Doe',
            'email' => 'emp1@system.com',
            'password' => Hash::make('password'),
            'role_id' => $employeeRole->id,
        ]);

        $emp2 = User::create([
            'name' => 'Jane Miller',
            'email' => 'emp2@system.com',
            'password' => Hash::make('password'),
            'role_id' => $employeeRole->id,
        ]);

        $emp3 = User::create([
            'name' => 'David Lee',
            'email' => 'emp3@system.com',
            'password' => Hash::make('password'),
            'role_id' => $employeeRole->id,
        ]);

        // 3. Projects
        $proj1 = Project::create([
            'name' => 'Website Redesign',
            'description' => 'Overhaul the company public-facing website to improve user engagement and loading speeds.',
            'start_date' => Carbon::now()->subDays(10),
            'end_date' => Carbon::now()->addDays(20),
            'status' => 'active',
            'manager_id' => $pm1->id,
        ]);

        $proj2 = Project::create([
            'name' => 'Mobile App Development',
            'description' => 'Build a companion mobile application in Flutter for client onboarding.',
            'start_date' => Carbon::now()->subDays(5),
            'end_date' => Carbon::now()->addDays(30),
            'status' => 'active',
            'manager_id' => $pm2->id,
        ]);

        $proj3 = Project::create([
            'name' => 'API Integration Gateways',
            'description' => 'Standardize external integrations with banking API partners.',
            'start_date' => Carbon::now()->subDays(15),
            'end_date' => Carbon::now()->addDays(5),
            'status' => 'active',
            'manager_id' => $pm1->id,
        ]);

        $proj4 = Project::create([
            'name' => 'Cloud Migration Plan',
            'description' => 'Architecture and cost modeling for moving legacy databases to AWS.',
            'start_date' => Carbon::now()->addDays(5),
            'end_date' => Carbon::now()->addDays(45),
            'status' => 'planning',
            'manager_id' => $pm2->id,
        ]);

        // 4. Tasks
        // Project 1 Tasks
        $task1 = Task::create([
            'name' => 'API Authentication Module',
            'description' => 'Implement JWT-based secure authentication routes for endpoints.',
            'priority' => 'critical',
            'status' => 'in_progress',
            'deadline' => Carbon::now()->addDays(2),
            'project_id' => $proj1->id,
            'estimated_hours' => 16.00,
            'created_by' => $pm1->id,
        ]);
        $task1->assignees()->attach($emp1->id);

        $task2 = Task::create([
            'name' => 'Landing Page Layouts',
            'description' => 'Design wireframes and HTML layouts for the homepage and product pages.',
            'priority' => 'medium',
            'status' => 'completed',
            'deadline' => Carbon::now()->addDays(5),
            'project_id' => $proj1->id,
            'estimated_hours' => 12.00,
            'created_by' => $pm1->id,
        ]);
        $task2->assignees()->attach($emp2->id);

        $task3 = Task::create([
            'name' => 'Performance Profiling',
            'description' => 'Measure initial load speeds and identify slow assets or heavy operations.',
            'priority' => 'high',
            'status' => 'todo',
            'deadline' => Carbon::now()->addDays(8),
            'project_id' => $proj1->id,
            'estimated_hours' => 8.00,
            'created_by' => $pm1->id,
        ]);
        $task3->assignees()->attach($emp1->id);

        // Project 2 Tasks
        $task4 = Task::create([
            'name' => 'Set up CI/CD Pipeline',
            'description' => 'Configure GitHub actions to build and run test suites on push.',
            'priority' => 'high',
            'status' => 'todo',
            'deadline' => Carbon::now()->addHours(18), // Due soon, within 24h
            'project_id' => $proj2->id,
            'estimated_hours' => 10.00,
            'created_by' => $pm2->id,
        ]);
        $task4->assignees()->attach($emp3->id);

        $task5 = Task::create([
            'name' => 'UI Mockup Integration',
            'description' => 'Translate Figma mockups into interactive Flutter widgets.',
            'priority' => 'medium',
            'status' => 'in_progress',
            'deadline' => Carbon::now()->addDays(4),
            'project_id' => $proj2->id,
            'estimated_hours' => 20.00,
            'created_by' => $pm2->id,
        ]);
        $task5->assignees()->attach($emp2->id);

        // Project 3 Tasks (Includes an Overdue Task)
        $task6 = Task::create([
            'name' => 'Database Optimization',
            'description' => 'Add indexes and refactor legacy raw queries on transaction tables.',
            'priority' => 'critical',
            'status' => 'in_progress',
            'deadline' => Carbon::now()->subHours(12), // Overdue task!
            'project_id' => $proj3->id,
            'estimated_hours' => 6.00,
            'created_by' => $pm1->id,
        ]);
        $task6->assignees()->attach($emp1->id);

        $task7 = Task::create([
            'name' => 'Partner Key Verification',
            'description' => 'Establish handshake keys with bank webhook services.',
            'priority' => 'medium',
            'status' => 'todo',
            'deadline' => Carbon::now()->addDays(3),
            'project_id' => $proj3->id,
            'estimated_hours' => 8.00,
            'created_by' => $pm1->id,
        ]);
        $task7->assignees()->attach($emp3->id);

        // 5. Work Logs & Replies
        $log1 = WorkLog::create([
            'task_id' => $task1->id,
            'user_id' => $emp1->id,
            'description' => 'Created database schema and basic controllers for the JWT token generation.',
            'hours_worked' => 4.50,
            'attachment_path' => null,
        ]);

        $reply1 = LogReply::create([
            'work_log_id' => $log1->id,
            'user_id' => $pm1->id,
            'reply' => 'Solid progress, John. Please verify token expiration handling next.',
        ]);

        $log2 = WorkLog::create([
            'task_id' => $task2->id,
            'user_id' => $emp2->id,
            'description' => 'Fully implemented and optimized responsive landing page design using vanilla layout.',
            'hours_worked' => 11.00,
            'attachment_path' => null,
        ]);

        $reply2 = LogReply::create([
            'work_log_id' => $log2->id,
            'user_id' => $pm1->id,
            'reply' => 'Excellent work on the UI responsiveness. Looks clean.',
        ]);

        $log3 = WorkLog::create([
            'task_id' => $task6->id,
            'user_id' => $emp1->id,
            'description' => 'Identified slow locks on transaction table, drafting query changes.',
            'hours_worked' => 3.00,
            'attachment_path' => null,
        ]);

        // 6. Audit Logs (Seed some initial audit events)
        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'project_created',
            'entity_type' => 'Project',
            'entity_id' => $proj1->id,
            'new_value' => json_encode(['name' => $proj1->name, 'status' => $proj1->status]),
        ]);

        AuditLog::create([
            'user_id' => $pm1->id,
            'action' => 'task_created',
            'entity_type' => 'Task',
            'entity_id' => $task1->id,
            'new_value' => json_encode(['name' => $task1->name, 'priority' => $task1->priority]),
        ]);

        AuditLog::create([
            'user_id' => $pm1->id,
            'action' => 'task_assigned',
            'entity_type' => 'Task',
            'entity_id' => $task1->id,
            'new_value' => json_encode(['assigned_employee' => $emp1->name]),
        ]);
    }
}
