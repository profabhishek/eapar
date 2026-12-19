@extends('layouts.app')
@section('title', 'Reassign officers')
@section('content')
<h1 class="h3 mb-1">Reassign Reporting / Reviewing Officers</h1>
<p class="small-muted">Cases that need attention are listed below. To reassign any other APAR, open it from <a href="{{ route('admin.monitor') }}">Monitoring</a> and click “Reassign”. A reassignment takes effect at once and is recorded in the audit trail.</p>

@foreach([
    ['Transfer declined – APAR still with the original officer', $declined, 'transfer'],
    ['Transfer requests waiting more than 7 days', $oldPending, 'transfer'],
] as [$title, $rows, $kind])
<div class="card mb-4">
    <div class="card-header"><strong>{{ $title }} ({{ $rows->count() }})</strong></div>
    <div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Employee</th><th>Role</th><th>From</th><th>To</th><th>Reason</th><th>Reply</th><th></th></tr></thead>
        <tbody>
        @forelse($rows as $t)
            <tr><td>{{ $t->apar->employee->name }}</td><td>{{ $t->roleLabel() }}</td><td>{{ $t->fromUser->name }}</td><td>{{ $t->toUser->name }}</td>
                <td class="small">{{ $t->reason }}</td><td class="small">{{ $t->response_remark }}</td>
                <td class="text-end"><a class="btn btn-sm btn-primary" href="{{ route('super.reassign.edit', $t->apar_id) }}">Reassign</a></td></tr>
        @empty
            <tr><td colspan="7" class="text-center small-muted">None.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endforeach

<div class="card mb-4">
    <div class="card-header"><strong>Pending with an inactive officer ({{ $inactiveOfficer->count() }})</strong></div>
    <div class="table-responsive"><table class="table mb-0">
        <thead><tr><th>Employee</th><th>Stage</th><th>Reporting Officer</th><th>Reviewing Officer</th><th></th></tr></thead>
        <tbody>
        @forelse($inactiveOfficer as $a)
            <tr><td>{{ $a->employee->name }}</td><td>{{ $a->stage->label() }}</td><td>{{ $a->reportingOfficer?->name }}</td><td>{{ $a->reviewingOfficer?->name }}</td>
                <td class="text-end"><a class="btn btn-sm btn-primary" href="{{ route('super.reassign.edit', $a) }}">Reassign</a></td></tr>
        @empty
            <tr><td colspan="5" class="text-center small-muted">None.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
