@extends('layouts.guest')
@section('title', 'Login code')
@section('content')
    <h1 class="h4 mb-2">Enter login code</h1>
    <p class="small-muted">We have emailed a 6-digit code to your official email. It is valid for 10 minutes.</p>
    <form method="POST" action="{{ route('otp.verify') }}" autocomplete="off" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="code">Login code</label>
            <input class="form-control form-control-lg text-center @error('code') is-invalid @enderror" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code">
        </div>
        <button class="btn btn-primary w-100" type="submit">Log in</button>
    </form>
    <form method="POST" action="{{ route('otp.resend') }}" class="mt-3">
        @csrf
        <button class="btn btn-link p-0" type="submit">Send a new code</button>
        <span class="mx-1">·</span>
        <a href="{{ route('login') }}">Start again</a>
    </form>
@endsection
