<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;

// Public routes
Route::get('/', function () {
    return redirect('/login');
});

// Authentication routes (Laravel Breeze will handle these)
require __DIR__.'/auth.php';

// Protected routes
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Time tracking
    Route::get('/timer', [TimeEntryController::class, 'timer'])->name('timer');
    Route::post('/timer/start', [TimeEntryController::class, 'startTimer'])->name('timer.start');
    Route::post('/timer/stop', [TimeEntryController::class, 'stopTimer'])->name('timer.stop');
    Route::post('/timer/pause', [TimeEntryController::class, 'pauseTimer'])->name('timer.pause');
    
    // Time entries
    Route::resource('time-entries', TimeEntryController::class);
    Route::get('/time-entries/export/{format}', [TimeEntryController::class, 'export'])->name('time-entries.export');
    
    // Projects
    Route::resource('projects', ProjectController::class);
    Route::get('/projects/{project}/tasks', [ProjectController::class, 'tasks'])->name('projects.tasks');
    
    // Tasks
    Route::resource('tasks', TaskController::class);
    Route::patch('/tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.update-status');
    Route::post('/tasks/{task}/assign', [TaskController::class, 'assign'])->name('tasks.assign');
    
    // Reports
    Route::get('/reports', [DashboardController::class, 'reports'])->name('reports');
    Route::get('/reports/time', [DashboardController::class, 'timeReports'])->name('reports.time');
    Route::get('/reports/productivity', [DashboardController::class, 'productivityReports'])->name('reports.productivity');
    Route::get('/reports/export/{type}', [DashboardController::class, 'exportReports'])->name('reports.export');
    
    // Admin routes
    Route::middleware(['role:admin'])->group(function () {
        Route::resource('users', UserController::class);
        Route::resource('roles', RoleController::class);
        Route::get('/admin/settings', [DashboardController::class, 'settings'])->name('admin.settings');
    });
    
    // Manager routes
    Route::middleware(['role:admin,manager'])->group(function () {
        Route::get('/team/overview', [DashboardController::class, 'teamOverview'])->name('team.overview');
        Route::get('/team/reports', [DashboardController::class, 'teamReports'])->name('team.reports');
    });
});
