<?php

namespace App\Jobs;

use App\Models\Task;
use App\Models\User;
use App\Mail\TaskAssignedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendTaskAssignmentNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $task;
    public $assignedUser;

    /**
     * Create a new job instance.
     */
    public function __construct(Task $task, User $assignedUser)
    {
        $this->task = $task;
        $this->assignedUser = $assignedUser;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        Mail::to($this->assignedUser->email)
            ->send(new TaskAssignedNotification($this->task, $this->assignedUser));
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('Failed to send task assignment notification', [
            'task_id' => $this->task->id,
            'user_id' => $this->assignedUser->id,
            'error' => $exception->getMessage()
        ]);
    }
}
