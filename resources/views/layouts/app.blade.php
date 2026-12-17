<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | EventFlow</title>
    <style>
        :root {
            --ink: #1B1530;
            --primary: #6C3CE9;
            --primary-dark: #5328C7;
            --accent: #FF6B35;
            --teal: #14B8A6;
            --bg: #F6F4FB;
            --card: #FFFFFF;
            --line: #E6E1F2;
            --muted: #7A7391;
            --soft: #EFEAFD;
            --danger: #D6344A;
            --success-bg: #E5F7EE;
            --success: #17653A;
        }
        * { box-sizing: border-box; }
        body { font-family: 'Segoe UI', Roboto, Arial, sans-serif; background: var(--bg); margin: 0; color: var(--ink); min-height: 100vh; display: flex; flex-direction: column; }
        a { color: var(--primary); }

        /* Top bar */
        nav { background: linear-gradient(90deg, var(--ink), #3A1C8C); padding: 0 24px; height: 58px; display: flex; gap: 6px; align-items: center; }
        nav a, nav button { color: #D9D2F5; text-decoration: none; background: none; border: 0; cursor: pointer; font-size: 15px; padding: 8px 12px; border-radius: 6px; font-family: inherit; }
        nav a:hover, nav button:hover { background: rgba(255,255,255,.12); color: #fff; }
        nav a.active { background: rgba(255,255,255,.18); color: #fff; }
        nav .brand { font-size: 20px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 8px; margin-right: 14px; padding-left: 0; }
        nav .brand:hover { background: none; }
        nav .brand .dot { width: 14px; height: 14px; border-radius: 50%; background: var(--accent); display: inline-block; }
        nav .brand .flow { color: var(--accent); }
        nav .spacer { flex: 1; }
        nav .user { color: #BDB2EE; font-size: 14px; margin-right: 6px; }

        .container { max-width: 1000px; width: 100%; margin: 24px auto; padding: 0 16px; flex: 1; }
        footer { text-align: center; color: var(--muted); font-size: 13px; padding: 18px; }

        /* Cards and forms */
        .card { background: var(--card); border-radius: 12px; padding: 24px; box-shadow: 0 2px 10px rgba(60, 30, 140, .07); border: 1px solid var(--line); }
        .auth-card { max-width: 430px; margin: 40px auto; border-top: 4px solid var(--primary); }
        h2 { margin-top: 0; }
        label { display: block; margin: 14px 0 4px; font-weight: 600; font-size: 14px; }
        input, select, textarea { width: 100%; padding: 9px 10px; border: 1px solid #CFC8E6; border-radius: 8px; font-size: 14px; font-family: inherit; background: #fff; }
        input:focus, select:focus, textarea:focus { outline: 2px solid var(--primary); border-color: var(--primary); }
        input.invalid { border-color: var(--danger); }
        .error { color: var(--danger); font-size: 13px; margin-top: 3px; }
        .muted { color: var(--muted); font-size: 14px; }

        /* Buttons */
        .btn { display: inline-block; background: var(--primary); color: #fff; padding: 10px 18px; border: 0; border-radius: 8px; cursor: pointer; text-decoration: none; font-size: 14px; margin-top: 16px; font-weight: 600; font-family: inherit; }
        .btn:hover { background: var(--primary-dark); }
        .btn:disabled { opacity: .5; cursor: not-allowed; }
        .btn-sm { padding: 6px 12px; margin-top: 0; font-size: 13px; }
        .btn-secondary { background: #8C84A8; }
        .btn-secondary:hover { background: #756C93; }
        .btn-danger { background: var(--danger); }
        .btn-danger:hover { background: #B02539; }

        /* Alerts */
        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; }
        .alert-success { background: var(--success-bg); color: var(--success); border-left: 4px solid var(--teal); }

        /* Dashboard cards */
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }
        .stat { text-align: center; }
        .stat .number { font-size: 42px; font-weight: 700; color: var(--primary); }
        .stats .stat:nth-child(1) { border-top: 4px solid var(--primary); }
        .stats .stat:nth-child(2) { border-top: 4px solid var(--accent); }
        .stats .stat:nth-child(2) .number { color: var(--accent); }
        .stats .stat:nth-child(3) { border-top: 4px solid var(--teal); }
        .stats .stat:nth-child(3) .number { color: var(--teal); }

        /* Tables and lists */
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px; border-bottom: 1px solid var(--line); font-size: 14px; vertical-align: top; }
        th { background: var(--soft); color: var(--primary-dark); font-weight: 600; }
        tr:hover td { background: #FBFAFF; }
        .header-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .actions { display: flex; gap: 6px; align-items: center; }
        .badge { display: inline-block; background: var(--soft); color: var(--primary-dark); padding: 2px 9px; border-radius: 10px; font-size: 12px; margin-right: 4px; font-weight: 600; }

        /* Filters */
        .filters { margin: 12px 0; }
        .filters a { margin-right: 14px; text-decoration: none; color: var(--muted); padding-bottom: 3px; }
        .filters a.active { color: var(--primary); font-weight: 700; border-bottom: 2px solid var(--accent); }
        .filter-form { display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
        .filter-form > div { flex: 1; min-width: 150px; }
        .filter-form label { margin-top: 0; }
        .inline-form { display: flex; gap: 8px; align-items: center; }
        .inline-form select { width: auto; }
        .check { display: inline-block; font-weight: normal; margin: 4px 14px 4px 0; }
        .check input { width: auto; }

        /* Pagination */
        .pagination { display: flex; gap: 4px; list-style: none; padding: 0; margin: 16px 0; }
        .page-link { display: block; padding: 6px 12px; border: 1px solid var(--line); border-radius: 6px; color: var(--primary); text-decoration: none; background: #fff; }
        .page-item.active .page-link { background: var(--primary); color: #fff; border-color: var(--primary); }
        .page-item.disabled .page-link { color: #aaa; }
    </style>
</head>
<body>
    <nav>
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="brand">
            <span class="dot"></span>Event<span class="flow">Flow</span>
        </a>
        @auth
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