<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · ICCR e-APAR</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
@php($me = auth()->user())
<nav class="navbar navbar-dark navbar-eapar">
    <div class="container-fluid">
        <button class="navbar-toggler d-lg-none me-2" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar" aria-controls="sidebar" aria-expanded="false" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <a class="navbar-brand d-flex align-items-center gap-2 me-auto" href="{{ route('dashboard') }}">
            <span class="brand-mark">IC</span>
            <span>ICCR e-APAR <small>{{ config('app.organisation') }}</small></span>
        </a>
        <div class="d-flex align-items-center gap-3 text-white">
            <span class="d-none d-md-inline small">{{ $me->name }} · {{ $me->role->label() }}</span>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="btn btn-sm btn-outline-light" type="submit"><i class="bi bi-box-arrow-right"></i> Logout</button>
            </form>
        </div>
    </div>
</nav>
<div class="d-flex flex-column flex-lg-row">
    <aside class="sidebar collapse d-lg-block bg-white border-end p-3 no-print" id="sidebar">
        <nav class="nav flex-column" aria-label="Main">
            <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i class="bi bi-house"></i> My dashboard</a>
            <a class="nav-link {{ request()->routeIs('password.edit') ? 'active' : '' }}" href="{{ route('password.edit') }}"><i class="bi bi-key"></i> Change password</a>
            @if($me->isAdmin())
                <div class="nav-section">Admin Section</div>
                <a class="nav-link {{ request()->routeIs('admin.monitor') ? 'active' : '' }}" href="{{ route('admin.monitor') }}"><i class="bi bi-speedometer2"></i> Monitoring</a>
                <a class="nav-link {{ request()->routeIs('admin.cycles.*') ? 'active' : '' }}" href="{{ route('admin.cycles.index') }}"><i class="bi bi-calendar-range"></i> Cycles &amp; workflow</a>
                <a class="nav-link {{ request()->routeIs('admin.forms.*') ? 'active' : '' }}" href="{{ route('admin.forms.index') }}"><i class="bi bi-ui-checks"></i> APAR forms</a>
                <a class="nav-link {{ request()->routeIs('admin.grade-bands.*') ? 'active' : '' }}" href="{{ route('admin.grade-bands.edit') }}"><i class="bi bi-bar-chart-steps"></i> Grading scale</a>
                <a class="nav-link {{ request()->routeIs('admin.import.*') ? 'active' : '' }}" href="{{ route('admin.import.show') }}"><i class="bi bi-file-earmark-spreadsheet"></i> Excel upload</a>
                <a class="nav-link {{ request()->routeIs('admin.archive') ? 'active' : '' }}" href="{{ route('admin.archive') }}"><i class="bi bi-archive"></i> Archive</a>
            @endif
            @if($me->isSuperAdmin())
                <div class="nav-section">Super Admin only</div>
                <a class="nav-link {{ request()->routeIs('super.users.*') ? 'active' : '' }}" href="{{ route('super.users.index') }}"><i class="bi bi-people"></i> Employees &amp; logins</a>
                <a class="nav-link {{ request()->routeIs('super.designations.*') ? 'active' : '' }}" href="{{ route('super.designations.index') }}"><i class="bi bi-diagram-3"></i> Designations</a>
                <a class="nav-link {{ request()->routeIs('super.offices.*') ? 'active' : '' }}" href="{{ route('super.offices.index') }}"><i class="bi bi-building"></i> Offices &amp; Missions</a>
                <a class="nav-link {{ request()->routeIs('super.reassign.*') ? 'active' : '' }}" href="{{ route('super.reassign.index') }}"><i class="bi bi-arrow-left-right"></i> Reassign officers</a>
                <a class="nav-link {{ request()->routeIs('super.audit') ? 'active' : '' }}" href="{{ route('super.audit') }}"><i class="bi bi-journal-text"></i> Audit trail</a>
                <a class="nav-link {{ request()->routeIs('super.verify*') ? 'active' : '' }}" href="{{ route('super.verify') }}"><i class="bi bi-patch-check"></i> Verify PDF</a>
            @endif
        </nav>
    </aside>
    <main class="flex-grow-1 p-3 p-lg-4 content-wrap">
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
