@extends('layouts.app')
@section('title', 'Reassign officers')
@php($roLocked = ! in_array($apar->stage, [\App\Enums\AparStage::SelfAppraisal, \App\Enums\AparStage::Reporting], true))
@php($rvoLocked = ! in_array($apar->stage, [\App\Enums\AparStage::SelfAppraisal, \App\Enums\AparStage::Reporting, \App\Enums\AparStage::Reviewing], true))
@section('content')
<h1 class="h3 mb-1">Reassign officers</h1>
<p class="small-muted">APAR {{ $apar->cycle->name }} of <strong>{{ $apar->employee->name }}</strong> ({{ $apar->employee_designation }}, {{ $apar->employee_office }}) · Stage: {{ $apar->stage->label() }}</p>
@if($apar->pendingTransfer)
    <div class="alert alert-info">A transfer to {{ $apar->pendingTransfer->toUser->name }} is pending. Reassigning cancels it.</div>
@endif
<form method="POST" action="{{ route('super.reassign.update', $apar) }}" class="card col-lg-9" novalidate>
    @csrf @method('PUT')
    <div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label fw-semibold" for="reporting_officer_id">Reporting Officer</label>
            <select class="form-select @error('reporting_officer_id') is-invalid @enderror" id="reporting_officer_id" name="reporting_officer_id" @disabled($roLocked)>
                <option value="">— None —</option>
                @foreach($officers as $o)<option value="{{ $o->id }}" @selected((string) old('reporting_officer_id', $apar->reporting_officer_id) === (string) $o->id)>{{ $o->displayName() }}</option>@endforeach
            </select>
            @if($roLocked)<input type="hidden" name="reporting_officer_id" value="{{ $apar->reporting_officer_id }}"><div class="form-text">RO stage is complete; cannot be changed.</div>@endif
        </div>
        @if($apar->cycle->reviewing_enabled)
        <div class="col-md-6"><label class="form-label fw-semibold" for="reviewing_officer_id">Reviewing Officer</label>
            <select class="form-select @error('reviewing_officer_id') is-invalid @enderror" id="reviewing_officer_id" name="reviewing_officer_id" @disabled($rvoLocked)>
                <option value="">— None —</option>
                @foreach($officers as $o)<option value="{{ $o->id }}" @selected((string) old('reviewing_officer_id', $apar->reviewing_officer_id) === (string) $o->id)>{{ $o->displayName() }}</option>@endforeach
            </select>
            @if($rvoLocked)<input type="hidden" name="reviewing_officer_id" value="{{ $apar->reviewing_officer_id }}">@endif
        </div>
        @endif
        <div class="col-12"><label class="form-label fw-semibold" for="reason">Reason (recorded in audit trail)</label>
            <input class="form-control @error('reason') is-invalid @enderror" id="reason" name="reason" value="{{ old('reason') }}" minlength="10" maxlength="500" required placeholder="e.g. Transfer declined; correct RO confirmed by office order no. …"></div>
        <div class="col-12 small-muted">If the officer whose stage is current is changed, their unsubmitted draft is cleared so the new officer starts afresh. The employee and both officers are informed by email.</div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button class="btn btn-primary" type="submit" data-confirm="Reassign the officers for this APAR now?">Reassign now</button>
        <a class="btn btn-outline-secondary" href="{{ route('super.reassign.index') }}">Cancel</a>
    </div>
</form>
@endsection
