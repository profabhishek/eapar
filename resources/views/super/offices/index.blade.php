@extends('layouts.app')
@section('title', 'Offices & Missions')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Offices &amp; Missions</h1>
    <a class="btn btn-primary" href="{{ route('super.offices.create') }}"><i class="bi bi-plus"></i> New office</a>
</div>
<div class="card"><div class="table-responsive">
<table class="table mb-0">
    <thead><tr><th>Name</th><th>Type</th><th>City</th><th>Country</th><th>Active employees</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($offices as $o)
        <tr class="{{ $o->is_active ? '' : 'text-muted' }}">
            <td><strong>{{ $o->name }}</strong></td><td>{{ $o->type->label() }}</td><td>{{ $o->city }}</td><td>{{ $o->country }}</td>
            <td>{{ $o->users_count }}</td><td>{{ $o->is_active ? 'Active' : 'Inactive' }}</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('super.offices.edit', $o) }}">Edit</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center small-muted py-4">No offices yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
@endsection
