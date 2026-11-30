<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CargoTrace') - Global Shipment Visibility Platform</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        }
                    }
                }
            }
        }
    </script>
    <!-- Feather Icons -->
    <script src="https://unpkg.com/feather-icons"></script>
    <!-- Leaflet CSS & JS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
    @stack('styles')
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">

    <!-- Top Navigation Bar -->
    <nav class="bg-slate-900 border-b border-slate-800 text-white sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center font-bold text-white text-xl tracking-wider shadow">
                        CT
                    </div>
                    <div>
                        <a href="{{ route('dashboard') }}" class="font-bold text-lg text-white tracking-tight flex items-center gap-1.5">
                            CargoTrace
                            <span class="text-xs font-semibold px-2 py-0.5 rounded bg-blue-500/20 text-blue-400 border border-blue-500/30">UAS Web 2</span>
                        </a>
                        <p class="text-xs text-slate-400">Global Shipment Visibility & Tracking Platform</p>
                    </div>
                </div>

                @auth
                <!-- Center Links -->
                <div class="hidden md:flex items-center space-x-1">
                    <a href="{{ route('dashboard') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('shipments.index') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('shipments.*') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Shipments
                    </a>
                    <a href="{{ route('operational.exceptions') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('operational.exceptions') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Exceptions
                    </a>
                    @if(Auth::user()->isAdmin())
                    <a href="{{ route('operational.audit_logs') }}" class="px-3 py-2 rounded-md text-sm font-medium {{ request()->routeIs('operational.audit_logs') ? 'bg-slate-800 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        Audit Logs
                    </a>
                    @endif
                </div>

                <!-- Right Profile / Notifications -->
                <div class="flex items-center space-x-4">
                    <a href="{{ route('operational.notifications') }}" class="relative p-2 text-slate-400 hover:text-white rounded-full hover:bg-slate-800">
                        <i data-feather="bell" class="w-5 h-5"></i>
                        @php
                            $unreadCount = Auth::user()->notifications()->where('is_read', false)->count();
                        @endphp
                        @if($unreadCount > 0)
                            <span class="absolute top-1.5 right-1.5 flex h-2 w-2">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                            </span>
                        @endif
                    </a>

                    <div class="flex items-center space-x-3 border-l border-slate-700 pl-4">
                        <div class="text-right hidden sm:block">
                            <p class="text-xs font-semibold text-white leading-none">{{ Auth::user()->name }}</p>
                            <span class="text-[10px] font-bold uppercase tracking-wider px-1.5 py-0.5 rounded mt-0.5 inline-block
                                {{ Auth::user()->isAdmin() ? 'bg-purple-900/60 text-purple-300 border border-purple-700' : (Auth::user()->isOperator() ? 'bg-blue-900/60 text-blue-300 border border-blue-700' : 'bg-emerald-900/60 text-emerald-300 border border-emerald-700') }}">
                                {{ Auth::user()->role }}
                            </span>
                        </div>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="p-2 text-slate-400 hover:text-red-400 hover:bg-slate-800 rounded-lg text-xs" title="Logout">
                                <i data-feather="log-out" class="w-5 h-5"></i>
                            </button>
                        </form>
                    </div>
                </div>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Flash Messages -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4 w-full">
        @if(session('success'))
            <div class="p-4 mb-4 text-sm text-emerald-800 rounded-lg bg-emerald-50 border border-emerald-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-feather="check-circle" class="w-5 h-5 text-emerald-600"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-800 font-bold">&times;</button>
            </div>
        @endif

        @if(session('warning'))
            <div class="p-4 mb-4 text-sm text-amber-800 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-feather="alert-triangle" class="w-5 h-5 text-amber-600"></i>
                    <span>{{ session('warning') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-amber-600 hover:text-amber-800 font-bold">&times;</button>
            </div>
        @endif

        @if(session('error') || $errors->any())
            <div class="p-4 mb-4 text-sm text-rose-800 rounded-lg bg-rose-50 border border-rose-200">
                <div class="flex items-center gap-2 mb-1">
                    <i data-feather="x-circle" class="w-5 h-5 text-rose-600"></i>
                    <span class="font-semibold">{{ session('error') ?? 'Please check the errors below:' }}</span>
                </div>
                @if($errors->any())
                    <ul class="list-disc list-inside text-xs mt-1 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row justify-between items-center gap-2">
            <div>
                <strong>CargoTrace</strong> &bull; Web Programming 2 UAS Final Project Portfolio
            </div>
            <div>
                Built with Laravel 10 &bull; MySQL &bull; REST API Sanctum &bull; Leaflet.js &bull; Chart.js
            </div>
        </div>
    </footer>

    <script>
        feather.replace();
    </script>
    @stack('scripts')
</body>
</html>
