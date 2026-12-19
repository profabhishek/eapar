@extends('layouts.app')
@section('title', 'Change password')
@section('content')
    <h1 class="h3 mb-3">Change password</h1>
    <div class="card"><div class="card-body">
        <form method="POST" action="{{ route('password.change') }}" class="col-lg-6" novalidate>
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label" for="current_password">Current password</label>
                <input class="form-control" id="current_password" type="password" name="current_password" maxlength="200" required autocomplete="current-password">
            </div>
            @include('auth.partials.password-fields')
            <button class="btn btn-primary" type="submit">Change password</button>
        </form>
    </div></div>
@endsection
