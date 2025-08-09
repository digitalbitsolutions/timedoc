<?php

namespace App\Http\Controllers;

use App\Models\TimeEntry;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TimeEntryController extends Controller
{
    /**
     * Display a listing of time entries for the authenticated user.
     */
    public function index(Request $request)
    {
        $query = TimeEntry::with(['project', 'task', 'user'])
                          ->where('user_id', Auth::id());

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->dateRange($request->start_date, $request->end_date);
        }

        // Filter by project
        if ($request->has('project_id')) {
            $query->where('project_id', $request->project_id);
        }

        $timeEntries = $query->orderBy('start_time', 'desc')->paginate(20);

        return response()->json($timeEntries);
    }

    /**
     * Start a new time entry.
     */
    public function start(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
            'description' => 'nullable|string|max:500'
        ]);

        // Stop any currently running timer
        $this->stopCurrentTimer();

        // Create new time entry
        $timeEntry = TimeEntry::create([
            'user_id' => Auth::id(),
            'project_id' => $request->project_id,
            'task_id' => $request->task_id,
            'start_time' => now(),
            'description' => $request->description,
            'is_running' => true,
            'is_manual' => false
        ]);

        return response()->json([
            'message' => 'Timer started successfully',
            'time_entry' => $timeEntry->load(['project', 'task'])
        ]);
    }

    /**
     * Stop the currently running timer.
     */
    public function stop()
    {
        $timeEntry = TimeEntry::getCurrentRunning(Auth::id());

        if (!$timeEntry) {
            return response()->json([
                'message' => 'No running timer found'
            ], 404);
        }

        $timeEntry->stop();

        return response()->json([
            'message' => 'Timer stopped successfully',
            'time_entry' => $timeEntry->load(['project', 'task'])
        ]);
    }

    /**
     * Get current running timer.
     */
    public function current()
    {
        $timeEntry = TimeEntry::getCurrentRunning(Auth::id());

        if (!$timeEntry) {
            return response()->json([
                'running' => false,
                'time_entry' => null
            ]);
        }

        return response()->json([
            'running' => true,
            'time_entry' => $timeEntry->load(['project', 'task']),
            'elapsed_seconds' => now()->diffInSeconds($timeEntry->start_time)
        ]);
    }

    /**
     * Create a manual time entry.
     */
    public function store(Request $request)
    {
        $request->validate([
            'project_id' => 'required|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'description' => 'nullable|string|max:500'
        ]);

        $startTime = Carbon::parse($request->start_time);
        $endTime = Carbon::parse($request->end_time);
        $duration = $endTime->diffInSeconds($startTime);

        $timeEntry = TimeEntry::create([
            'user_id' => Auth::id(),
            'project_id' => $request->project_id,
            'task_id' => $request->task_id,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration' => $duration,
            'description' => $request->description,
            'is_manual' => true,
            'is_running' => false
        ]);

        return response()->json([
            'message' => 'Time entry created successfully',
            'time_entry' => $timeEntry->load(['project', 'task'])
        ], 201);
    }

    /**
     * Update a time entry.
     */
    public function update(Request $request, TimeEntry $timeEntry)
    {
        // Check if user owns this time entry
        if ($timeEntry->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'project_id' => 'sometimes|exists:projects,id',
            'task_id' => 'nullable|exists:tasks,id',
            'start_time' => 'sometimes|date',
            'end_time' => 'sometimes|date|after:start_time',
            'description' => 'nullable|string|max:500'
        ]);

        $timeEntry->update($request->only([
            'project_id', 'task_id', 'start_time', 'end_time', 'description'
        ]));

        // Recalculate duration if times were updated
        if ($request->has('start_time') || $request->has('end_time')) {
            $timeEntry->calculateDuration();
            $timeEntry->save();
        }

        return response()->json([
            'message' => 'Time entry updated successfully',
            'time_entry' => $timeEntry->load(['project', 'task'])
        ]);
    }

    /**
     * Delete a time entry.
     */
    public function destroy(TimeEntry $timeEntry)
    {
        // Check if user owns this time entry
        if ($timeEntry->user_id !== Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $timeEntry->delete();

        return response()->json([
            'message' => 'Time entry deleted successfully'
        ]);
    }

    /**
     * Get time tracking statistics.
     */
    public function stats(Request $request)
    {
        $userId = Auth::id();
        $startDate = $request->get('start_date', now()->startOfWeek());
        $endDate = $request->get('end_date', now()->endOfWeek());

        $timeEntries = TimeEntry::where('user_id', $userId)
                               ->dateRange($startDate, $endDate)
                               ->with(['project', 'task']);

        $totalSeconds = $timeEntries->sum('duration');
        $totalHours = round($totalSeconds / 3600, 2);

        $projectStats = $timeEntries->get()
                                   ->groupBy('project.name')
                                   ->map(function ($entries) {
                                       return [
                                           'total_seconds' => $entries->sum('duration'),
                                           'total_hours' => round($entries->sum('duration') / 3600, 2),
                                           'entries_count' => $entries->count()
                                       ];
                                   });

        return response()->json([
            'total_hours' => $totalHours,
            'total_seconds' => $totalSeconds,
            'entries_count' => $timeEntries->count(),
            'project_breakdown' => $projectStats,
            'period' => [
                'start_date' => $startDate,
                'end_date' => $endDate
            ]
        ]);
    }

    /**
     * Stop any currently running timer for the authenticated user.
     */
    private function stopCurrentTimer()
    {
        $runningEntry = TimeEntry::getCurrentRunning(Auth::id());
        if ($runningEntry) {
            $runningEntry->stop();
        }
    }
}
