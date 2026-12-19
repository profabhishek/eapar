@extends('layouts.guest')
@section('title', 'Forgot password')
@section('content')
    <h1 class="h4 mb-3">Forgot password</h1>
    <form method="POST" action="{{ route('password.email') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label class="form-label" for="email">Official email</label>
            <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" maxlength="191" required autofocus>
        </div>
        @include('auth.partials.captcha')
        <button class="btn btn-primary w-100" type="submit">Email me a link</button>
    </form>
    <p class="mt-3 mb-0 small"><a href="{{ route('login') }}">Back to login</a></p>
@endsection
