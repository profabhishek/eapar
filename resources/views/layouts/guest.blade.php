<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Login') · ICCR e-APAR</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<nav class="navbar navbar-dark navbar-eapar">
    <div class="container">
        <span class="navbar-brand d-flex align-items-center gap-2">
            <span class="brand-mark">IC</span>
            <span>ICCR e-APAR <small>{{ config('app.organisation') }}</small></span>
        </span>
    </div>
</nav>
<main class="container py-5">
    <div class="card auth-card mx-auto shadow-sm">
        <div class="card-body p-4">
            @include('partials.flash')
            @yield('content')
        </div>
    </div>
    <p class="text-center small-muted mt-4">Authorised users only. All activity is logged.</p>
</main>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
