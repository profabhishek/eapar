@extends('layouts.app')
@section('title', 'Employees & logins')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Employees &amp; logins</h1>
    <div class="d-flex gap-2">
        <a class="btn btn-outline-primary" href="{{ route('admin.import.show') }}"><i class="bi bi-file-earmark-spreadsheet"></i> Excel upload</a>
        <a class="btn btn-primary" href="{{ route('super.users.create') }}"><i class="bi bi-person-plus"></i> New employee login</a>
    </div>
</div>
<form method="GET" class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-4"><label class="form-label small" for="q">Name, code or email</label><input class="form-control form-control-sm" id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></div>
    <div class="col-md-3"><label class="form-label small" for="office">Office</label>
        <select class="form-select form-select-sm" id="office" name="office"><option value="">All</option>@foreach($offices as $o)<option value="{{ $o->id }}" @selected((string) ($filters['office'] ?? '') === (string) $o->id)>{{ $o->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small" for="role">Role</label>
        <select class="form-select form-select-sm" id="role" name="role"><option value="">All</option>@foreach(\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected(($filters['role'] ?? '') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small" for="status">Status</label>
        <select class="form-select form-select-sm" id="status" name="status"><option value="">All</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Inactive</option></select></div>
    <div class="col-md-1"><button class="btn btn-sm btn-primary w-100" type="submit">Filter</button></div>
</div></form>
<div class="card"><div class="table-responsive">
<table class="table mb-0">
    <thead><tr><th>Code</th><th>Name</th><th>Designation</th><th>Office</th><th>Role</th><th>Login</th><th></th></tr></thead>
    <tbody>
    @forelse($users as $u)
        <tr class="{{ $u->is_active ? '' : 'text-muted' }}">
            <td>{{ $u->employee_code }}</td>
            <td><strong>{{ $u->name }}</strong><div class="small-muted">{{ $u->email }}</div></td>
            <td class="small">{{ $u->designation->name }}</td>
            <td class="small">{{ $u->office->name }}</td>
            <td><span class="badge {{ $u->isSuperAdmin() ? 'text-bg-dark' : ($u->isAdmin() ? 'text-bg-info' : 'text-bg-light') }}">{{ $u->role->label() }}</span></td>
            <td class="small">@if(! $u->is_active)<span class="badge text-bg-secondary">Inactive</span>@elseif(! $u->password)<span class="badge text-bg-warning">Password not set</span>@else Last login {{ $u->last_login_at?->format('d M Y') ?? 'never' }}@endif</td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="{{ route('super.users.edit', $u) }}">Edit</a>
                @if($u->is_active)
                <form method="POST" action="{{ route('super.users.invite', $u) }}" class="d-inline">@csrf
                    <button class="btn btn-sm btn-outline-secondary" type="submit" data-confirm="Email a set-password link to {{ $u->email }}?">Send password link</button></form>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center small-muted py-4">No employees found.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
