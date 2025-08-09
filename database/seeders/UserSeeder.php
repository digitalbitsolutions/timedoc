<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminRole = Role::where('name', 'Administrator')->first();
        $managerRole = Role::where('name', 'Manager')->first();
        $employeeRole = Role::where('name', 'Employee')->first();

        // Create Administrator user
        User::updateOrCreate(
            ['email' => 'admin@timedoctor.com'],
            [
                'name' => 'System Administrator',
                'password' => Hash::make('password123'),
                'role_id' => $adminRole->id,
                'position' => 'System Administrator',
                'department' => 'IT',
                'hourly_rate' => 50.00,
                'is_active' => true
            ]
        );

        // Create Manager user
        User::updateOrCreate(
            ['email' => 'manager@timedoctor.com'],
            [
                'name' => 'Project Manager',
                'password' => Hash::make('password123'),
                'role_id' => $managerRole->id,
                'position' => 'Project Manager',
                'department' => 'Management',
                'hourly_rate' => 40.00,
                'is_active' => true
            ]
        );

        // Create Employee user
        User::updateOrCreate(
            ['email' => 'employee@timedoctor.com'],
            [
                'name' => 'John Doe',
                'password' => Hash::make('password123'),
                'role_id' => $employeeRole->id,
                'position' => 'Developer',
                'department' => 'Development',
                'hourly_rate' => 30.00,
                'is_active' => true
            ]
        );

        // Create demo user with your email
        User::updateOrCreate(
            ['email' => 'manager@digitalbitsolutions.com'],
            [
                'name' => 'Miguel Yesan',
                'password' => Hash::make('password123'),
                'role_id' => $adminRole->id,
                'position' => 'CEO',
                'department' => 'Management',
                'hourly_rate' => 100.00,
                'is_active' => true
            ]
        );
    }
}
