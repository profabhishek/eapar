@extends('layouts.app')
@section('title', $cycle->exists ? 'Cycle '.$cycle->name : 'New cycle')
@php($d = fn ($f) => old($f, $cycle->{$f} instanceof \Carbon\CarbonInterface ? $cycle->{$f}->format('Y-m-d') : $cycle->{$f}))
@section('content')
<h1 class="h3 mb-3">{{ $cycle->exists ? 'APAR cycle '.$cycle->name : 'New APAR cycle' }}</h1>

@if(session('skipped'))
    <div class="alert alert-warning">
        <strong>Not initiated ({{ count(session('skipped')) }}):</strong>
        <ul class="mb-0 small">@foreach(session('skipped') as $s)<li>{{ $s }}</li>@endforeach</ul>
    </div>
@endif

<form method="POST" action="{{ $cycle->exists ? route('admin.cycles.update', $cycle) : route('admin.cycles.store') }}" novalidate>
    @csrf @if($cycle->exists) @method('PUT') @endif
    <div class="card mb-4"><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label fw-semibold" for="name">Cycle (e.g. 2025-26)</label>
            <input class="form-control" id="name" name="name" value="{{ $d('name') }}" maxlength="7" required pattern="\d{4}-\d{2}"></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="period_from">Period from</label>
            <input class="form-control" type="date" id="period_from" name="period_from" value="{{ $d('period_from') }}" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="period_to">Period to</label>
            <input class="form-control" type="date" id="period_to" name="period_to" value="{{ $d('period_to') }}" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                @foreach(\App\Enums\CycleStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(old('status', $cycle->status?->value) === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
            <div class="form-text">Only one cycle can be active.</div></div>
    </div></div>

    <div class="card mb-4"><div class="card-header"><strong>Stages and last dates</strong></div><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label fw-semibold" for="self_appraisal_due">Self-appraisal by</label>
            <input class="form-control" type="date" id="self_appraisal_due" name="self_appraisal_due" value="{{ $d('self_appraisal_due') }}" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="reporting_due">Reporting Officer by</label>
            <input class="form-control" type="date" id="reporting_due" name="reporting_due" value="{{ $d('reporting_due') }}" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="reviewing_due">Reviewing Officer by</label>
            <input class="form-control" type="date" id="reviewing_due" name="reviewing_due" value="{{ $d('reviewing_due') }}" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="admin_due">Administration by</label>
            <input class="form-control" type="date" id="admin_due" name="admin_due" value="{{ $d('admin_due') }}" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="reviewing_enabled">Reviewing Officer stage</label>
            <select class="form-select" id="reviewing_enabled" name="reviewing_enabled">
                <option value="1" @selected((string) old('reviewing_enabled', (int) $cycle->reviewing_enabled) === '1')>On</option>
                <option value="0" @selected((string) old('reviewing_enabled', (int) $cycle->reviewing_enabled) === '0')>Off</option>
            </select></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="representation_enabled">Disclosure &amp; representation</label>
            <select class="form-select" id="representation_enabled" name="representation_enabled">
                <option value="1" @selected((string) old('representation_enabled', (int) $cycle->representation_enabled) === '1')>On</option>
                <option value="0" @selected((string) old('representation_enabled', (int) $cycle->representation_enabled) === '0')>Off (final on acceptance)</option>
            </select></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="representation_days">Representation window (days)</label>
            <input class="form-control" type="number" id="representation_days" name="representation_days" min="1" max="90" value="{{ $d('representation_days') }}" required></div>
        <div class="col-md-3"><label class="form-label fw-semibold" for="reminder_days">Reminder emails (days before due)</label>
            <input class="form-control" id="reminder_days" name="reminder_days" value="{{ $d('reminder_days') }}" maxlength="30" required>
            <div class="form-text">e.g. 7,2. Overdue items get a daily reminder.</div></div>
    </div></div>
    <button class="btn btn-primary" type="submit">Save cycle</button>
    <a class="btn btn-outline-secondary" href="{{ route('admin.cycles.index') }}">Back</a>
</form>

@if($cycle->exists)
<div class="card mt-4 border-primary">
    <div class="card-header"><strong>Initiate APARs</strong></div>
    <div class="card-body">
        @if(! $cycle->isActive())
            <p class="mb-0 small-muted">Set the cycle to Active to initiate APARs.</p>
        @else
            <p class="small-muted">Creates an APAR (at the self-appraisal stage) for each active employee who does not have one in this cycle yet, using the form linked to their designation. Each employee gets an email. Safe to run again for new joinees.</p>
            <form method="POST" action="{{ route('admin.cycles.initiate', $cycle) }}" class="row g-2" novalidate>@csrf
                <div class="col-md-3"><label class="form-label" for="scope">For</label>
                    <select class="form-select" id="scope" name="scope" data-toggle-target="#office-wrap" data-toggle-value="office">
                        <option value="all">All active employees</option><option value="office">One office / Mission</option>
                    </select></div>
                <div class="col-md-5" id="office-wrap"><label class="form-label" for="office_id">Office</label>
                    <select class="form-select" id="office_id" name="office_id">
                        @foreach($offices ?? [] as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
                    </select></div>
                <div class="col-md-4 d-flex align-items-end"><button class="btn btn-primary" type="submit" data-confirm="Initiate APARs now? Emails will be sent to the employees.">Initiate APARs</button></div>
            </form>
        @endif
    </div>
</div>
@endif
@endsection
