@extends('layouts.app')

@section('title', 'Projects')

@section('content')
<div class="flex justify-between items-center mb-6">
    <h1 class="text-2xl font-bold text-gray-800">Projects</h1>
    <a href="{{ route('projects.create') }}" class="btn-primary text-white px-4 py-2 rounded hover:bg-opacity-90">
        <i class="fas fa-plus mr-2"></i>New Project
    </a>
</div>

<!-- Filters -->
<div class="card p-4 mb-6">
    <form method="GET" action="{{ route('projects.index') }}" class="flex flex-wrap gap-4 items-end">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" class="border border-gray-300 rounded px-3 py-2">
                <option value="">All Status</option>
                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="on_hold" {{ request('status') == 'on_hold' ? 'selected' : '' }}>On Hold</option>
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Project name..." class="border border-gray-300 rounded px-3 py-2">
        </div>
        <div>
            <button type="submit" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded">
                <i class="fas fa-search mr-2"></i>Filter
            </button>
            <a href="{{ route('projects.index') }}" class="bg-gray-300 hover:bg-gray-400 text-gray-700 px-4 py-2 rounded ml-2">
                Clear
            </a>
        </div>
    </form>
</div>

<!-- Projects Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    @forelse($projects as $project)
        <div class="card p-6">
            <div class="flex justify-between items-start mb-4">
                <h3 class="text-lg font-semibold text-gray-800">{{ $project->name }}</h3>
                <span class="px-2 py-1 text-xs rounded-full 
                    @if($project->status == 'active') bg-green-100 text-green-800
                    @elseif($project->status == 'completed') bg-blue-100 text-blue-800
                    @elseif($project->status == 'on_hold') bg-yellow-100 text-yellow-800
                    @else bg-gray-100 text-gray-800 @endif">
                    {{ ucfirst(str_replace('_', ' ', $project->status)) }}
                </span>
            </div>
            
            @if($project->description)
                <p class="text-gray-600 text-sm mb-4">{{ Str::limit($project->description, 100) }}</p>
            @endif
            
            <div class="space-y-2 text-sm text-gray-500 mb-4">
                @if($project->client)
                    <p><i class="fas fa-user mr-2"></i>{{ $project->client }}</p>
                @endif
                @if($project->start_date)
                    <p><i class="fas fa-calendar-start mr-2"></i>{{ $project->start_date->format('M d, Y') }}</p>
                @endif
                @if($project->end_date)
                    <p><i class="fas fa-calendar-end mr-2"></i>{{ $project->end_date->format('M d, Y') }}</p>
                @endif
            </div>
            
            <!-- Project Stats -->
            <div class="grid grid-cols-2 gap-4 mb-4 text-center">
                <div>
                    <p class="text-lg font-bold text-gray-800">{{ $project->tasks_count ?? 0 }}</p>
                    <p class="text-xs text-gray-500">Tasks</p>
                </div>
                <div>
                    <p class="text-lg font-bold text-gray-800">{{ $project->total_time ?? '00:00' }}</p>
                    <p class="text-xs text-gray-500">Time Logged</p>
                </div>
            </div>
            
            <div class="flex justify-between items-center">
                <div class="flex space-x-2">
                    <a href="{{ route('projects.show', $project) }}" class="text-blue-600 hover:text-blue-800 text-sm">
                        <i class="fas fa-eye mr-1"></i>View
                    </a>
                    <a href="{{ route('projects.edit', $project) }}" class="text-green-600 hover:text-green-800 text-sm">
                        <i class="fas fa-edit mr-1"></i>Edit
                    </a>
                </div>
                <form action="{{ route('projects.destroy', $project) }}" method="POST" class="inline" onsubmit="return confirm('Are you sure?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-red-600 hover:text-red-800 text-sm">
                        <i class="fas fa-trash mr-1"></i>Delete
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="col-span-full">
            <div class="card p-8 text-center">
                <i class="fas fa-folder text-4xl text-gray-400 mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No projects found</h3>
                <p class="text-gray-500 mb-4">Get started by creating your first project.</p>
                <a href="{{ route('projects.create') }}" class="btn-primary text-white px-4 py-2 rounded hover:bg-opacity-90">
                    <i class="fas fa-plus mr-2"></i>Create Project
                </a>
            </div>
        </div>
    @endforelse
</div>

<!-- Pagination -->
@if($projects->hasPages())
    <div class="mt-8">
        {{ $projects->links() }}
    </div>
@endif
@endsection
