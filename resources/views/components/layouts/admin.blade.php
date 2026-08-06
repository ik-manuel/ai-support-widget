<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Admin' }} — AI Support Widget</title>

    <!-- Tailwind CSS (via Vite) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js CDN for interactive state -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    @stack('scripts')
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased" x-data="{ sidebarOpen: false, sidebarCollapsed: false }">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside 
            class="fixed inset-y-0 left-0 z-30 flex flex-col transition-all duration-300 ease-in-out text-white shadow-xl lg:static"
            :class="{
                'translate-x-0': sidebarOpen,
                '-translate-x-full lg:translate-x-0': !sidebarOpen,
                'w-64': !sidebarCollapsed,
                'w-20': sidebarCollapsed
            }"
            style="background-color: #002147;"
        >
            <!-- Sidebar Header -->
            <div class="h-16 flex items-center justify-between px-4 border-b border-white/10">
                <div class="flex items-center space-x-3 overflow-hidden">
                    <div class="w-9 h-9 rounded-lg flex items-center justify-center font-bold text-lg flex-shrink-0" style="background-color: #F6931D;">
                        AI
                    </div>
                    <span class="font-bold text-lg tracking-wide truncate" x-show="!sidebarCollapsed">
                        Support Widget
                    </span>
                </div>
                <button @click="sidebarCollapsed = !sidebarCollapsed" class="hidden lg:block text-gray-300 hover:text-white p-1">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" x-show="!sidebarCollapsed"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 5l7 7-7 7M5 5l7 7-7 7" x-show="sidebarCollapsed"/>
                    </svg>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-3 py-6 space-y-1.5 overflow-y-auto">
                <a href="{{ route('admin.dashboard') }}" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.dashboard') ? 'bg-white/15 text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <x-icons.dashboard />
                    <span x-show="!sidebarCollapsed" class="truncate">Dashboard</span>
                </a>

                <a href="{{ route('admin.conversations.index') }}" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.conversations.*') ? 'bg-white/15 text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <x-icons.conversations />
                    <span x-show="!sidebarCollapsed" class="truncate">Conversations</span>
                </a>

                <a href="{{ route('admin.widget.settings') }}" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.widget.settings') ? 'bg-white/15 text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <x-icons.settings />
                    <span x-show="!sidebarCollapsed" class="truncate">Widget Settings</span>
                </a>

                <a href="{{ route('admin.widget.credentials') }}" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.widget.credentials') ? 'bg-white/15 text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <x-icons.credentials />
                    <span x-show="!sidebarCollapsed" class="truncate">API Keys</span>
                </a>

                <a href="{{ route('admin.analytics') }}" 
                   class="flex items-center space-x-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors {{ request()->routeIs('admin.analytics') ? 'bg-white/15 text-white font-semibold' : 'text-gray-300 hover:bg-white/10 hover:text-white' }}">
                    <x-icons.analytics />
                    <span x-show="!sidebarCollapsed" class="truncate">Analytics</span>
                </a>
            </nav>

            <!-- Sidebar Footer User Profile -->
            <div class="p-3 border-t border-white/10">
                <div class="flex items-center justify-between px-3 py-2">
                    <div class="flex items-center space-x-3 overflow-hidden" x-show="!sidebarCollapsed">
                        <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center font-semibold text-xs text-white">
                            {{ substr(auth('admin')->user()->name ?? 'A', 0, 1) }}
                        </div>
                        <div class="truncate">
                            <p class="text-xs font-semibold text-white truncate">{{ auth('admin')->user()->name ?? 'Admin' }}</p>
                            <p class="text-[10px] text-gray-400 truncate">{{ auth('admin')->user()->email ?? '' }}</p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" title="Logout" class="p-1.5 text-gray-300 hover:text-white hover:bg-white/10 rounded-lg transition">
                            <x-icons.logout />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Top Navbar -->
            <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-4 lg:px-8">
                <div class="flex items-center space-x-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-md text-gray-600 hover:text-gray-900 hover:bg-gray-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="text-lg font-bold text-gray-900">{{ $title ?? 'Dashboard' }}</h1>
                </div>

                @if(session('status'))
                    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)" class="flex items-center px-4 py-2 text-sm bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg shadow-sm">
                        <span>{{ session('status') }}</span>
                    </div>
                @endif
            </header>

            <!-- Page Content -->
            <main class="flex-1 overflow-y-auto p-4 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
