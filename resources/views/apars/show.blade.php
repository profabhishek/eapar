@extends('layouts.app')
@section('title', 'APAR '.$apar->cycle->name.' – '.$apar->employee->name)
@php
    $me = auth()->user();
    $isEmployee = $apar->employee_id === $me->id;
    $actsAsAdmin = $me->isAdmin() && ! $isEmployee;
    $isRo = $apar->reporting_officer_id === $me->id;
    $isRvo = $apar->reviewing_officer_id === $me->id;
    $pending = $apar->pendingTransfer;
    $canEditSelf = $isEmployee && $apar->stage === \App\Enums\AparStage::SelfAppraisal && $apar->cycle->isActive();
    $canEditRo = $isRo && $apar->stage === \App\Enums\AparStage::Reporting && ! $pending;
    $canEditRvo = $isRvo && $apar->stage === \App\Enums\AparStage::Reviewing && ! $pending;
    $canTransfer = (($isRo && $apar->stage === \App\Enums\AparStage::Reporting) || ($isRvo && $apar->stage === \App\Enums\AparStage::Reviewing)) && ! $pending;
    $ro = $apar->reporting_data ?? [];
    $rvo = $apar->reviewing_data ?? [];
    $returnedToMe = $apar->return_remark && (($canEditSelf) || ($canEditRo) || ($canEditRvo));
@endphp
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <div class="small-muted">APAR {{ $apar->cycle->name }} · Period {{ $apar->cycle->period_from->format('d M Y') }} – {{ $apar->cycle->period_to->format('d M Y') }} · Form: {{ $apar->form_snapshot['template_name'] }} (v{{ $apar->form_snapshot['version'] }})</div>
        <h1 class="h3 mb-0">{{ $apar->employee->name }}</h1>
        <div class="small-muted">{{ $apar->employee_designation }} · {{ $apar->employee_office }} · {{ $apar->employee->employee_code }}</div>
    </div>
    <div class="text-end">
        <span class="badge fs-6 {{ $apar->stage->badgeClass() }}">{{ $apar->stage->label() }}</span>
        @if($apar->dueDate())<div class="small mt-1 {{ $apar->isOverdue() ? 'text-danger fw-semibold' : 'small-muted' }}">Due {{ $apar->dueDate()->format('d M Y') }}{{ $apar->isOverdue() ? ' (overdue)' : '' }}</div>@endif
        @if($me->isSuperAdmin() && ! $isEmployee && in_array($apar->stage, [\App\Enums\AparStage::SelfAppraisal, \App\Enums\AparStage::Reporting, \App\Enums\AparStage::Reviewing], true))
            <a class="btn btn-sm btn-outline-dark mt-2" href="{{ route('super.reassign.edit', $apar) }}"><i class="bi bi-arrow-left-right"></i> Reassign officers</a>
        @endif
    </div>
</div>

<div class="card mb-4"><div class="card-body">
    <div class="stage-track">
        @foreach(\App\Enums\AparStage::cases() as $s)
            @php($cls = $s->step() < $apar->stage->step() ? 'done' : ($s === $apar->stage ? 'current' : ''))
            <div class="step {{ $cls }}"><div class="bar"></div><div class="label">{{ $s->label() }}</div></div>
        @endforeach
    </div>
</div></div>

@if($returnedToMe)
    <div class="alert alert-warning"><strong>Returned to you with this remark:</strong><div class="pre-wrap mt-1">{{ $apar->return_remark }}</div></div>
@endif
@if($pending && ($isRo || $isRvo || $actsAsAdmin))
    <div class="alert alert-info">
        Transfer to <strong>{{ $pending->toUser->name }}</strong> as {{ $pending->roleLabel() }} is waiting for their acceptance. Reason: “{{ $pending->reason }}”.
        @if($pending->from_user_id === $me->id)
            <form method="POST" action="{{ route('transfers.cancel', $pending) }}" class="d-inline">@csrf
                <button class="btn btn-sm btn-outline-secondary ms-2" type="submit" data-confirm="Cancel this transfer request?">Cancel request</button></form>
        @endif
    </div>
@endif
@if($pending && $pending->to_user_id === $me->id)
    <div class="alert alert-primary">{{ $pending->fromUser->name }} has asked you to take this APAR as {{ $pending->roleLabel() }}. You can see only the self-appraisal until you accept. Accept or decline from your <a href="{{ route('dashboard') }}">dashboard</a>.</div>
@endif

{{-- ===================================================== PART 1: SELF-APPRAISAL ===================================================== --}}
<div class="card mb-4">
    <div class="card-header"><strong>Part 1 · Self-appraisal by employee</strong>
        @if($apar->self_submitted_at)<span class="small-muted ms-2">Submitted {{ $apar->self_submitted_at->format('d M Y H:i') }}</span>@endif
    </div>
    <div class="card-body">
    @if($canEditSelf)
        <form method="POST" action="{{ route('apars.self', $apar) }}" novalidate>
            @csrf
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="reporting_officer_id">Reporting Officer <span class="text-danger">*</span></label>
                    <select class="form-select @error('reporting_officer_id') is-invalid @enderror" id="reporting_officer_id" name="reporting_officer_id">
                        <option value="">— Select officer —</option>
                        @foreach($officers as $o)
                            <option value="{{ $o->id }}" @selected((string) old('reporting_officer_id', $apar->reporting_officer_id) === (string) $o->id)>{{ $o->displayName() }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">The officer you reported to for the period. Only officers senior to you are listed.</div>
                </div>
                @if($apar->cycle->reviewing_enabled)
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="reviewing_officer_id">Reviewing Officer <span class="text-danger">*</span></label>
                    <select class="form-select @error('reviewing_officer_id') is-invalid @enderror" id="reviewing_officer_id" name="reviewing_officer_id">
                        <option value="">— Select officer —</option>
                        @foreach($officers as $o)
                            <option value="{{ $o->id }}" @selected((string) old('reviewing_officer_id', $apar->reviewing_officer_id) === (string) $o->id)>{{ $o->displayName() }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Must be different from, and not junior to, the Reporting Officer.</div>
                </div>
                @endif
            </div>
            @include('apars.partials.fields', ['fields' => $apar->fieldsFor('employee'), 'values' => $apar->employee_data, 'editable' => true, 'prefix' => 'emp'])
            <div class="sealed rounded p-3 mb-3 small"><i class="bi bi-lock"></i> After you submit, grades and remarks by your officers stay hidden from you until the Administration Section accepts the APAR.</div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit" name="action" value="submit" data-confirm="Submit your self-appraisal to the Reporting Officer? You cannot change it after this unless it is returned to you.">Submit to Reporting Officer</button>
                <button class="btn btn-outline-secondary" type="submit" name="action" value="draft">Save draft</button>
            </div>
        </form>
    @else
        <div class="row mb-3">
            <div class="col-md-6"><div class="fw-semibold">Reporting Officer</div>{{ $apar->reportingOfficer?->displayName() ?? 'Not selected' }}</div>
            @if($apar->cycle->reviewing_enabled)<div class="col-md-6"><div class="fw-semibold">Reviewing Officer</div>{{ $apar->reviewingOfficer?->displayName() ?? 'Not selected' }}</div>@endif
        </div>
        @if($isEmployee || $apar->stage !== \App\Enums\AparStage::SelfAppraisal || $actsAsAdmin)
            @include('apars.partials.fields', ['fields' => $apar->fieldsFor('employee'), 'values' => $apar->employee_data, 'editable' => false, 'prefix' => 'emp'])
        @endif
    @endif
    </div>
</div>

{{-- ===================================================== TRANSFER ===================================================== --}}
@if($canTransfer)
<div class="card mb-4">
    <div class="card-header"><strong>Not your {{ $isRo && $apar->stage === \App\Enums\AparStage::Reporting ? 'reportee' : 'reviewee' }}?</strong></div>
    <div class="card-body">
        <p class="small-muted">Send this APAR to the correct officer. It stays with you until that officer accepts.</p>
        <form method="POST" action="{{ route('apars.transfer', $apar) }}" class="row g-2" novalidate>
            @csrf
            <div class="col-md-5">
                <label class="form-label" for="to_user_id">Transfer to</label>
                <select class="form-select" id="to_user_id" name="to_user_id" required>
                    <option value="">— Select officer —</option>
                    @foreach($officers as $o)
                        @continue($o->id === $me->id)
                        <option value="{{ $o->id }}" @selected((string) old('to_user_id') === (string) $o->id)>{{ $o->displayName() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="reason">Reason</label>
                <input class="form-control" id="reason" name="reason" value="{{ old('reason') }}" minlength="10" maxlength="500" required placeholder="e.g. Employee did not report to me in this period">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button class="btn btn-outline-primary w-100" type="submit" data-confirm="Send the transfer request?">Request transfer</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- ===================================================== PART 2: REPORTING OFFICER ===================================================== --}}
@if($canEditRo)
<div class="card mb-4 border-primary">
    <div class="card-header bg-primary-subtle"><strong>Part 2 · Assessment by Reporting Officer</strong></div>
    <div class="card-body">
        <div class="sealed rounded p-3 mb-3 small"><i class="bi bi-lock"></i> Sealed: the employee cannot see your grades or remarks until the APAR is accepted by Administration.</div>
        <form method="POST" action="{{ route('apars.reporting', $apar) }}" novalidate data-grade-form>
            @csrf
            @include('apars.partials.grades', ['grading' => $apar->grading(), 'values' => $apar->reporting_grades, 'editable' => true, 'label' => 'Grade'])
            @include('apars.partials.fields', ['fields' => $apar->fieldsFor('reporting'), 'values' => $ro['custom'] ?? [], 'editable' => true, 'prefix' => 'ro'])
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="integrity">Integrity <span class="text-danger">*</span></label>
                    <select class="form-select @error('integrity') is-invalid @enderror" id="integrity" name="integrity" data-toggle-target="#integrity-note-wrap" data-toggle-value="doubtful">
                        <option value="">— Select —</option>
                        <option value="beyond_doubt" @selected(old('integrity', $ro['integrity'] ?? null) === 'beyond_doubt')>Beyond doubt</option>
                        <option value="doubtful" @selected(old('integrity', $ro['integrity'] ?? null) === 'doubtful')>Doubtful</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold" for="fitness">Fitness for promotion <span class="text-danger">*</span></label>
                    <select class="form-select @error('fitness') is-invalid @enderror" id="fitness" name="fitness">
                        <option value="">— Select —</option>
                        @foreach(['fit' => 'Fit', 'not_yet_fit' => 'Not yet fit', 'not_applicable' => 'Not applicable'] as $k => $l)
                            <option value="{{ $k }}" @selected(old('fitness', $ro['fitness'] ?? null) === $k)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12" id="integrity-note-wrap">
                    <label class="form-label fw-semibold" for="integrity_note">Integrity details (required if doubtful)</label>
                    <textarea class="form-control" id="integrity_note" name="integrity_note" rows="2" maxlength="1000">{{ old('integrity_note', $ro['integrity_note'] ?? '') }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold" for="pen_picture">Pen picture (max 150 words) <span class="text-danger">*</span></label>
                    <textarea class="form-control @error('pen_picture') is-invalid @enderror" id="pen_picture" name="pen_picture" rows="4" maxlength="1500">{{ old('pen_picture', $ro['pen_picture'] ?? '') }}</textarea>
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <button class="btn btn-primary" type="submit" name="action" value="submit" data-confirm="Submit your assessment? You cannot change it after this.">Submit assessment</button>
                <button class="btn btn-outline-secondary" type="submit" name="action" value="draft">Save draft</button>
            </div>
        </form>
        <hr>
        <form method="POST" action="{{ route('apars.return', $apar) }}" class="row g-2" novalidate>
            @csrf
            <div class="col-md-9"><label class="form-label" for="remark-ro">Return to employee for correction</label>
                <input class="form-control" id="remark-ro" name="remark" minlength="10" maxlength="1000" required placeholder="What should the employee correct?"></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-outline-warning w-100" type="submit" data-confirm="Return the self-appraisal to the employee?">Return to employee</button></div>
        </form>
    </div>
</div>
@elseif($apar->reporting_submitted_at && Gate::allows('viewReporting', $apar))
<div class="card mb-4">
    <div class="card-header"><strong>Part 2 · Assessment by Reporting Officer</strong> <span class="small-muted ms-2">{{ $apar->reportingOfficer?->name }} · submitted {{ $apar->reporting_submitted_at->format('d M Y H:i') }}</span></div>
    <div class="card-body">
        @include('apars.partials.grades', ['grading' => $apar->grading(), 'values' => $apar->reporting_grades, 'editable' => false, 'label' => 'Grade'])
        <p><strong>Overall (RO):</strong> {{ $apar->reporting_score }}</p>
        @include('apars.partials.fields', ['fields' => $apar->fieldsFor('reporting'), 'values' => $ro['custom'] ?? [], 'editable' => false, 'prefix' => 'ro'])
        <div class="row">
            <div class="col-md-4 mb-2"><div class="fw-semibold">Integrity</div>{{ ['beyond_doubt' => 'Beyond doubt', 'doubtful' => 'Doubtful'][$ro['integrity'] ?? ''] ?? '—' }}</div>
            <div class="col-md-4 mb-2"><div class="fw-semibold">Fitness for promotion</div>{{ ['fit' => 'Fit', 'not_yet_fit' => 'Not yet fit', 'not_applicable' => 'Not applicable'][$ro['fitness'] ?? ''] ?? '—' }}</div>
            @if(! empty($ro['integrity_note']))<div class="col-12 mb-2"><div class="fw-semibold">Integrity details</div><div class="pre-wrap">{{ $ro['integrity_note'] }}</div></div>@endif
            <div class="col-12"><div class="fw-semibold">Pen picture</div><div class="pre-wrap">{{ $ro['pen_picture'] ?? '—' }}</div></div>
        </div>
    </div>
</div>
@elseif($isEmployee && ! $apar->stage->isDisclosedToEmployee() && $apar->stage !== \App\Enums\AparStage::SelfAppraisal)
<div class="card mb-4 sealed"><div class="card-body"><i class="bi bi-lock"></i> <strong>Sealed.</strong> Officer grades and remarks will be shown here after the APAR is accepted by the Administration Section.</div></div>
@endif

{{-- ===================================================== PART 3: REVIEWING OFFICER ===================================================== --}}
@if($canEditRvo)
<div class="card mb-4 border-primary">
    <div class="card-header bg-primary-subtle"><strong>Part 3 · Review by Reviewing Officer</strong></div>
    <div class="card-body">
        <form method="POST" action="{{ route('apars.reviewing', $apar) }}" novalidate data-grade-form>
            @csrf
            @php($agree = old('agree', $rvo['agree'] ?? null))
            <fieldset class="mb-3">
                <legend class="form-label fs-6 fw-semibold">Do you agree with the Reporting Officer’s grades? <span class="text-danger">*</span></legend>
                <div class="form-check"><input class="form-check-input" type="radio" name="agree" id="agree-yes" value="yes" @checked($agree === 'yes') data-toggle-target="#rvo-grades" data-toggle-value="no"><label class="form-check-label" for="agree-yes">Yes, I agree</label></div>
                <div class="form-check"><input class="form-check-input" type="radio" name="agree" id="agree-no" value="no" @checked($agree === 'no') data-toggle-target="#rvo-grades" data-toggle-value="no"><label class="form-check-label" for="agree-no">No, I will give my own grades (reason required in remarks)</label></div>
            </fieldset>
            <div id="rvo-grades">
                @include('apars.partials.grades', ['grading' => $apar->grading(), 'values' => $apar->reviewing_grades ?? $apar->reporting_grades, 'editable' => true, 'label' => 'My grade', 'compare' => $apar->reporting_grades, 'compareLabel' => 'RO grade'])
            </div>
            <p><strong>RO overall:</strong> {{ $apar->reporting_score }}</p>
            @include('apars.partials.fields', ['fields' => $apar->fieldsFor('reviewing'), 'values' => $rvo['custom'] ?? [], 'editable' => true, 'prefix' => 'rvo'])
            <div class="mb-3">
                <label class="form-label fw-semibold" for="remarks">Remarks of Reviewing Officer <span class="text-danger">*</span></label>
                <textarea class="form-control @error('remarks') is-invalid @enderror" id="remarks" name="remarks" rows="4" maxlength="2000">{{ old('remarks', $rvo['remarks'] ?? '') }}</textarea>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-primary" type="submit" name="action" value="submit" data-confirm="Submit your review to the Administration Section?">Submit review</button>
                <button class="btn btn-outline-secondary" type="submit" name="action" value="draft">Save draft</button>
            </div>
        </form>
        <hr>
        <form method="POST" action="{{ route('apars.return', $apar) }}" class="row g-2" novalidate>
            @csrf
            <div class="col-md-9"><label class="form-label" for="remark-rvo">Return to Reporting Officer</label>
                <input class="form-control" id="remark-rvo" name="remark" minlength="10" maxlength="1000" required></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-outline-warning w-100" type="submit" data-confirm="Return the APAR to the Reporting Officer?">Return to RO</button></div>
        </form>
    </div>
</div>
@elseif($apar->reviewing_submitted_at && Gate::allows('viewReviewing', $apar))
<div class="card mb-4">
    <div class="card-header"><strong>Part 3 · Review by Reviewing Officer</strong> <span class="small-muted ms-2">{{ $apar->reviewingOfficer?->name }} · submitted {{ $apar->reviewing_submitted_at->format('d M Y H:i') }}</span></div>
    <div class="card-body">
        <p><strong>Agrees with Reporting Officer:</strong> {{ ($rvo['agree'] ?? null) === 'yes' ? 'Yes' : 'No – grades modified' }}</p>
        @if(($rvo['agree'] ?? null) === 'no')
            @include('apars.partials.grades', ['grading' => $apar->grading(), 'values' => $apar->reviewing_grades, 'editable' => false, 'label' => 'RVO grade', 'compare' => $apar->reporting_grades, 'compareLabel' => 'RO grade'])
        @endif
        <p><strong>Overall (RVO):</strong> {{ $apar->reviewing_score }}</p>
        @include('apars.partials.fields', ['fields' => $apar->fieldsFor('reviewing'), 'values' => $rvo['custom'] ?? [], 'editable' => false, 'prefix' => 'rvo'])
        <div class="fw-semibold">Remarks</div><div class="pre-wrap">{{ $rvo['remarks'] ?? '—' }}</div>
    </div>
</div>
@endif

{{-- ===================================================== ADMINISTRATION ===================================================== --}}
@if($actsAsAdmin && $apar->stage === \App\Enums\AparStage::AdminReview)
<div class="card mb-4 border-info">
    <div class="card-header bg-info-subtle"><strong>Administration · acceptance</strong></div>
    <div class="card-body">
        @php($g = $apar->reviewing_submitted_at ? $apar->reviewing_grades : $apar->reporting_grades)
        @php($score = \App\Services\Grading::isComplete($apar->grading(), $g) ? \App\Services\Grading::overall($apar->grading(), $g) : null)
        <p>Final score on acceptance: <strong>{{ $score ?? 'incomplete' }}</strong> @if($score)({{ \App\Services\Grading::band($apar->form_snapshot['bands'], $score) }})@endif</p>
        <p class="small-muted">On acceptance the grades are disclosed to the employee{{ $apar->cycle->representation_enabled ? ', who has '.$apar->cycle->representation_days.' days for a representation' : ' and the APAR becomes final' }}.</p>
        <form method="POST" action="{{ route('admin.apars.accept', $apar) }}" class="mb-3">@csrf
            <button class="btn btn-success" type="submit" data-confirm="Accept this APAR and disclose it to the employee?">Accept and disclose</button>
        </form>
        <form method="POST" action="{{ route('admin.apars.return', $apar) }}" class="row g-2" novalidate>
            @csrf
            <div class="col-md-3"><label class="form-label" for="to">Return to</label>
                <select class="form-select" id="to" name="to" required>
                    <option value="reporting">Reporting Officer</option>
                    @if($apar->reviewing_officer_id && $apar->cycle->reviewing_enabled)<option value="reviewing">Reviewing Officer</option>@endif
                </select></div>
            <div class="col-md-6"><label class="form-label" for="remark-admin">Remark</label><input class="form-control" id="remark-admin" name="remark" minlength="10" maxlength="1000" required></div>
            <div class="col-md-3 d-flex align-items-end"><button class="btn btn-outline-warning w-100" type="submit" data-confirm="Return this APAR?">Return</button></div>
        </form>
    </div>
</div>
@endif

{{-- ===================================================== FINAL GRADE / DISCLOSURE ===================================================== --}}
@if($apar->final_score && Gate::allows('viewFinal', $apar))
<div class="card mb-4 border-success">
    <div class="card-header bg-success-subtle"><strong>Final grade</strong>
        @if($apar->disclosed_at)<span class="small-muted ms-2">Disclosed {{ $apar->disclosed_at->format('d M Y') }}</span>@endif</div>
    <div class="card-body">
        <p class="fs-4 mb-1"><strong>{{ $apar->final_score }}</strong> · {{ $apar->final_grade }}</p>
        @if($apar->representation)
            <hr>
            <div class="fw-semibold">Representation by employee ({{ $apar->representation->submitted_at->format('d M Y') }})</div>
            <div class="pre-wrap mb-2">{{ $apar->representation->representation }}</div>
            @if($apar->representation->decided_at)
                <div class="fw-semibold">Decision: {{ ucfirst($apar->representation->status) }} ({{ $apar->representation->decided_at->format('d M Y') }})</div>
                <div class="pre-wrap">{{ $apar->representation->decision }}</div>
            @endif
        @endif

        @if($isEmployee && $apar->stage === \App\Enums\AparStage::Disclosed)
            <hr>
            <p>You may accept the APAR now, or submit a representation by <strong>{{ $apar->representation_due?->format('d M Y') }}</strong>. If you do nothing it becomes final after that date.</p>
            <form method="POST" action="{{ route('apars.accept', $apar) }}" class="mb-3">@csrf
                <button class="btn btn-success" type="submit" data-confirm="Accept your APAR? It will become final and you cannot submit a representation afterwards.">Accept APAR</button>
            </form>
            <form method="POST" action="{{ route('apars.representation', $apar) }}" novalidate>@csrf
                <label class="form-label fw-semibold" for="representation">Representation to the competent authority</label>
                <textarea class="form-control mb-2" id="representation" name="representation" rows="5" minlength="20" maxlength="5000" required>{{ old('representation') }}</textarea>
                <button class="btn btn-outline-primary" type="submit" data-confirm="Submit your representation?">Submit representation</button>
            </form>
        @endif

        @if($actsAsAdmin && $apar->stage === \App\Enums\AparStage::Representation)
            <hr>
            <form method="POST" action="{{ route('admin.apars.decide', $apar) }}" class="row g-2" novalidate>@csrf
                <div class="col-md-3"><label class="form-label" for="outcome">Outcome</label>
                    <select class="form-select" id="outcome" name="outcome" required data-toggle-target="#revised-wrap" data-toggle-value="modified">
                        <option value="upheld" @selected(old('outcome') === 'upheld')>Grade upheld</option>
                        <option value="modified" @selected(old('outcome') === 'modified')>Grade modified</option>
                    </select></div>
                <div class="col-md-3" id="revised-wrap"><label class="form-label" for="revised_score">Revised overall score (1–10)</label>
                    <input class="form-control" id="revised_score" type="number" name="revised_score" min="1" max="10" step="0.01" value="{{ old('revised_score') }}"></div>
                <div class="col-12"><label class="form-label" for="decision">Decision of the competent authority</label>
                    <textarea class="form-control" id="decision" name="decision" rows="3" minlength="10" maxlength="5000" required>{{ old('decision') }}</textarea></div>
                <div class="col-12"><button class="btn btn-primary" type="submit" data-confirm="Record the decision and finalise the APAR?">Record decision and finalise</button></div>
            </form>
        @endif

        @can('downloadPdf', $apar)
            <hr>
            <a class="btn btn-outline-dark" href="{{ route('apars.pdf', $apar) }}"><i class="bi bi-file-earmark-pdf"></i> Download final APAR (PDF)</a>
            <span class="small-muted ms-2">Reference {{ $apar->reference }}</span>
        @endcan
    </div>
</div>
@endif

{{-- ===================================================== HISTORY ===================================================== --}}
@if(($actsAsAdmin || $isRo || $isRvo) && $apar->transfers->isNotEmpty())
<div class="card mb-4">
    <div class="card-header"><strong>Transfer history</strong></div>
    <div class="table-responsive"><table class="table mb-0 small">
        <thead><tr><th>Date</th><th>Role</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th>Reply</th></tr></thead>
        <tbody>
        @foreach($apar->transfers as $t)
            <tr><td>{{ $t->created_at->format('d M Y H:i') }}</td><td>{{ $t->roleLabel() }}</td><td>{{ $t->fromUser->name }}</td><td>{{ $t->toUser->name }}</td><td>{{ $t->reason }}</td><td>{{ $t->status->label() }}</td><td>{{ $t->response_remark }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
</div>
@endif
@endsection
@push('scripts')
<script src="{{ asset('js/apar-form.js') }}"></script>
@endpush
