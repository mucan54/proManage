<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolesPermissionsSeeder extends Seeder
{
    public function run()
    {
        // Define permissions
        $commentPermissions = [
            'comment.list',
            'comment.view',
            'comment.create',
            'comment.update',
            'comment.delete',
        ];
        $projectPermissions = [
            'project.list',
            'project.view',
            'project.create',
            'project.update',
            'project.delete',
        ];
        $taskPermissions = [
            'task.list',
            'task.view',
            'task.create',
            'task.update',
            'task.delete',
        ];

        $permissions = array_merge($commentPermissions, $projectPermissions, $taskPermissions);

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $userRole = Role::firstOrCreate(['name' => 'user']);
        $managerRole = Role::firstOrCreate(['name' => 'manager']);

        // Assign all permissions to admin
        $adminRole->syncPermissions($permissions);

        // Assign comment and task permissions to user
        $userRole->syncPermissions(array_merge($commentPermissions, $taskPermissions));

        // Assign task and project permissions to manager
        $managerRole->syncPermissions(array_merge($taskPermissions, $projectPermissions));
    }
}
