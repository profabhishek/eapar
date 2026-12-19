@extends('layouts.app')
@section('title', 'Designations')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Designations</h1>
    <a class="btn btn-primary" href="{{ route('super.designations.create') }}"><i class="bi bi-plus"></i> New designation</a>
</div>
<p class="small-muted">The seniority level decides who can be a Reporting / Reviewing Officer: the RO must have a higher level than the employee, and the RVO must not be lower than the RO.</p>
<div class="card"><div class="table-responsive">
<table class="table mb-0">
    <thead><tr><th>Designation</th><th>Group</th><th>Seniority level</th><th>APAR form</th><th>Active employees</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($designations as $d)
        <tr class="{{ $d->is_active ? '' : 'text-muted' }}">
            <td><strong>{{ $d->name }}</strong></td><td>{{ $d->service_group->label() }}</td><td>{{ $d->level }}</td>
            <td>{!! $d->formTemplate ? e($d->formTemplate->name) : '<span class="text-danger">None – APARs cannot be initiated</span>' !!}</td>
            <td>{{ $d->users_count }}</td>
            <td>{{ $d->is_active ? 'Active' : 'Inactive' }}</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('super.designations.edit', $d) }}">Edit</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center small-muted py-4">No designations yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
@endsection
