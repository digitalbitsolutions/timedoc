<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class DashboardController extends Controller
{
    /**
     * Get dashboard data for the authenticated user.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $period = $request->get('period', 'week'); // day, week, month, year

        $startDate = $this->getStartDate($period);
        $endDate = now();

        // Current running timer
        $currentTimer = TimeEntry::getCurrentRunning($user->id);

        // Time statistics
        $timeStats = $this->getTimeStatistics($user->id, $startDate, $endDate);

        // Task statistics
        $taskStats = $this->getTaskStatistics($user->id, $startDate, $endDate);

        // Project statistics
        $projectStats = $this->getProjectStatistics($user->id, $startDate, $endDate);

        // Recent activity
        $recentActivity = $this->getRecentActivity($user->id);

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'position', 'department']),
            'current_timer' => $currentTimer ? [
                'time_entry' => $currentTimer->load(['project', 'task']),
                'elapsed_seconds' => now()->diffInSeconds($currentTimer->start_time)
            ] : null,
            'period' => [
                'type' => $period,
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'statistics' => [
                'time' => $timeStats,
                'tasks' => $taskStats,
                'projects' => $projectStats
            ],
            'recent_activity' => $recentActivity
        ]);
    }

    /**
     * Get admin dashboard data.
     */
    public function adminDashboard(Request $request)
    {
        $period = $request->get('period', 'week');
        $startDate = $this->getStartDate($period);
        $endDate = now();

        // Overall statistics
        $totalUsers = User::active()->count();
        $totalProjects = Project::active()->count();
        $totalTasks = Task::active()->count();

        // Time statistics for all users
        $totalTimeEntries = TimeEntry::dateRange($startDate, $endDate)->count();
        $totalHours = TimeEntry::dateRange($startDate, $endDate)->sum('duration') / 3600;

        // Top performers
        $topPerformers = User::active()
            ->withCount(['timeEntries as total_entries' => function ($query) use ($startDate, $endDate) {
                $query->dateRange($startDate, $endDate);
            }])
            ->with(['timeEntries' => function ($query) use ($startDate, $endDate) {
                $query->dateRange($startDate, $endDate);
            }])
            ->get()
            ->map(function ($user) {
                $totalSeconds = $user->timeEntries->sum('duration');
                return [
                    'user' => $user->only(['id', 'name', 'email', 'position']),
                    'total_hours' => round($totalSeconds / 3600, 2),
                    'total_entries' => $user->total_entries
                ];
            })
            ->sortByDesc('total_hours')
            ->take(10)
            ->values();

        // Project progress
        $projectProgress = Project::active()
            ->with(['tasks', 'timeEntries' => function ($query) use ($startDate, $endDate) {
                $query->dateRange($startDate, $endDate);
            }])
            ->get()
            ->map(function ($project) {
                $totalTasks = $project->tasks->count();
                $completedTasks = $project->tasks->where('status', 'completed')->count();
                $totalHours = $project->timeEntries->sum('duration') / 3600;
                
                return [
                    'project' => $project->only(['id', 'name', 'status', 'client_name']),
                    'total_tasks' => $totalTasks,
                    'completed_tasks' => $completedTasks,
                    'completion_percentage' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 2) : 0,
                    'total_hours' => round($totalHours, 2)
                ];
            })
            ->sortByDesc('total_hours')
            ->take(10)
            ->values();

        // Daily activity chart data
        $dailyActivity = $this->getDailyActivityData($startDate, $endDate);

        return response()->json([
            'period' => [
                'type' => $period,
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'overview' => [
                'total_users' => $totalUsers,
                'total_projects' => $totalProjects,
                'total_tasks' => $totalTasks,
                'total_time_entries' => $totalTimeEntries,
                'total_hours' => round($totalHours, 2)
            ],
            'top_performers' => $topPerformers,
            'project_progress' => $projectProgress,
            'daily_activity' => $dailyActivity
        ]);
    }

    /**
     * Get time statistics for a user.
     */
    private function getTimeStatistics($userId, $startDate, $endDate)
    {
        $timeEntries = TimeEntry::where('user_id', $userId)
                               ->dateRange($startDate, $endDate);

        $totalSeconds = $timeEntries->sum('duration');
        $totalHours = round($totalSeconds / 3600, 2);
        $totalEntries = $timeEntries->count();

        // Average per day
        $days = $startDate->diffInDays($endDate) + 1;
        $avgHoursPerDay = $days > 0 ? round($totalHours / $days, 2) : 0;

        return [
            'total_hours' => $totalHours,
            'total_entries' => $totalEntries,
            'average_hours_per_day' => $avgHoursPerDay
        ];
    }

    /**
     * Get task statistics for a user.
     */
    private function getTaskStatistics($userId, $startDate, $endDate)
    {
        $tasks = Task::where('assigned_to', $userId)
                    ->whereBetween('created_at', [$startDate, $endDate]);

        $totalTasks = $tasks->count();
        $completedTasks = $tasks->where('status', 'completed')->count();
        $overdueTasks = Task::where('assigned_to', $userId)->overdue()->count();

        return [
            'total_tasks' => $totalTasks,
            'completed_tasks' => $completedTasks,
            'overdue_tasks' => $overdueTasks,
            'completion_rate' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 2) : 0
        ];
    }

    /**
     * Get project statistics for a user.
     */
    private function getProjectStatistics($userId, $startDate, $endDate)
    {
        $projects = Project::whereHas('timeEntries', function ($query) use ($userId, $startDate, $endDate) {
            $query->where('user_id', $userId)
                  ->dateRange($startDate, $endDate);
        })->count();

        return [
            'active_projects' => $projects
        ];
    }

    /**
     * Get recent activity for a user.
     */
    private function getRecentActivity($userId)
    {
        return TimeEntry::where('user_id', $userId)
                        ->with(['project', 'task'])
                        ->orderBy('start_time', 'desc')
                        ->limit(10)
                        ->get()
                        ->map(function ($entry) {
                            return [
                                'id' => $entry->id,
                                'project_name' => $entry->project->name,
                                'task_title' => $entry->task ? $entry->task->title : null,
                                'duration_hours' => $entry->duration_in_hours,
                                'start_time' => $entry->start_time,
                                'description' => $entry->description
                            ];
                        });
    }

    /**
     * Get daily activity data for charts.
     */
    private function getDailyActivityData($startDate, $endDate)
    {
        $data = [];
        $current = $startDate->copy();

        while ($current <= $endDate) {
            $dayStart = $current->copy()->startOfDay();
            $dayEnd = $current->copy()->endOfDay();

            $totalSeconds = TimeEntry::dateRange($dayStart, $dayEnd)->sum('duration');
            $totalHours = round($totalSeconds / 3600, 2);
            $totalEntries = TimeEntry::dateRange($dayStart, $dayEnd)->count();

            $data[] = [
                'date' => $current->format('Y-m-d'),
                'total_hours' => $totalHours,
                'total_entries' => $totalEntries
            ];

            $current->addDay();
        }

        return $data;
    }

    /**
     * Get start date based on period.
     */
    private function getStartDate($period)
    {
        switch ($period) {
            case 'day':
                return now()->startOfDay();
            case 'week':
                return now()->startOfWeek();
            case 'month':
                return now()->startOfMonth();
            case 'year':
                return now()->startOfYear();
            default:
                return now()->startOfWeek();
        }
    }
}
