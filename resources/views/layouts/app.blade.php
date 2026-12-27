<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="app-shell">
        <aside class="app-sidebar" id="appSidebar">
            <div class="sidebar-brand">
                <a href="{{ route('dashboard') }}" class="brand-link">
                    <span class="brand-mark"><i class="bi bi-layers-half"></i></span>
                    <span class="brand-text">
                        <strong>Hashmi Brothers</strong>
                        <small>Production Manager</small>
                    </span>
                </a>
            </div>

            <nav class="sidebar-nav">
                <div class="nav-section-label">Operations</div>
                <a href="{{ route('dashboard') }}" class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a href="{{ route('cutting.index') }}" class="sidebar-link {{ request()->routeIs('cutting.*') ? 'active' : '' }}">
                    <i class="bi bi-scissors"></i> Cutting Production
                </a>
                <a href="{{ route('ruff.index') }}" class="sidebar-link {{ request()->routeIs('ruff.*') ? 'active' : '' }}">
                    <i class="bi bi-scissors"></i> Ruff Production
                </a>
                <a href="{{ route('complete.index') }}" class="sidebar-link {{ request()->routeIs('complete.*') ? 'active' : '' }}">
                    <i class="bi bi-check2-circle"></i> Complete Production
                </a>
                <a href="{{ route('packing.index') }}" class="sidebar-link {{ request()->routeIs('packing.*') ? 'active' : '' }}">
                    <i class="bi bi-box-seam"></i> Packing Production
                </a>
                <a href="{{ route('damage.index') }}" class="sidebar-link {{ request()->routeIs('damage.*') ? 'active' : '' }}">
                    <i class="bi bi-exclamation-diamond"></i> Damage Products
                </a>
                <a href="{{ route('inventory.index') }}" class="sidebar-link {{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                    <i class="bi bi-boxes"></i> Inventory
                </a>

                <div class="nav-section-label">Reports</div>
                <a href="{{ route('reports.weekly') }}" class="sidebar-link {{ request()->routeIs('reports.weekly*') ? 'active' : '' }}">
                    <i class="bi bi-calendar-week"></i> Weekly Report
                </a>
                <a href="{{ route('reports.cross-check') }}" class="sidebar-link {{ request()->routeIs('reports.cross-check*') ? 'active' : '' }}">
                    <i class="bi bi-clipboard-check"></i> Cross-Check Report
                </a>

                <div class="nav-section-label">Masters</div>
                <a href="{{ route('employees.index') }}" class="sidebar-link {{ request()->routeIs('employees.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> Employees
                </a>
                <a href="{{ route('articles.index') }}" class="sidebar-link {{ request()->routeIs('articles.*') ? 'active' : '' }}">
                    <i class="bi bi-box-seam"></i> Articles
                </a>
                <a href="{{ route('colors.index') }}" class="sidebar-link {{ request()->routeIs('colors.*') ? 'active' : '' }}">
                    <i class="bi bi-palette"></i> Colors
                </a>
                <a href="{{ route('rates.index') }}" class="sidebar-link {{ request()->routeIs('rates.*') ? 'active' : '' }}">
                    <i class="bi bi-cash-coin"></i> Rate Master
                </a>

                <div class="nav-section-label">Accounts</div>
                <a href="{{ route('payments.index') }}" class="sidebar-link {{ request()->routeIs('payments.*') ? 'active' : '' }}">
                    <i class="bi bi-wallet2"></i> Cash Payments
                </a>
                <a href="{{ route('ledgers.index') }}" class="sidebar-link {{ request()->routeIs('ledgers.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text"></i> Employee Ledger
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="sidebar-note">
                    <i class="bi bi-lightning-charge-fill"></i>
                    <div>
                        <strong>Factory floor ready</strong>
                        <span>Cutting, Ruff, Complete, Packing, damage, inventory and payables in one place.</span>
                    </div>
                </div>
            </div>
        </aside>

        <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

        <div class="app-main">
            <header class="app-topbar">
                <button type="button" class="topbar-toggle" id="sidebarToggle" aria-label="Toggle navigation">
                    <i class="bi bi-list"></i>
                </button>

                <div class="topbar-breadcrumb">
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                            <li class="breadcrumb-item active" aria-current="page">@yield('title', 'Dashboard')</li>
                        </ol>
                    </nav>
                </div>

                <div class="topbar-right">
                    <a href="{{ route('payments.create') }}" class="btn btn-primary btn-sm topbar-pay-shortcut" title="Cash Payment">
                        <i class="bi bi-cash-stack"></i> <span>Cash Payment</span>
                    </a>
                    <span class="topbar-date"><i class="bi bi-calendar3"></i> {{ now()->format('d M Y') }}</span>
                    <div class="topbar-avatar" title="Hashmi Brothers">HB</div>
                </div>
            </header>

            <main class="app-content">
                @include('partials.flash')
                @yield('content')
            </main>

            <footer class="app-footer">
                <span>&copy; {{ date('Y') }} Hashmi Brothers. Production Manager.</span>
                <span>Simple records. Clear payables.</span>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    <script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}"></script>
    @stack('scripts')
</body>
</html>
