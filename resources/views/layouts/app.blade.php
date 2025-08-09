<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'TimeDoctor') }} - @yield('title', 'Dashboard')</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Additional CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <style>
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .timer-display {
            font-family: 'Courier New', monospace;
            font-size: 2rem;
            font-weight: bold;
        }
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }
    </style>
</head>
<body class="font-sans antialiased bg-gray-50">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <div class="sidebar w-64 min-h-screen text-white">
            <div class="p-6">
                <h1 class="text-2xl font-bold">TimeDoctor</h1>
                <p class="text-sm opacity-75">{{ auth()->user()->name }}</p>
                <p class="text-xs opacity-50">{{ auth()->user()->role->name ?? 'User' }}</p>
            </div>
            
            <nav class="mt-6">
                <a href="{{ route('dashboard') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('dashboard') ? 'bg-white bg-opacity-20' : '' }}">
                    <i class="fas fa-tachometer-alt mr-3"></i>
                    Dashboard
                </a>
                
                <a href="{{ route('timer') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('timer') ? 'bg-white bg-opacity-20' : '' }}">
                    <i class="fas fa-clock mr-3"></i>
                    Timer
                </a>
                
                <a href="{{ route('time-entries.index') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('time-entries.*') ? 'bg-white bg-opacity-20' : '' }}">
                    <i class="fas fa-list mr-3"></i>
                    Time Entries
                </a>
                
                <a href="{{ route('projects.index') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('projects.*') ? 'bg-white bg-opacity-20' : '' }}">
                    <i class="fas fa-folder mr-3"></i>
                    Projects
                </a>
                
                <a href="{{ route('tasks.index') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('tasks.*') ? 'bg-white bg-opacity-20' : '' }}">
                    <i class="fas fa-tasks mr-3"></i>
                    Tasks
                </a>
                
                <a href="{{ route('reports') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('reports*') ? 'bg-white bg-opacity-20' : '' }}">
                    <i class="fas fa-chart-bar mr-3"></i>
                    Reports
                </a>
                
                @if(auth()->user()->hasRole('admin') || auth()->user()->hasRole('manager'))
                <a href="{{ route('team.overview') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('team.*') ? 'bg-white bg-opacity-20' : '' }}">
                    <i class="fas fa-users mr-3"></i>
                    Team
                </a>
                @endif
                
                @if(auth()->user()->hasRole('admin'))
                <div class="mt-4 border-t border-white border-opacity-20 pt-4">
                    <p class="px-6 text-xs uppercase tracking-wide opacity-50">Admin</p>
                    <a href="{{ route('users.index') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('users.*') ? 'bg-white bg-opacity-20' : '' }}">
                        <i class="fas fa-user-cog mr-3"></i>
                        Users
                    </a>
                    <a href="{{ route('roles.index') }}" class="flex items-center px-6 py-3 hover:bg-white hover:bg-opacity-10 {{ request()->routeIs('roles.*') ? 'bg-white bg-opacity-20' : '' }}">
                        <i class="fas fa-shield-alt mr-3"></i>
                        Roles
                    </a>
                </div>
                @endif
            </nav>
            
            <div class="absolute bottom-0 w-64 p-6">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center text-white hover:text-gray-200">
                        <i class="fas fa-sign-out-alt mr-3"></i>
                        Logout
                    </button>
                </form>
            </div>
        </div>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col">
            <!-- Top Bar -->
            <header class="bg-white shadow-sm border-b border-gray-200">
                <div class="px-6 py-4">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-semibold text-gray-800">@yield('title', 'Dashboard')</h2>
                        <div class="flex items-center space-x-4">
                            <div class="text-sm text-gray-600">
                                {{ now()->format('M d, Y - H:i') }}
                            </div>
                            @if(auth()->user()->getCurrentTimeEntry())
                            <div class="flex items-center bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">
                                <i class="fas fa-play mr-2"></i>
                                Timer Running
                            </div>
                            @endif
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <main class="flex-1 p-6">
                @if(session('success'))
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                        {{ session('error') }}
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Timer JavaScript -->
    <script>
        // Timer functionality
        let timerInterval;
        let startTime;
        let elapsedTime = 0;

        function updateTimer() {
            const now = new Date().getTime();
            const elapsed = now - startTime + elapsedTime;
            const hours = Math.floor(elapsed / (1000 * 60 * 60));
            const minutes = Math.floor((elapsed % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((elapsed % (1000 * 60)) / 1000);
            
            const timerDisplay = document.getElementById('timer-display');
            if (timerDisplay) {
                timerDisplay.textContent = 
                    String(hours).padStart(2, '0') + ':' +
                    String(minutes).padStart(2, '0') + ':' +
                    String(seconds).padStart(2, '0');
            }
        }

        function startTimer() {
            startTime = new Date().getTime();
            timerInterval = setInterval(updateTimer, 1000);
        }

        function stopTimer() {
            clearInterval(timerInterval);
            elapsedTime = 0;
        }

        function pauseTimer() {
            clearInterval(timerInterval);
            elapsedTime += new Date().getTime() - startTime;
        }

        // Initialize timer if running
        @if(auth()->user()->getCurrentTimeEntry())
            const currentEntry = @json(auth()->user()->getCurrentTimeEntry());
            if (currentEntry) {
                startTime = new Date(currentEntry.start_time).getTime();
                elapsedTime = 0;
                timerInterval = setInterval(updateTimer, 1000);
            }
        @endif
    </script>
</body>
</html>
