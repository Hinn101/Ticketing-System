<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle ?? 'Admin Panel' }} - {{ $systemName ?? 'Ticketing Admin' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@500;700;800&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg: #edf2f7;
            --bg-soft: #f8fbff;
            --ink: #122432;
            --ink-soft: #5e7488;
            --brand: #0d6f72;
            --brand-soft: #dff6f5;
            --danger: #b73333;
            --warn: #9f650d;
            --success: #1f7c3d;
            --card: #ffffff;
            --line: #d5e1ea;
            --shadow: 0 14px 36px rgba(19, 42, 61, 0.11);
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            margin: 0;
            min-height: 100%;
            background: linear-gradient(180deg, #eff5fb 0%, #e9f0f5 100%);
            color: var(--ink);
        }

        body {
            font-family: "Public Sans", sans-serif;
        }

        .admin-shell {
            display: grid;
            grid-template-columns: 260px minmax(0, 1fr);
            min-height: 100vh;
        }

        .sidebar {
            background: radial-gradient(140% 120% at 18% 8%, #2d9094 0%, #195f74 36%, #113c56 100%);
            color: #e7f5fb;
            padding: 22px 14px;
            position: sticky;
            top: 0;
            height: 100vh;
            box-shadow: inset -1px 0 0 rgba(227, 245, 251, 0.15);
        }

        .brand {
            padding: 8px 10px 16px;
            border-bottom: 1px solid rgba(223, 242, 250, 0.25);
            margin-bottom: 16px;
        }

        .brand h1 {
            margin: 0;
            font-family: "Manrope", sans-serif;
            font-size: 18px;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: 0.01em;
        }

        .brand p {
            margin: 6px 0 0;
            font-size: 12px;
            opacity: 0.9;
        }

        .nav {
            display: grid;
            gap: 8px;
            padding: 4px 6px;
        }

        .nav a {
            text-decoration: none;
            color: #e8f4fa;
            font-weight: 600;
            font-size: 14px;
            padding: 10px 12px;
            border-radius: 10px;
            transition: background-color 0.2s ease, transform 0.2s ease;
        }

        .nav a:hover {
            background: rgba(230, 244, 252, 0.16);
            transform: translateY(-1px);
        }

        .nav a.active {
            color: #103b55;
            background: #e9f8ff;
        }

        .sidebar-footer {
            position: absolute;
            left: 20px;
            right: 20px;
            bottom: 24px;
        }

        .sidebar-footer form {
            margin: 0;
        }

        .logout-btn {
            width: 100%;
            border: 1px solid rgba(228, 245, 252, 0.4);
            border-radius: 10px;
            background: transparent;
            color: #dff0f9;
            font-family: "Public Sans", sans-serif;
            font-weight: 600;
            padding: 10px 12px;
            cursor: pointer;
        }

        .logout-btn:hover {
            background: rgba(230, 244, 252, 0.14);
        }

        .content-area {
            padding: 26px 28px;
        }

        .topbar {
            margin-bottom: 20px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }

        .topbar h2 {
            margin: 0;
            font-family: "Manrope", sans-serif;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: 0.01em;
        }

        .topbar .stamp {
            font-size: 13px;
            color: var(--ink-soft);
            font-weight: 600;
        }

        .card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 14px;
            box-shadow: var(--shadow);
            padding: 16px;
        }

        .flash {
            margin-bottom: 14px;
            padding: 11px 12px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
        }

        .flash.success {
            background: #e7f6eb;
            color: var(--success);
            border: 1px solid #b7e0c2;
        }

        .flash.error {
            background: #fbeaea;
            color: var(--danger);
            border: 1px solid #efc3c3;
        }

        .flash.warning {
            background: #fcf3df;
            color: var(--warn);
            border: 1px solid #efd5a2;
        }

        .btn {
            border: 0;
            border-radius: 10px;
            padding: 10px 14px;
            font-weight: 700;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, #0e7073 0%, #17908d 100%);
            color: #f3fffe;
        }

        .btn-secondary {
            background: #eff6fd;
            color: #144264;
            border: 1px solid #cfe0f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            text-align: left;
            padding: 11px 10px;
            border-bottom: 1px solid #e7eef4;
            font-size: 13px;
        }

        th {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #527085;
            font-weight: 700;
        }

        tr:hover td {
            background: #fafcff;
        }

        .badge {
            display: inline-block;
            border-radius: 999px;
            padding: 4px 9px;
            font-size: 11px;
            font-weight: 700;
        }

        .badge.success {
            background: #e5f5ea;
            color: #1c7c3c;
        }

        .badge.warn {
            background: #fff2da;
            color: #a06b1a;
        }

        .badge.error {
            background: #fbe6e6;
            color: #aa3434;
        }

        .badge.info {
            background: #e7f1fc;
            color: #2f6289;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .field {
            display: grid;
            gap: 6px;
            margin-bottom: 12px;
        }

        .field label {
            font-size: 13px;
            font-weight: 700;
            color: #365165;
        }

        .field input,
        .field select,
        .field textarea {
            width: 100%;
            border: 1px solid #c8d8e5;
            border-radius: 10px;
            padding: 10px 11px;
            font-size: 14px;
            font-family: "Public Sans", sans-serif;
            color: #1a3348;
            background: #fdfefe;
        }

        .field textarea {
            min-height: 96px;
            resize: vertical;
        }

        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: none;
            border-color: #159090;
            box-shadow: 0 0 0 4px rgba(21, 144, 144, 0.14);
        }

        @media (max-width: 980px) {
            .admin-shell {
                grid-template-columns: 1fr;
            }

            .sidebar {
                position: relative;
                height: auto;
            }

            .sidebar-footer {
                position: static;
                margin-top: 16px;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="admin-shell">
        <aside class="sidebar">
            <div class="brand">
                <h1>{{ $systemName ?? 'Ticketing Admin' }}</h1>
                <p>Operations & Validation Console</p>
            </div>

            <nav class="nav">
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
                <a href="{{ route('admin.tickets.index') }}" class="{{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}">Tickets</a>
                <a href="{{ route('admin.validate') }}" class="{{ request()->routeIs('admin.validate*') ? 'active' : '' }}">Scan & Validate</a>
                <a href="{{ route('admin.settings') }}" class="{{ request()->routeIs('admin.settings*') ? 'active' : '' }}">General Settings</a>
            </nav>

            <div class="sidebar-footer">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </div>
        </aside>

        <section class="content-area">
            <div class="topbar">
                <h2>{{ $pageTitle ?? 'Admin' }}</h2>
                <div class="stamp">Updated {{ now()->format('D, d M Y H:i') }}</div>
            </div>

            @if (session('status'))
                <div class="flash success">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="flash error">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="flash error">
                    {{ $errors->first() }}
                </div>
            @endif

            @yield('content')
        </section>
    </div>

    @stack('scripts')
</body>
</html>
