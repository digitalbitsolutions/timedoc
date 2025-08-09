<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;

class ProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUser = User::where('email', 'admin@timedoctor.com')->first();
        $managerUser = User::where('email', 'manager@timedoctor.com')->first();
        $employeeUser = User::where('email', 'employee@timedoctor.com')->first();

        // Create sample projects
        $project1 = Project::create([
            'name' => 'TimeDoctor System Development',
            'description' => 'Development of the TimeDoctor time tracking system',
            'client_name' => 'Digital Bit Solutions',
            'client_email' => 'manager@digitalbitsolutions.com',
            'start_date' => now()->subDays(30),
            'end_date' => now()->addDays(30),
            'status' => 'active',
            'hourly_rate' => 50.00,
            'budget' => 10000.00,
            'created_by' => $adminUser->id
        ]);

        $project2 = Project::create([
            'name' => 'Website Redesign',
            'description' => 'Complete redesign of company website',
            'client_name' => 'ABC Corporation',
            'client_email' => 'client@abccorp.com',
            'start_date' => now()->subDays(15),
            'end_date' => now()->addDays(45),
            'status' => 'active',
            'hourly_rate' => 40.00,
            'budget' => 8000.00,
            'created_by' => $managerUser->id
        ]);

        $project3 = Project::create([
            'name' => 'Mobile App Development',
            'description' => 'Development of mobile application for iOS and Android',
            'client_name' => 'Tech Startup Inc',
            'client_email' => 'contact@techstartup.com',
            'start_date' => now()->subDays(7),
            'end_date' => now()->addDays(60),
            'status' => 'active',
            'hourly_rate' => 60.00,
            'budget' => 15000.00,
            'created_by' => $adminUser->id
        ]);

        // Create sample tasks for Project 1
        Task::create([
            'title' => 'Setup Laravel Project Structure',
            'description' => 'Initialize Laravel project with basic structure and dependencies',
            'project_id' => $project1->id,
            'assigned_to' => $employeeUser->id,
            'priority' => 'high',
            'status' => 'completed',
            'estimated_hours' => 8.0,
            'actual_hours' => 6.5,
            'due_date' => now()->subDays(25),
            'created_by' => $adminUser->id
        ]);

        Task::create([
            'title' => 'Create Database Models and Migrations',
            'description' => 'Design and implement database schema with Eloquent models',
            'project_id' => $project1->id,
            'assigned_to' => $employeeUser->id,
            'priority' => 'high',
            'status' => 'completed',
            'estimated_hours' => 12.0,
            'actual_hours' => 10.0,
            'due_date' => now()->subDays(20),
            'created_by' => $adminUser->id
        ]);

        Task::create([
            'title' => 'Implement Time Tracking API',
            'description' => 'Develop REST API endpoints for time tracking functionality',
            'project_id' => $project1->id,
            'assigned_to' => $employeeUser->id,
            'priority' => 'high',
            'status' => 'in_progress',
            'estimated_hours' => 16.0,
            'actual_hours' => 12.0,
            'due_date' => now()->addDays(5),
            'created_by' => $adminUser->id
        ]);

        Task::create([
            'title' => 'Create Frontend Dashboard',
            'description' => 'Build responsive dashboard interface with Vue.js',
            'project_id' => $project1->id,
            'assigned_to' => $managerUser->id,
            'priority' => 'medium',
            'status' => 'pending',
            'estimated_hours' => 20.0,
            'due_date' => now()->addDays(15),
            'created_by' => $adminUser->id
        ]);

        // Create sample tasks for Project 2
        Task::create([
            'title' => 'Design System Analysis',
            'description' => 'Analyze current website and create design system',
            'project_id' => $project2->id,
            'assigned_to' => $managerUser->id,
            'priority' => 'high',
            'status' => 'completed',
            'estimated_hours' => 10.0,
            'actual_hours' => 8.0,
            'due_date' => now()->subDays(10),
            'created_by' => $managerUser->id
        ]);

        Task::create([
            'title' => 'Homepage Redesign',
            'description' => 'Create new homepage design and implementation',
            'project_id' => $project2->id,
            'assigned_to' => $employeeUser->id,
            'priority' => 'high',
            'status' => 'in_progress',
            'estimated_hours' => 15.0,
            'actual_hours' => 8.0,
            'due_date' => now()->addDays(10),
            'created_by' => $managerUser->id
        ]);

        // Create sample tasks for Project 3
        Task::create([
            'title' => 'Mobile App Architecture Planning',
            'description' => 'Plan the architecture and technology stack for mobile app',
            'project_id' => $project3->id,
            'assigned_to' => $adminUser->id,
            'priority' => 'urgent',
            'status' => 'in_progress',
            'estimated_hours' => 12.0,
            'actual_hours' => 6.0,
            'due_date' => now()->addDays(3),
            'created_by' => $adminUser->id
        ]);
    }
}
