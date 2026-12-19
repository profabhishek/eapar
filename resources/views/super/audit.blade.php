@extends('layouts.app')
@section('title', 'Audit trail')
@section('content')
<h1 class="h3 mb-1">Audit trail</h1>
<p class="small-muted">Every login, view of another person’s APAR, change, transfer, reassignment and download is recorded here. Entries cannot be edited or deleted.</p>
<form method="GET" class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label small" for="action">Action</label>
        <select class="form-select form-select-sm" id="action" name="action"><option value="">All</option>@foreach($actions as $a)<option value="{{ $a }}" @selected(($f['action'] ?? '') === $a)>{{ $a }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label small" for="user">User name / code</label><input class="form-control form-control-sm" id="user" name="user" value="{{ $f['user'] ?? '' }}" maxlength="100"></div>
    <div class="col-md-2"><label class="form-label small" for="from">From</label><input class="form-control form-control-sm" type="date" id="from" name="from" value="{{ $f['from'] ?? '' }}"></div>
    <div class="col-md-2"><label class="form-label small" for="to">To</label><input class="form-control form-control-sm" type="date" id="to" name="to" value="{{ $f['to'] ?? '' }}"></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Filter</button></div>
</div></form>
<div class="card"><div class="table-responsive">
<table class="table table-sm mb-0 small">
    <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Description</th><th>Record</th><th>IP</th></tr></thead>
    <tbody>
    @forelse($logs as $l)
        <tr><td class="text-nowrap">{{ $l->created_at->format('d M Y H:i:s') }}</td><td>{{ $l->user?->name ?? 'System' }}<div class="small-muted">{{ $l->user?->employee_code }}</div></td>
            <td><code>{{ $l->action }}</code></td><td>{{ $l->description }}</td><td>{{ $l->subject_type }}{{ $l->subject_id ? ' #'.$l->subject_id : '' }}</td><td>{{ $l->ip_address }}</td></tr>
    @empty
        <tr><td colspan="6" class="text-center small-muted py-4">No entries.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $logs->links() }}</div>
@endsection
