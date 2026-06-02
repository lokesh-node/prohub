<?php

namespace App\Console\Commands;

use App\Models\SentReminder;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendDeadlineReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'task:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send automated email reminders for task deadlines and overdue alerts';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Scanning active tasks for deadline reminders...');

        // Fetch tasks that are not completed (i.e. todo, in_progress, in_review, blocked)
        $tasks = Task::where('status', '!=', 'completed')->with(['project.manager', 'assignees'])->get();

        $now = Carbon::now();

        foreach ($tasks as $task) {
            $deadline = $task->deadline;
            
            // Check if overdue
            if ($deadline->isPast()) {
                $this->handleOverdueReminders($task);
                continue;
            }

            // Calculate hours remaining
            $hoursRemaining = $now->diffInHours($deadline, false);

            $this->info("Task: {$task->name} has {$hoursRemaining} hours remaining.");

            // 1. Employee 1 Hour Reminder
            if ($hoursRemaining <= 1) {
                $this->sendEmployeeReminder($task, 'employee_1h', '1 hour');
            }

            // 2. Employee 12 Hours Reminder
            if ($hoursRemaining <= 12) {
                $this->sendEmployeeReminder($task, 'employee_12h', '12 hours');
            }

            // 3. Employee 24 Hours & PM 24 Hours Alert
            if ($hoursRemaining <= 24) {
                $this->sendEmployeeReminder($task, 'employee_24h', '24 hours');
                $this->sendManagerReminder($task, 'manager_24h', '24 hours');
            }

            // 4. Employee 48 Hours Reminder
            if ($hoursRemaining <= 48) {
                $this->sendEmployeeReminder($task, 'employee_48h', '48 hours');
            }
        }

        $this->info('Completed deadline scan.');
    }

    protected function handleOverdueReminders(Task $task)
    {
        // 1. Send overdue to employee
        if (!$this->hasReminderBeenSent($task->id, 'overdue_employee')) {
            foreach ($task->assignees as $employee) {
                $subject = "Task Overdue";
                $body = "Task \"{$task->name}\" is now overdue. Please update the task immediately.";
                
                $this->sendRawEmail($employee->email, $subject, $body);
            }
            $this->markReminderAsSent($task->id, 'overdue_employee');
        }

        // 2. Send overdue to manager
        if (!$this->hasReminderBeenSent($task->id, 'overdue_manager')) {
            $manager = $task->project->manager;
            if ($manager) {
                $employeeNames = $task->assignees->pluck('name')->join(', ');
                $subject = "Assigned Task Overdue";
                $body = "Task \"{$task->name}\" assigned to \"{$employeeNames}\" has exceeded its deadline.";
                
                $this->sendRawEmail($manager->email, $subject, $body);
            }
            $this->markReminderAsSent($task->id, 'overdue_manager');
        }
    }

    protected function sendEmployeeReminder(Task $task, string $type, string $timeframe)
    {
        if ($this->hasReminderBeenSent($task->id, $type)) {
            return;
        }

        foreach ($task->assignees as $employee) {
            $subject = "Task Deadline Reminder";
            $formattedDeadline = $task->deadline->format('d F Y g:i A');
            $body = "Task: {$task->name}\nDeadline: {$formattedDeadline}\nYou have only {$timeframe} remaining to complete this task.";
            
            $this->sendRawEmail($employee->email, $subject, $body);
        }

        $this->markReminderAsSent($task->id, $type);
    }

    protected function sendManagerReminder(Task $task, string $type, string $timeframe)
    {
        if ($this->hasReminderBeenSent($task->id, $type)) {
            return;
        }

        $manager = $task->project->manager;
        if ($manager) {
            $employeeNames = $task->assignees->pluck('name')->join(', ');
            $subject = "Employee Task Deadline Alert";
            $body = "Task: {$task->name}\nAssigned Employee: {$employeeNames}\nRemaining Time: {$timeframe}\nPlease review task progress and ensure timely completion.";
            
            $this->sendRawEmail($manager->email, $subject, $body);
        }

        $this->markReminderAsSent($task->id, $type);
    }

    protected function hasReminderBeenSent(int $taskId, string $type): bool
    {
        return SentReminder::where('task_id', $taskId)
            ->where('reminder_type', $type)
            ->exists();
    }

    protected function markReminderAsSent(int $taskId, string $type)
    {
        SentReminder::create([
            'task_id' => $taskId,
            'reminder_type' => $type,
            'sent_at' => Carbon::now(),
        ]);
    }

    protected function sendRawEmail(string $to, string $subject, string $body)
    {
        Mail::raw($body, function ($message) use ($to, $subject) {
            $message->to($to)->subject($subject);
        });

        // Also write log for visibility
        Log::info("SIMULATED EMAIL SENT: To: {$to} | Subject: {$subject}\nBody:\n{$body}\n----------------------");
    }
}
