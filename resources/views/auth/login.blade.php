@extends('layouts.guest')
@section('title', 'Login')
@section('content')
    <h1 class="h4 mb-3">Log in</h1>
    <form method="POST" action="{{ route('login') }}" autocomplete="off" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="login">Employee code or official email</label>
            <input class="form-control @error('login') is-invalid @enderror" id="login" name="login" value="{{ old('login') }}" maxlength="191" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" id="password" type="password" name="password" maxlength="200" required autocomplete="current-password">
        </div>
        @include('auth.partials.captcha')
        <button class="btn btn-primary w-100" type="submit">Log in</button>
    </form>
    <p class="mt-3 mb-0 small">@if(config('app.login_otp'))A one-time code will be sent to your official email. @endif<a href="{{ route('password.request') }}">Forgot password?</a></p>
@endsection
