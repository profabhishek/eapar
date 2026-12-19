@extends('layouts.app')
@section('title', 'APAR cycles')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">APAR cycles &amp; workflow</h1>
    <a class="btn btn-primary" href="{{ route('admin.cycles.create') }}"><i class="bi bi-plus"></i> New cycle</a>
</div>
<div class="card"><div class="table-responsive">
<table class="table mb-0">
    <thead><tr><th>Cycle</th><th>Period</th><th>Due dates (Self / RO / RVO / Admin)</th><th>Stages</th><th>APARs</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($cycles as $c)
        <tr>
            <td><strong>{{ $c->name }}</strong></td>
            <td class="small">{{ $c->period_from->format('d M Y') }} – {{ $c->period_to->format('d M Y') }}</td>
            <td class="small">{{ $c->self_appraisal_due->format('d M') }} / {{ $c->reporting_due->format('d M') }} / {{ $c->reviewing_due->format('d M') }} / {{ $c->admin_due->format('d M Y') }}</td>
            <td class="small">RVO {{ $c->reviewing_enabled ? 'on' : 'off' }} · Representation {{ $c->representation_enabled ? 'on ('.$c->representation_days.' days)' : 'off' }}</td>
            <td>{{ $c->apars_count }}</td>
            <td><span class="badge {{ $c->isActive() ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $c->status->label() }}</span></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.cycles.edit', $c) }}">Open</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center small-muted py-4">No cycles yet. Create one, set it Active and initiate APARs.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
@endsection
