<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · ICCR e-APAR</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<nav class="navbar navbar-dark navbar-eapar"><div class="container"><span class="navbar-brand d-flex align-items-center gap-2"><span class="brand-mark">IC</span> ICCR e-APAR</span></div></nav>
<main class="container py-5">
    <div class="card auth-card mx-auto"><div class="card-body p-4">
        <h1 class="h4">@yield('code') · @yield('title')</h1>
        <p>@yield('message')</p>
        <a class="btn btn-primary" href="{{ url('/dashboard') }}">Go to dashboard</a>
    </div></div>
</main>
</body>
</html>
