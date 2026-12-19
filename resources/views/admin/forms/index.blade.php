@extends('layouts.app')
@section('title', 'APAR forms')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">APAR forms</h1>
    <a class="btn btn-primary" href="{{ route('admin.forms.create') }}"><i class="bi bi-plus"></i> New form</a>
</div>
<p class="small-muted">Each designation is linked to one form (Super Admin → Designations). Changing a form never changes APARs already started.</p>
<div class="card"><div class="table-responsive">
<table class="table mb-0">
    <thead><tr><th>Name</th><th>Version</th><th>Fields</th><th>Designations using it</th><th>Status</th><th>Last change</th><th></th></tr></thead>
    <tbody>
    @forelse($templates as $t)
        <tr>
            <td><strong>{{ $t->name }}</strong><div class="small-muted">{{ $t->description }}</div></td>
            <td>{{ $t->version }}</td>
            <td>{{ $t->fields_count }}</td>
            <td>{{ $t->designations_count }}</td>
            <td>{!! $t->is_active ? '<span class="badge text-bg-success">Active</span>' : '<span class="badge text-bg-secondary">Inactive</span>' !!}</td>
            <td class="small">{{ $t->updated_at->format('d M Y H:i') }}</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.forms.edit', $t) }}">Edit</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center small-muted py-4">No forms yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
@endsection
