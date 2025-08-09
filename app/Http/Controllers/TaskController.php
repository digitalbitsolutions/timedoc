<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    /**
     * Display a listing of tasks.
     */
    public function index(Request $request)
    {
        $query = Task::with(['project', 'assignedUser', 'creator']);

        // Filter by project
        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        // Filter by assigned user
        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter by priority
        if ($request->has('priority')) {
            $query->byPriority($request->priority);
        }

        // Filter overdue tasks
        if ($request->get('overdue', false)) {
            $query->overdue();
        }

        // Filter by active tasks only
        if ($request->get('active_only', true)) {
            $query->active();
        }

        // Search by title
        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $tasks = $query->orderBy('created_at', 'desc')->paginate(20);

        // Add computed fields
        $tasks->getCollection()->transform(function ($task) {
            $task->total_hours = $task->total_hours;
            $task->is_overdue = $task->is_overdue;
            return $task;
        });

        return response()->json($tasks);
    }

    /**
     * Store a newly created task.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'project_id' => 'required|exists:projects,id',
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => 'in:low,medium,high,urgent',
            'estimated_hours' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date|after_or_equal:today'
        ]);

        $task = Task::create([
            'title' => $request->title,
            'description' => $request->description,
            'project_id' => $request->project_id,
            'assigned_to' => $request->assigned_to,
            'priority' => $request->get('priority', 'medium'),
            'status' => 'pending',
            'estimated_hours' => $request->estimated_hours,
            'due_date' => $request->due_date,
            'created_by' => Auth::id()
        ]);

        return response()->json([
            'message' => 'Task created successfully',
            'task' => $task->load(['project', 'assignedUser', 'creator'])
        ], 201);
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task)
    {
        $task->load(['project', 'assignedUser', 'creator', 'timeEntries.user']);
        
        // Add computed fields
        $task->total_hours = $task->total_hours;
        $task->is_overdue = $task->is_overdue;
        
        // Get recent time entries
        $task->recent_time_entries = $task->timeEntries()
            ->with('user')
            ->orderBy('start_time', 'desc')
            ->limit(10)
            ->get();

        return response()->json($task);
    }

    /**
     * Update the specified task.
     */
    public function update(Request $request, Task $task)
    {
        $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'project_id' => 'sometimes|exists:projects,id',
            'assigned_to' => 'nullable|exists:users,id',
            'priority' => 'in:low,medium,high,urgent',
            'status' => 'in:pending,in_progress,completed,cancelled',
            'estimated_hours' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date'
        ]);

        $task->update($request->only([
            'title', 'description', 'project_id', 'assigned_to',
            'priority', 'status', 'estimated_hours', 'due_date'
        ]));

        // Update actual hours based on time entries
        $actualHours = $task->timeEntries()->sum('duration') / 3600;
        $task->update(['actual_hours' => $actualHours]);

        return response()->json([
            'message' => 'Task updated successfully',
            'task' => $task->load(['project', 'assignedUser', 'creator'])
        ]);
    }

    /**
     * Remove the specified task.
     */
    public function destroy(Task $task)
    {
        // Check if task has time entries
        if ($task->timeEntries()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete task with existing time entries. Archive it instead.'
            ], 422);
        }

        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully'
        ]);
    }

    /**
     * Archive/Deactivate a task.
     */
    public function archive(Task $task)
    {
        $task->update(['is_active' => false]);

        return response()->json([
            'message' => 'Task archived successfully',
            'task' => $task
        ]);
    }

    /**
     * Restore/Activate a task.
     */
    public function restore(Task $task)
    {
        $task->update(['is_active' => true]);

        return response()->json([
            'message' => 'Task restored successfully',
            'task' => $task
        ]);
    }

    /**
     * Update task status.
     */
    public function updateStatus(Request $request, Task $task)
    {
        $request->validate([
            'status' => 'required|in:pending,in_progress,completed,cancelled'
        ]);

        $task->update(['status' => $request->status]);

        // Update actual hours when task is completed
        if ($request->status === 'completed') {
            $actualHours = $task->timeEntries()->sum('duration') / 3600;
            $task->update(['actual_hours' => $actualHours]);
        }

        return response()->json([
            'message' => 'Task status updated successfully',
            'task' => $task->load(['project', 'assignedUser'])
        ]);
    }

    /**
     * Get tasks assigned to the authenticated user.
     */
    public function myTasks(Request $request)
    {
        $query = Task::with(['project', 'creator'])
                    ->where('assigned_to', Auth::id());

        // Filter by status
        if ($request->has('status')) {
            $query->byStatus($request->status);
        }

        // Filter by priority
        if ($request->has('priority')) {
            $query->byPriority($request->priority);
        }

        // Filter overdue tasks
        if ($request->get('overdue', false)) {
            $query->overdue();
        }

        $tasks = $query->active()
                      ->orderBy('due_date', 'asc')
                      ->orderBy('priority', 'desc')
                      ->paginate(20);

        // Add computed fields
        $tasks->getCollection()->transform(function ($task) {
            $task->total_hours = $task->total_hours;
            $task->is_overdue = $task->is_overdue;
            return $task;
        });

        return response()->json($tasks);
    }

    /**
     * Get task analytics and statistics.
     */
    public function analytics(Request $request)
    {
        $userId = $request->get('user_id', Auth::id());
        $startDate = $request->get('start_date', now()->startOfMonth());
        $endDate = $request->get('end_date', now()->endOfMonth());

        $tasks = Task::where('assigned_to', $userId)
                    ->whereBetween('created_at', [$startDate, $endDate]);

        $totalTasks = $tasks->count();
        $completedTasks = $tasks->where('status', 'completed')->count();
        $overdueTasks = $tasks->overdue()->count();

        // Status breakdown
        $statusBreakdown = $tasks->get()
            ->groupBy('status')
            ->map(function ($tasks) {
                return $tasks->count();
            });

        // Priority breakdown
        $priorityBreakdown = $tasks->get()
            ->groupBy('priority')
            ->map(function ($tasks) {
                return $tasks->count();
            });

        return response()->json([
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ],
            'totals' => [
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'overdue_tasks' => $overdueTasks,
                'completion_rate' => $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 2) : 0
            ],
            'status_breakdown' => $statusBreakdown,
            'priority_breakdown' => $priorityBreakdown
        ]);
    }
}
