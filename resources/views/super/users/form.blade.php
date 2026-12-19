@extends('layouts.app')
@section('title', $user->exists ? 'Edit '.$user->name : 'New employee login')
@section('content')
<h1 class="h3 mb-3">{{ $user->exists ? 'Edit employee: '.$user->name : 'New employee login' }}</h1>
<form method="POST" action="{{ $user->exists ? route('super.users.update', $user) : route('super.users.store') }}" class="card" novalidate>
    @csrf @if($user->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label fw-semibold" for="employee_code">Employee code (login ID)</label>
            <input class="form-control @error('employee_code') is-invalid @enderror" id="employee_code" name="employee_code" value="{{ old('employee_code', $user->employee_code) }}" maxlength="30" required></div>
        <div class="col-md-5"><label class="form-label fw-semibold" for="name">Full name</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="150" required></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="email">Official email</label>
            <input class="form-control @error('email') is-invalid @enderror" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="191" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="mobile">Mobile (optional)</label>
            <input class="form-control @error('mobile') is-invalid @enderror" id="mobile" name="mobile" value="{{ old('mobile', $user->mobile) }}" maxlength="16"></div>
        <div class="col-md-5"><label class="form-label fw-semibold" for="designation_id">Designation</label>
            <select class="form-select @error('designation_id') is-invalid @enderror" id="designation_id" name="designation_id" required>
                <option value="">— Select —</option>
                @foreach($designations as $d)<option value="{{ $d->id }}" @selected((string) old('designation_id', $user->designation_id) === (string) $d->id)>{{ $d->name }} ({{ $d->service_group->label() }}, level {{ $d->level }})</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="office_id">Office / Mission</label>
            <select class="form-select @error('office_id') is-invalid @enderror" id="office_id" name="office_id" required>
                <option value="">— Select —</option>
                @foreach($offices as $o)<option value="{{ $o->id }}" @selected((string) old('office_id', $user->office_id) === (string) $o->id)>{{ $o->name }}</option>@endforeach
            </select></div>
        <div class="col-md-6"><label class="form-label fw-semibold" for="default_reporting_officer_id">Default Reporting Officer (optional)</label>
            <select class="form-select @error('default_reporting_officer_id') is-invalid @enderror" id="default_reporting_officer_id" name="default_reporting_officer_id">
                <option value="">— None —</option>
                @foreach($officers as $o)<option value="{{ $o->id }}" @selected((string) old('default_reporting_officer_id', $user->default_reporting_officer_id) === (string) $o->id)>{{ $o->displayName() }}</option>@endforeach
            </select><div class="form-text">Pre-filled when APARs are initiated. The employee can change it.</div></div>
        <div class="col-md-6"><label class="form-label fw-semibold" for="default_reviewing_officer_id">Default Reviewing Officer (optional)</label>
            <select class="form-select @error('default_reviewing_officer_id') is-invalid @enderror" id="default_reviewing_officer_id" name="default_reviewing_officer_id">
                <option value="">— None —</option>
                @foreach($officers as $o)<option value="{{ $o->id }}" @selected((string) old('default_reviewing_officer_id', $user->default_reviewing_officer_id) === (string) $o->id)>{{ $o->displayName() }}</option>@endforeach
            </select></div>
        <div class="col-md-4"><label class="form-label fw-semibold" for="role">Role in the portal</label>
            <select class="form-select" id="role" name="role" required>
                @foreach($roles as $r)<option value="{{ $r->value }}" @selected(old('role', $user->role?->value ?? 'employee') === $r->value)>{{ $r->label() }}</option>@endforeach
            </select><div class="form-text">Every role also has their own APAR. Admin = Administration Section.</div></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="is_active">Account</label>
            <select class="form-select" id="is_active" name="is_active">
                <option value="1" @selected((string) old('is_active', (int) $user->is_active) === '1')>Active</option>
                <option value="0" @selected((string) old('is_active', (int) $user->is_active) === '0')>Inactive (cannot log in)</option>
            </select></div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button class="btn btn-primary" type="submit">{{ $user->exists ? 'Save' : 'Create login and email set-password link' }}</button>
        <a class="btn btn-outline-secondary" href="{{ route('super.users.index') }}">Cancel</a>
    </div>
</form>
@endsection
