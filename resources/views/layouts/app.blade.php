<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | EventFlow</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <nav class="topbar">
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="brand">
            <span class="dot"></span>Event<span class="flow">Flow</span>
        </a>

        @auth
            <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-label="Open menu">&#9776;</button>

            <div class="nav-menu" data-nav-menu>
                <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('projects.index') }}" class="{{ request()->routeIs('projects.*') ? 'active' : '' }}">Projects</a>
                <a href="{{ route('my-tasks') }}" class="{{ request()->routeIs('my-tasks*') ? 'active' : '' }}">My tasks</a>
                <a href="{{ route('tags.index') }}" class="{{ request()->routeIs('tags.*') ? 'active' : '' }}">Tags</a>

                <span class="spacer"></span>
                <span class="user">{{ auth()->user()->name }}</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            </div>
        @endauth
    </nav>

    <div class="container">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @yield('content')
    </div>

    <footer>EventFlow &middot; internal task manager for DotCom Event</footer>

    @stack('scripts')
</body>
</html>