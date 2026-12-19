@extends('layouts.app')
@section('title', 'Monitoring')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h3 mb-0">Monitoring {{ $cycle ? '· '.$cycle->name : '' }}</h1>
    @if($overdueCount > 0)
    <form method="POST" action="{{ route('admin.reminders') }}">@csrf
        <button class="btn btn-warning" type="submit" data-confirm="Email a reminder for all {{ $overdueCount }} overdue APARs?"><i class="bi bi-envelope"></i> Remind all overdue ({{ $overdueCount }})</button>
    </form>
    @endif
</div>

@if(! $cycle)
    <div class="alert alert-info">No APAR cycle yet. Create one under <a href="{{ route('admin.cycles.create') }}">Cycles &amp; workflow</a>.</div>
@else
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3 col-xl"><div class="card kpi"><div class="card-body"><div class="small-muted">Total</div><div class="value">{{ $counts->sum() }}</div></div></div></div>
    @foreach(\App\Enums\AparStage::cases() as $s)
        <div class="col-6 col-md-3 col-xl"><div class="card kpi"><div class="card-body"><div class="small-muted">{{ $s->label() }}</div><div class="value">{{ $counts[$s->value] ?? 0 }}</div></div></div></div>
    @endforeach
    <div class="col-6 col-md-3 col-xl"><div class="card kpi border-danger"><div class="card-body"><div class="small-muted">Overdue</div><div class="value text-danger">{{ $overdueCount }}</div></div></div></div>
</div>

<div class="card mb-4">
    <div class="card-header"><strong>By office / Mission</strong></div>
    <div class="table-responsive"><table class="table mb-0 small">
        <thead><tr><th>Office</th>@foreach(\App\Enums\AparStage::cases() as $s)<th>{{ $s->label() }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($byOffice as $office => $row)
            <tr><td><strong>{{ $office }}</strong></td>@foreach(\App\Enums\AparStage::cases() as $s)<td>{{ $row[$s->value] ?? 0 }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="8" class="text-center small-muted">No APARs in this cycle yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>

<form method="GET" class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-2"><label class="form-label small" for="f-cycle">Cycle</label>
        <select class="form-select form-select-sm" id="f-cycle" name="cycle">@foreach($cycles as $c)<option value="{{ $c->id }}" @selected($cycle->id === $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label small" for="f-stage">Stage</label>
        <select class="form-select form-select-sm" id="f-stage" name="stage"><option value="">All</option>@foreach(\App\Enums\AparStage::cases() as $s)<option value="{{ $s->value }}" @selected(($filters['stage'] ?? '') === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label small" for="f-office">Office</label>
        <select class="form-select form-select-sm" id="f-office" name="office"><option value="">All</option>@foreach($offices as $o)<option value="{{ $o->id }}" @selected((string) ($filters['office'] ?? '') === (string) $o->id)>{{ $o->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label small" for="f-q">Name / code</label><input class="form-control form-control-sm" id="f-q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></div>
    <div class="col-md-1"><div class="form-check"><input class="form-check-input" type="checkbox" id="f-over" name="overdue" value="1" @checked($filters['overdue'] ?? false)><label class="form-check-label small" for="f-over">Overdue</label></div></div>
    <div class="col-md-1"><button class="btn btn-sm btn-primary w-100" type="submit">Filter</button></div>
</div></form>

<div class="card"><div class="table-responsive">
<table class="table mb-0">
    <thead><tr><th>Employee</th><th>Office</th><th>Stage</th><th>Reporting Officer</th><th>Reviewing Officer</th><th>Due</th><th></th></tr></thead>
    <tbody>
    @forelse($list as $a)
        <tr>
            <td><strong>{{ $a->employee->name }}</strong><div class="small-muted">{{ $a->employee->employee_code }} · {{ $a->employee_designation }}</div></td>
            <td class="small">{{ $a->employee_office }}</td>
            <td><span class="badge {{ $a->stage->badgeClass() }}">{{ $a->stage->label() }}</span>@if($a->pendingTransfer)<div class="small text-info">Transfer pending</div>@endif</td>
            <td class="small">{{ $a->reportingOfficer?->name ?? '—' }}</td>
            <td class="small">{{ $a->reviewingOfficer?->name ?? '—' }}</td>
            <td class="small {{ $a->isOverdue() ? 'text-danger fw-semibold' : '' }}">{{ $a->dueDate()?->format('d M Y') ?? '—' }}</td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="{{ route('apars.show', $a) }}">Open</a>
                @if(auth()->user()->isSuperAdmin() && in_array($a->stage, [\App\Enums\AparStage::SelfAppraisal, \App\Enums\AparStage::Reporting, \App\Enums\AparStage::Reviewing], true))
                    <a class="btn btn-sm btn-outline-dark" href="{{ route('super.reassign.edit', $a) }}">Reassign</a>
                @endif
            </td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center small-muted py-4">No APARs match.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $list->links() }}</div>
@endif
@endsection
