<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Task Assignment Notification</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #4f46e5;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 8px 8px 0 0;
        }
        .content {
            background-color: #f9fafb;
            padding: 30px;
            border-radius: 0 0 8px 8px;
        }
        .task-details {
            background-color: white;
            padding: 20px;
            border-radius: 6px;
            margin: 20px 0;
            border-left: 4px solid #4f46e5;
        }
        .priority {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 16px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .priority-high { background-color: #fee2e2; color: #dc2626; }
        .priority-medium { background-color: #fef3c7; color: #d97706; }
        .priority-low { background-color: #d1fae5; color: #059669; }
        .button {
            display: inline-block;
            background-color: #4f46e5;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 20px;
        }
        .footer {
            text-align: center;
            color: #6b7280;
            font-size: 14px;
            margin-top: 30px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>New Task Assigned</h1>
    </div>

    <div class="content">
        <p>Hello {{ $assignedUser->name }},</p>

        <p>You have been assigned a new task in the <strong>{{ $project->name }}</strong> project.</p>

        <div class="task-details">
            <h3>{{ $task->name }}</h3>

            @if($task->description)
                <p><strong>Description:</strong></p>
                <p>{{ $task->description }}</p>
            @endif

            <p><strong>Priority:</strong>
                <span class="priority priority-{{ strtolower($task->priority ?? 'medium') }}">
                    {{ ucfirst($task->priority ?? 'Medium') }}
                </span>
            </p>

            @if($task->due_date)
                <p><strong>Due Date:</strong> {{ $task->due_date->format('M j, Y') }}</p>
            @endif

            <p><strong>Project:</strong> {{ $project->name }}</p>
            <p><strong>Status:</strong> {{ ucfirst($task->status ?? 'pending') }}</p>
        </div>

        <p>Please log in to your account to view more details and start working on this task.</p>

        <a href="#" class="button">View Task</a>
    </div>

    <div class="footer">
        <p>This is an automated notification from ProManage.</p>
        <p>If you have any questions, please contact your project manager.</p>
    </div>
</body>
</html>

