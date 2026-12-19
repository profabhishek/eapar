@extends('layouts.guest')
@section('title', 'Set password')
@section('content')
    <h1 class="h4 mb-3">Set your password</h1>
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="mb-3">
            <label class="form-label" for="email">Official email</label>
            <input class="form-control" id="email" type="email" name="email" value="{{ old('email', $email) }}" maxlength="191" required>
        </div>
        @include('auth.partials.password-fields')
        <button class="btn btn-primary w-100" type="submit">Save password</button>
    </form>
@endsection
