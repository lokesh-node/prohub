<?php

namespace App\Http\Controllers;

use App\Models\LogReply;
use App\Models\Task;
use App\Models\WorkLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class WorkLogController extends Controller
{
    use AuthorizesRequests;

    public function store(Request $request, Task $task)
    {
        $this->authorize('create', [WorkLog::class, $task->id]);

        $validated = $request->validate([
            'description' => 'required|string',
            'hours_worked' => 'required|numeric|min:0.1|max:24',
            'attachment' => 'nullable|file|mimes:pdf,doc,docx,png,jpg,jpeg,zip|max:5120', // 5MB limit
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            // Save inside 'public/attachments' directory
            $attachmentPath = $request->file('attachment')->store('attachments', 'public');
        }

        WorkLog::create([
            'task_id' => $task->id,
            'user_id' => Auth::id(),
            'description' => $validated['description'],
            'hours_worked' => $validated['hours_worked'],
            'attachment_path' => $attachmentPath,
        ]);

        return redirect()->route('tasks.show', $task->id)->with('success', 'Work log submitted successfully.');
    }

    public function reply(Request $request, WorkLog $workLog)
    {
        $this->authorize('reply', $workLog);

        $validated = $request->validate([
            'reply' => 'required|string',
        ]);

        LogReply::create([
            'work_log_id' => $workLog->id,
            'user_id' => Auth::id(),
            'reply' => $validated['reply'],
        ]);

        return redirect()->route('tasks.show', $workLog->task_id)->with('success', 'Reply posted successfully.');
    }
}
