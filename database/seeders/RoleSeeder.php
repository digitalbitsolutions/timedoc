<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Administrator',
                'description' => 'Full system access and management capabilities',
                'permissions' => [
                    'users.view',
                    'users.create',
                    'users.edit',
                    'users.delete',
                    'projects.view',
                    'projects.create',
                    'projects.edit',
                    'projects.delete',
                    'tasks.view',
                    'tasks.create',
                    'tasks.edit',
                    'tasks.delete',
                    'time_entries.view_all',
                    'time_entries.edit_all',
                    'time_entries.delete_all',
                    'reports.view_all',
                    'roles.manage',
                    'system.settings'
                ]
            ],
            [
                'name' => 'Manager',
                'description' => 'Team and project management capabilities',
                'permissions' => [
                    'users.view',
                    'projects.view',
                    'projects.create',
                    'projects.edit',
                    'tasks.view',
                    'tasks.create',
                    'tasks.edit',
                    'tasks.assign',
                    'time_entries.view_team',
                    'reports.view_team'
                ]
            ],
            [
                'name' => 'Employee',
                'description' => 'Basic user with time tracking capabilities',
                'permissions' => [
                    'projects.view',
                    'tasks.view',
                    'tasks.update_own',
                    'time_entries.manage_own',
                    'reports.view_own'
                ]
            ]
        ];

        foreach ($roles as $roleData) {
            Role::updateOrCreate(
                ['name' => $roleData['name']],
                $roleData
            );
        }
    }
}
