@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
    <!-- Today's Time -->
    <div class="card p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                <i class="fas fa-clock text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-600">Today's Time</p>
                <p class="text-2xl font-bold text-gray-800">{{ $todayTime ?? '00:00:00' }}</p>
            </div>
        </div>
    </div>

    <!-- This Week -->
    <div class="card p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                <i class="fas fa-calendar-week text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-600">This Week</p>
                <p class="text-2xl font-bold text-gray-800">{{ $weekTime ?? '00:00:00' }}</p>
            </div>
        </div>
    </div>

    <!-- Active Projects -->
    <div class="card p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-purple-100 text-purple-600 mr-4">
                <i class="fas fa-folder text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-600">Active Projects</p>
                <p class="text-2xl font-bold text-gray-800">{{ $activeProjects ?? 0 }}</p>
            </div>
        </div>
    </div>

    <!-- Pending Tasks -->
    <div class="card p-6">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-orange-100 text-orange-600 mr-4">
                <i class="fas fa-tasks text-xl"></i>
            </div>
            <div>
                <p class="text-sm text-gray-600">Pending Tasks</p>
                <p class="text-2xl font-bold text-gray-800">{{ $pendingTasks ?? 0 }}</p>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Current Timer -->
    <div class="card p-6">
        <h3 class="text-lg font-semibold mb-4">Current Timer</h3>
        @if($currentTimeEntry)
            <div class="text-center">
                <div class="timer-display text-4xl mb-4" id="timer-display">00:00:00</div>
                <p class="text-gray-600 mb-2">{{ $currentTimeEntry->project->name ?? 'No Project' }}</p>
                <p class="text-sm text-gray-500 mb-4">{{ $currentTimeEntry->task->title ?? 'No Task' }}</p>
                <div class="flex justify-center space-x-3">
                    <form action="{{ route('timer.pause') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 text-white px-4 py-2 rounded">
                            <i class="fas fa-pause mr-2"></i>Pause
                        </button>
                    </form>
                    <form action="{{ route('timer.stop') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded">
                            <i class="fas fa-stop mr-2"></i>Stop
                        </button>
                    </form>
                </div>
            </div>
        @else
            <div class="text-center text-gray-500">
                <i class="fas fa-clock text-4xl mb-4 opacity-50"></i>
                <p class="mb-4">No timer running</p>
                <a href="{{ route('timer') }}" class="btn-primary text-white px-6 py-2 rounded hover:bg-opacity-90">
                    <i class="fas fa-play mr-2"></i>Start Timer
                </a>
            </div>
        @endif
    </div>

    <!-- Recent Time Entries -->
    <div class="card p-6">
        <h3 class="text-lg font-semibold mb-4">Recent Time Entries</h3>
        @if($recentEntries && $recentEntries->count() > 0)
            <div class="space-y-3">
                @foreach($recentEntries as $entry)
                    <div class="flex justify-between items-center p-3 bg-gray-50 rounded">
                        <div>
                            <p class="font-medium">{{ $entry->project->name ?? 'No Project' }}</p>
                            <p class="text-sm text-gray-600">{{ $entry->task->title ?? 'No Task' }}</p>
                            <p class="text-xs text-gray-500">{{ $entry->start_time->format('M d, H:i') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-medium">{{ $entry->formatted_duration }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 text-center">
                <a href="{{ route('time-entries.index') }}" class="text-blue-600 hover:text-blue-800 text-sm">
                    View All Entries →
                </a>
            </div>
        @else
            <div class="text-center text-gray-500">
                <i class="fas fa-list text-3xl mb-3 opacity-50"></i>
                <p>No time entries yet</p>
            </div>
        @endif
    </div>
</div>

<!-- Quick Actions -->
<div class="mt-8">
    <h3 class="text-lg font-semibold mb-4">Quick Actions</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4">
        <a href="{{ route('timer') }}" class="card p-4 text-center hover:shadow-lg transition-shadow">
            <i class="fas fa-play text-2xl text-blue-600 mb-2"></i>
            <p class="text-sm font-medium">Start Timer</p>
        </a>
        
        <a href="{{ route('projects.create') }}" class="card p-4 text-center hover:shadow-lg transition-shadow">
            <i class="fas fa-plus text-2xl text-green-600 mb-2"></i>
            <p class="text-sm font-medium">New Project</p>
        </a>
        
        <a href="{{ route('tasks.create') }}" class="card p-4 text-center hover:shadow-lg transition-shadow">
            <i class="fas fa-tasks text-2xl text-purple-600 mb-2"></i>
            <p class="text-sm font-medium">New Task</p>
        </a>
        
        <a href="{{ route('reports') }}" class="card p-4 text-center hover:shadow-lg transition-shadow">
            <i class="fas fa-chart-bar text-2xl text-orange-600 mb-2"></i>
            <p class="text-sm font-medium">View Reports</p>
        </a>
        
        <a href="{{ route('time-entries.create') }}" class="card p-4 text-center hover:shadow-lg transition-shadow">
            <i class="fas fa-edit text-2xl text-red-600 mb-2"></i>
            <p class="text-sm font-medium">Manual Entry</p>
        </a>
    </div>
</div>

@if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('manager'))
<!-- Team Overview (for managers/admins) -->
<div class="mt-8">
    <h3 class="text-lg font-semibold mb-4">Team Overview</h3>
    <div class="card p-6">
        @if($teamStats)
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="text-center">
                    <p class="text-2xl font-bold text-gray-800">{{ $teamStats['total_members'] ?? 0 }}</p>
                    <p class="text-sm text-gray-600">Team Members</p>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-gray-800">{{ $teamStats['active_today'] ?? 0 }}</p>
                    <p class="text-sm text-gray-600">Active Today</p>
                </div>
                <div class="text-center">
                    <p class="text-2xl font-bold text-gray-800">{{ $teamStats['total_time_today'] ?? '00:00:00' }}</p>
                    <p class="text-sm text-gray-600">Total Time Today</p>
                </div>
            </div>
        @endif
        <div class="mt-4 text-center">
            <a href="{{ route('team.overview') }}" class="text-blue-600 hover:text-blue-800">
                View Detailed Team Reports →
            </a>
        </div>
    </div>
</div>
@endif
@endsection
