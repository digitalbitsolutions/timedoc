@extends('layouts.app')

@section('title', 'Timer')

@section('content')
<div class="max-w-4xl mx-auto">
    <!-- Timer Display -->
    <div class="card p-8 text-center mb-8">
        <div class="timer-display text-6xl mb-6" id="timer-display">
            @if($currentTimeEntry)
                {{ $currentTimeEntry->formatted_duration }}
            @else
                00:00:00
            @endif
        </div>
        
        @if($currentTimeEntry)
            <div class="mb-6">
                <p class="text-lg font-medium text-gray-800">{{ $currentTimeEntry->project->name ?? 'No Project' }}</p>
                <p class="text-gray-600">{{ $currentTimeEntry->task->title ?? 'No Task' }}</p>
                @if($currentTimeEntry->description)
                    <p class="text-sm text-gray-500 mt-2">{{ $currentTimeEntry->description }}</p>
                @endif
            </div>
            
            <div class="flex justify-center space-x-4">
                <form action="{{ route('timer.pause') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-3 rounded-lg text-lg">
                        <i class="fas fa-pause mr-2"></i>Pause
                    </button>
                </form>
                <form action="{{ route('timer.stop') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-6 py-3 rounded-lg text-lg">
                        <i class="fas fa-stop mr-2"></i>Stop
                    </button>
                </form>
            </div>
        @else
            <p class="text-gray-500 mb-6">Select a project and task to start timing</p>
        @endif
    </div>

    @if(!$currentTimeEntry)
    <!-- Start Timer Form -->
    <div class="card p-6">
        <h3 class="text-lg font-semibold mb-4">Start New Timer</h3>
        <form action="{{ route('timer.start') }}" method="POST">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div>
                    <label for="project_id" class="block text-sm font-medium text-gray-700 mb-2">Project *</label>
                    <select name="project_id" id="project_id" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Project</option>
                        @foreach($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div>
                    <label for="task_id" class="block text-sm font-medium text-gray-700 mb-2">Task</label>
                    <select name="task_id" id="task_id" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Select Task (Optional)</option>
                        @foreach($tasks as $task)
                            <option value="{{ $task->id }}" data-project="{{ $task->project_id }}">{{ $task->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            
            <div class="mb-6">
                <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                <textarea name="description" id="description" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-500" placeholder="What are you working on?"></textarea>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn-primary text-white px-8 py-3 rounded-lg text-lg hover:bg-opacity-90">
                    <i class="fas fa-play mr-2"></i>Start Timer
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- Recent Entries -->
    <div class="mt-8">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold">Recent Time Entries</h3>
            <a href="{{ route('time-entries.index') }}" class="text-blue-600 hover:text-blue-800 text-sm">
                View All →
            </a>
        </div>
        
        <div class="card">
            @if($recentEntries && $recentEntries->count() > 0)
                <div class="divide-y divide-gray-200">
                    @foreach($recentEntries as $entry)
                        <div class="p-4 flex justify-between items-center">
                            <div class="flex-1">
                                <div class="flex items-center space-x-4">
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-900">{{ $entry->project->name ?? 'No Project' }}</p>
                                        <p class="text-sm text-gray-600">{{ $entry->task->title ?? 'No Task' }}</p>
                                        @if($entry->description)
                                            <p class="text-xs text-gray-500 mt-1">{{ Str::limit($entry->description, 100) }}</p>
                                        @endif
                                    </div>
                                    <div class="text-right">
                                        <p class="font-medium text-gray-900">{{ $entry->formatted_duration }}</p>
                                        <p class="text-xs text-gray-500">{{ $entry->start_time->format('M d, H:i') }}</p>
                                    </div>
                                </div>
                            </div>
                            <div class="ml-4">
                                @if(!$currentTimeEntry)
                                    <form action="{{ route('timer.start') }}" method="POST" class="inline">
                                        @csrf
                                        <input type="hidden" name="project_id" value="{{ $entry->project_id }}">
                                        <input type="hidden" name="task_id" value="{{ $entry->task_id }}">
                                        <input type="hidden" name="description" value="{{ $entry->description }}">
                                        <button type="submit" class="text-blue-600 hover:text-blue-800 text-sm">
                                            <i class="fas fa-play mr-1"></i>Restart
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 text-center text-gray-500">
                    <i class="fas fa-clock text-4xl mb-4 opacity-50"></i>
                    <p>No time entries yet</p>
                    <p class="text-sm">Start your first timer above!</p>
                </div>
            @endif
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="mt-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="card p-4 text-center">
            <p class="text-2xl font-bold text-gray-800">{{ $todayTime ?? '00:00:00' }}</p>
            <p class="text-sm text-gray-600">Today</p>
        </div>
        <div class="card p-4 text-center">
            <p class="text-2xl font-bold text-gray-800">{{ $weekTime ?? '00:00:00' }}</p>
            <p class="text-sm text-gray-600">This Week</p>
        </div>
        <div class="card p-4 text-center">
            <p class="text-2xl font-bold text-gray-800">{{ $monthTime ?? '00:00:00' }}</p>
            <p class="text-sm text-gray-600">This Month</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const projectSelect = document.getElementById('project_id');
    const taskSelect = document.getElementById('task_id');
    
    if (projectSelect && taskSelect) {
        projectSelect.addEventListener('change', function() {
            const selectedProject = this.value;
            const taskOptions = taskSelect.querySelectorAll('option');
            
            // Show/hide tasks based on selected project
            taskOptions.forEach(option => {
                if (option.value === '') {
                    option.style.display = 'block';
                } else {
                    const taskProject = option.getAttribute('data-project');
                    option.style.display = (taskProject === selectedProject || selectedProject === '') ? 'block' : 'none';
                }
            });
            
            // Reset task selection if current selection is not valid for new project
            const currentTask = taskSelect.value;
            if (currentTask) {
                const currentTaskOption = taskSelect.querySelector(`option[value="${currentTask}"]`);
                if (currentTaskOption && currentTaskOption.getAttribute('data-project') !== selectedProject) {
                    taskSelect.value = '';
                }
            }
        });
    }
});
</script>
@endsection
