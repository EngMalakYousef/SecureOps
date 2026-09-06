<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - SecureOps Enterprise</title>

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --sidebar-bg: #0f172a;
            --sidebar-hover: #1e293b;
            --sidebar-active: #2563eb;
            --topbar-height: 70px;
            --sidebar-width: 260px;
            --content-bg: #f8fafc;
            --card-border: #e2e8f0;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--content-bg);
            color: #1e293b;
            min-height: 100vh;
            display: flex;
        }

        /* Sidebar Styling */
        #sidebar {
            width: var(--sidebar-width);
            background-color: var(--sidebar-bg);
            color: #f8fafc;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-y: auto;
            border-right: 1px solid rgba(255, 255, 255, 0.05);
        }

        .sidebar-brand {
            height: var(--topbar-height);
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
            text-decoration: none;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .sidebar-brand i {
            color: #38bdf8;
            margin-right: 0.65rem;
            font-size: 1.5rem;
        }

        .sidebar-nav {
            padding: 1.25rem 0.75rem;
            flex: 1;
        }

        .nav-header {
            font-size: 0.7rem;
            text-transform: uppercase;
            font-weight: 700;
            color: #64748b;
            letter-spacing: 0.75px;
            padding: 0.75rem 0.75rem 0.35rem;
        }

        .sidebar-nav .nav-link {
            color: #94a3b8;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.65rem 0.85rem;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            margin-bottom: 0.25rem;
            transition: all 0.2s;
            text-decoration: none;
        }

        .sidebar-nav .nav-link i {
            font-size: 1.15rem;
            margin-right: 0.75rem;
            color: #64748b;
            transition: color 0.2s;
        }

        .sidebar-nav .nav-link:hover {
            color: #ffffff;
            background-color: var(--sidebar-hover);
        }

        .sidebar-nav .nav-link:hover i {
            color: #38bdf8;
        }

        .sidebar-nav .nav-link.active {
            color: #ffffff;
            background-color: var(--sidebar-active);
        }

        .sidebar-nav .nav-link.active i {
            color: #ffffff;
        }

        /* Main Content & Topbar */
        #main-wrapper {
            margin-left: var(--sidebar-width);
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 100vh;
        }

        #topbar {
            height: var(--topbar-height);
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .page-content {
            padding: 2rem;
            flex: 1;
        }

        /* Cards & Components */
        .card {
            border: 1px solid var(--card-border);
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
            margin-bottom: 1.5rem;
        }

        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid var(--card-border);
            padding: 1rem 1.25rem;
            font-weight: 600;
        }

        .stat-card {
            border-radius: 0.75rem;
            border: 1px solid var(--card-border);
            padding: 1.25rem;
            background: #ffffff;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        /* Priority & Status Badges */
        .badge-priority-critical { background-color: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
        .badge-priority-high { background-color: #ffedd5; color: #ea580c; border: 1px solid #fed7aa; }
        .badge-priority-medium { background-color: #fef9c3; color: #ca8a04; border: 1px solid #fef08a; }
        .badge-priority-low { background-color: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        .badge-status-pending { background-color: #fef3c7; color: #d97706; }
        .badge-status-in_progress { background-color: #e0f2fe; color: #0284c7; }
        .badge-status-completed { background-color: #dcfce7; color: #16a34a; }
        .badge-status-cancelled { background-color: #f1f5f9; color: #64748b; }
        .badge-status-open { background-color: #e0e7ff; color: #4f46e5; }
        .badge-status-resolved { background-color: #dcfce7; color: #16a34a; }
        .badge-status-closed { background-color: #f1f5f9; color: #475569; }

        .table > :not(caption) > * > * {
            padding: 0.85rem 1rem;
        }

        /* Responsive Mobile Styles */
        @media (max-width: 991.98px) {
            #sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            #sidebar.show {
                margin-left: 0;
            }
            #main-wrapper {
                margin-left: 0;
            }
            #topbar {
                padding: 0 1rem;
            }
            .page-content {
                padding: 1rem;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <!-- Sidebar -->
    <nav id="sidebar">
        <a href="{{ route('dashboard') }}" class="sidebar-brand">
            <i class="bi bi-shield-lock-fill"></i>
            <span>SecureOps</span>
        </a>

        <div class="sidebar-nav">
            <div class="nav-header">Core Overview</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2-fill"></i>
                <span>Dashboard</span>
            </a>

            <div class="nav-header">Work Management</div>
            <a href="{{ route('tasks.index') }}" class="nav-link {{ request()->routeIs('tasks.*') ? 'active' : '' }}">
                <i class="bi bi-check2-square"></i>
                <span>Tasks</span>
            </a>
            <a href="{{ route('tickets.index') }}" class="nav-link {{ request()->routeIs('tickets.*') ? 'active' : '' }}">
                <i class="bi bi-headset"></i>
                <span>Support Tickets</span>
            </a>

            <div class="nav-header">Organization</div>
            <a href="{{ route('departments.index') }}" class="nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
                <i class="bi bi-building"></i>
                <span>Departments</span>
            </a>
            @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                <a href="{{ route('users.index') }}" class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i>
                    <span>Users & RBAC</span>
                </a>
            @endif

            @if(Auth::user()->isAdmin() || Auth::user()->isManager())
                <div class="nav-header">Security & Compliance</div>
                <a href="{{ route('audit.index') }}" class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i>
                    <span>Audit Logs</span>
                </a>
            @endif

            <div class="nav-header">Account</div>
            <a href="{{ route('profile.show') }}" class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                <i class="bi bi-person-badge"></i>
                <span>My Profile & Security</span>
            </a>
            <a href="{{ route('notifications.index') }}" class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}">
                <i class="bi bi-bell"></i>
                <span>Notifications</span>
            </a>
        </div>

        <!-- Sidebar User Footer -->
        <div class="p-3 border-top border-secondary border-opacity-25 d-flex align-items-center">
            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold me-2" style="width: 38px; height: 38px; font-size: 0.9rem;">
                {{ strtoupper(substr(Auth::user()->name, 0, 2)) }}
            </div>
            <div class="overflow-hidden me-auto">
                <div class="fw-semibold text-truncate text-white text-sm" style="font-size: 0.85rem;">{{ Auth::user()->name }}</div>
                <div class="text-xs text-secondary text-truncate" style="font-size: 0.75rem;">
                    <span class="badge bg-secondary bg-opacity-50 text-white">{{ ucfirst(Auth::user()->role?->name ?? 'User') }}</span>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Wrapper -->
    <div id="main-wrapper">
        <!-- Topbar -->
        <header id="topbar">
            <div class="d-flex align-items-center">
                <button class="btn btn-outline-secondary d-lg-none me-2" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-dark d-none d-sm-block">@yield('page_title', 'Overview')</h5>
            </div>

            <div class="d-flex align-items-center gap-3">
                <!-- Notifications Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light position-relative rounded-circle p-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell fs-5 text-secondary"></i>
                        @if(Auth::user()->unreadNotifications->count() > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                {{ Auth::user()->unreadNotifications->count() }}
                            </span>
                        @endif
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" style="width: 320px; max-height: 400px; overflow-y: auto;">
                        <li class="dropdown-header d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-dark">Notifications</span>
                            @if(Auth::user()->unreadNotifications->count() > 0)
                                <form action="{{ route('notifications.read-all') }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-link p-0 text-xs text-decoration-none" style="font-size: 0.75rem;">Mark all as read</button>
                                </form>
                            @endif
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        @forelse(Auth::user()->notifications()->take(5)->get() as $notification)
                            <li>
                                <div class="dropdown-item p-2 {{ $notification->read_at ? 'text-muted' : 'bg-light fw-medium' }}">
                                    <div class="d-flex align-items-start gap-2">
                                        <i class="bi bi-info-circle text-primary mt-1"></i>
                                        <div class="flex-grow-1" style="font-size: 0.8rem;">
                                            <div>{{ $notification->data['message'] ?? 'New system notification' }}</div>
                                            <small class="text-muted">{{ $notification->created_at->diffForHumans() }}</small>
                                        </div>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li><span class="dropdown-item text-center text-muted py-3">No notifications</span></li>
                        @endforelse
                        <li><hr class="dropdown-divider my-1"></li>
                        <li><a class="dropdown-item text-center text-primary text-sm fw-semibold" href="{{ route('notifications.index') }}">View all notifications</a></li>
                    </ul>
                </div>

                <!-- User Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2 rounded-pill px-3 py-1 border" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 28px; height: 28px; font-size: 0.75rem;">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                        <span class="fw-semibold text-sm d-none d-md-inline">{{ Auth::user()->name }}</span>
                        <i class="bi bi-chevron-down text-muted text-xs"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-header">
                            <div class="fw-bold text-dark">{{ Auth::user()->name }}</div>
                            <div class="text-xs text-muted">{{ Auth::user()->email }}</div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('tasks.index') }}"><i class="bi bi-list-task me-2"></i>My Tasks</a></li>
                        <li><a class="dropdown-item" href="{{ route('tickets.index') }}"><i class="bi bi-headset me-2"></i>My Tickets</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Page Content -->
        <main class="page-content">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Sidebar toggle for mobile
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            document.getElementById('sidebar').classList.toggle('show');
        });
    </script>
    @stack('scripts')
</body>
</html>
