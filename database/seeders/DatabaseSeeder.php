<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Models\Comment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create 3 admins with known credentials for testing
        $admins = collect();
        for ($i = 1; $i <= 3; $i++) {
            $admins->push(User::factory()->create([
                'name' => "Admin User $i",
                'email' => "admin$i@example.com",
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]));
        }

        // Create 3 managers with known credentials for testing
        $managers = collect();
        for ($i = 1; $i <= 3; $i++) {
            $managers->push(User::factory()->create([
                'name' => "Manager User $i",
                'email' => "manager$i@example.com",
                'password' => Hash::make('password'),
                'role' => 'manager',
            ]));
        }

        // Create 5 regular users with known credentials for testing
        $users = collect();
        for ($i = 1; $i <= 5; $i++) {
            $users->push(User::factory()->create([
                'name' => "Regular User $i",
                'email' => "user$i@example.com",
                'password' => Hash::make('password'),
                'role' => 'user',
            ]));
        }

        // Combine all users for easier access
        $allUsers = $admins->merge($managers)->merge($users);

        // Create 5 projects created by random users (admins or managers preferred)
        $projectCreators = $admins->merge($managers);
        $projects = collect();
        for ($i = 1; $i <= 5; $i++) {
            $projects->push(Project::factory()->create([
                'name' => "Project $i",
                'created_by' => $projectCreators->random()->id,
            ]));
        }

        // Create 10 tasks assigned to various users across projects
        $tasks = collect();
        for ($i = 1; $i <= 10; $i++) {
            $tasks->push(Task::factory()->create([
                'title' => "Task $i",
                'project_id' => $projects->random()->id,
                'assigned_to' => $allUsers->random()->id,
            ]));
        }

        // Create 10 comments on various tasks by different users
        for ($i = 1; $i <= 10; $i++) {
            Comment::factory()->create([
                'content' => "This is comment $i on the task.",
                'task_id' => $tasks->random()->id,
                'user_id' => $allUsers->random()->id,
            ]);
        }
    }
}
