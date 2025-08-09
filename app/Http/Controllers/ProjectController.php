<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProjectController extends Controller
{
    /**
     * Display a listing of projects.
     */
    public function index(Request $request)
    {
        $query = Project::with(['creator', 'tasks', 'timeEntries']);

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter by active projects only
        if ($request->get('active_only', true)) {
            $query->active();
        }

        // Search by name
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $projects = $query->orderBy('created_at', 'desc')->paginate(15);

        // Add computed fields
        $projects->getCollection()->transform(function ($project) {
            $project->total_hours = $project->total_hours;
            $project->total_cost = $project->total_cost;
            $project->tasks_count = $project->tasks()->count();
            $project->completed_tasks_count = $project->tasks()->where('status', 'completed')->count();
            return $project;
        });

        return response()->json($projects);
    }

    /**
     * Store a newly created project.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:255',
            'client_email' => 'nullable|email',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'hourly_rate' => 'nullable|numeric|min:0',
            'budget' => 'nullable|numeric|min:0',
            'status' => 'in:active,completed,paused,cancelled'
        ]);

        $project = Project::create([
            'name' => $request->name,
            'description' => $request->description,
            'client_name' => $request->client_name,
            'client_email' => $request->client_email,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'status' => $request->get('status', 'active'),
            'hourly_rate' => $request->hourly_rate,
            'budget' => $request->budget,
            'created_by' => Auth::id()
        ]);

        return response()->json([
            'message' => 'Project created successfully',
            'project' => $project->load('creator')
        ], 201);
    }

    /**
     * Display the specified project.
     */
    public function show(Project $project)
    {
        $project->load(['creator', 'tasks.assignedUser', 'timeEntries.user']);
        
        // Add computed fields
        $project->total_hours = $project->total_hours;
        $project->total_cost = $project->total_cost;
        $project->tasks_count = $project->tasks()->count();
        $project->completed_tasks_count = $project->tasks()->where('status', 'completed')->count();
        
        // Get recent activity
        $project->recent_time_entries = $project->timeEntries()
            ->with('user')
            ->orderBy('start_time', 'desc')
            ->limit(10)
            ->get();

        return response()->json($project);
    }

    /**
     * Update the specified project.
     */
    public function update(Request $request, Project $project)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'client_name' => 'nullable|string|max:255',
            'client_email' => 'nullable|email',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'hourly_rate' => 'nullable|numeric|min:0',
            'budget' => 'nullable|numeric|min:0',
            'status' => 'in:active,completed,paused,cancelled'
        ]);

        $project->update($request->only([
            'name', 'description', 'client_name', 'client_email',
            'start_date', 'end_date', 'status', 'hourly_rate', 'budget'
        ]));

        return response()->json([
            'message' => 'Project updated successfully',
            'project' => $project->load('creator')
        ]);
    }

    /**
     * Remove the specified project.
     */
    public function destroy(Project $project)
    {
        // Check if project has time entries
        if ($project->timeEntries()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete project with existing time entries. Archive it instead.'
            ], 422);
        }

        $project->delete();

        return response()->json([
            'message' => 'Project deleted successfully'
        ]);
    }

    /**
     * Archive/Deactivate a project.
     */
    public function archive(Project $project)
    {
        $project->update(['is_active' => false]);

        return response()->json([
            'message' => 'Project archived successfully',
            'project' => $project
        ]);
    }

    /**
     * Restore/Activate a project.
     */
    public function restore(Project $project)
    {
        $project->update(['is_active' => true]);

        return response()->json([
            'message' => 'Project restored successfully',
            'project' => $project
        ]);
    }

    /**
     * Get project statistics and analytics.
     */
    public function analytics(Project $project, Request $request)
    {
        $startDate = $request->get('start_date', now()->startOfMonth());
        $endDate = $request->get('end_date', now()->endOfMonth());

        $timeEntries = $project->timeEntries()
            ->dateRange($startDate, $endDate)
            ->with('user');

        $totalSeconds = $timeEntries->sum('duration');
        $totalHours = round($totalSeconds / 3600, 2);

        // User breakdown
        $userStats = $timeEntries->get()
            ->groupBy('user.name')
            ->map(function ($entries) {
                return [
                    'total_seconds' => $entries->sum('duration'),
                    'total_hours' => round($entries->sum('duration') / 3600, 2),
                    'entries_count' => $entries->count()
                ];
            });

        // Daily breakdown
        $dailyStats = $timeEntries->get()
            ->groupBy(function ($entry) {
                return $entry->start_time->format('Y-m-d');
            })
            ->map(function ($entries) {
                return [
                    'total_seconds' => $entries->sum('duration'),
                    'total_hours' => round($entries->sum('duration') / 3600, 2),
                    'entries_count' => $entries->count()
                ];
            });

        return response()->json([
            'project' => $project->only(['id', 'name', 'status']),
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'totals' => [
                'hours' => $totalHours,
                'seconds' => $totalSeconds,
                'entries_count' => $timeEntries->count(),
                'estimated_cost' => $totalHours * ($project->hourly_rate ?? 0)
            ],
            'user_breakdown' => $userStats,
            'daily_breakdown' => $dailyStats
        ]);
    }
}
