@extends('layouts.app')
@section('title', 'My dashboard')
@section('content')
<h1 class="h3 mb-1">Welcome, {{ auth()->user()->name }}</h1>
<p class="small-muted mb-4">{{ auth()->user()->designation?->name }} · {{ auth()->user()->office?->name }} · Employee code {{ auth()->user()->employee_code }}</p>

@if($incoming->isNotEmpty())
<div class="card mb-4 border-primary">
    <div class="card-header bg-primary-subtle"><strong>Transfer requests for you ({{ $incoming->count() }})</strong></div>
    <div class="card-body">
        @foreach($incoming as $t)
            <div class="border rounded p-3 mb-3">
                <div><strong>{{ $t->apar->employee->name }}</strong> · {{ $t->apar->employee_designation }}, {{ $t->apar->employee_office }} · APAR {{ $t->apar->cycle->name }}</div>
                <div class="small-muted mt-1">From {{ $t->fromUser->name }} as {{ $t->roleLabel() }} · Reason: “{{ $t->reason }}” · {{ $t->created_at->format('d M Y H:i') }}</div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('apars.show', $t->apar) }}">View self-appraisal</a>
                    <form method="POST" action="{{ route('transfers.respond', $t) }}">
                        @csrf <input type="hidden" name="response" value="accept">
                        <button class="btn btn-sm btn-success" type="submit" data-confirm="Accept this APAR? It will move to you as {{ $t->roleLabel() }}.">Accept</button>
                    </form>
                    <form method="POST" action="{{ route('transfers.respond', $t) }}" class="d-flex gap-2">
                        @csrf <input type="hidden" name="response" value="decline">
                        <label class="visually-hidden" for="decline-{{ $t->id }}">Reason for declining</label>
                        <input class="form-control form-control-sm" id="decline-{{ $t->id }}" name="response_remark" maxlength="500" minlength="5" required placeholder="Reason for declining">
                        <button class="btn btn-sm btn-outline-danger" type="submit">Decline</button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="row g-4">
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><strong>My APARs</strong></div>
            <div class="card-body">
                @forelse($myApars as $a)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                        <div>
                            <div><strong>{{ $a->cycle->name }}</strong> <span class="badge {{ $a->stage->badgeClass() }}">{{ $a->stage->label() }}</span></div>
                            @if($a->dueDate() && $a->stage === \App\Enums\AparStage::SelfAppraisal)
                                <div class="small {{ $a->isOverdue() ? 'text-danger' : 'small-muted' }}">Self-appraisal due {{ $a->dueDate()->format('d M Y') }}</div>
                            @endif
                        </div>
                        <a class="btn btn-sm btn-primary" href="{{ route('apars.show', $a) }}">{{ $a->stage === \App\Enums\AparStage::SelfAppraisal ? 'Fill / view' : 'View' }}</a>
                    </div>
                @empty
                    <p class="mb-0 small-muted">No APAR has been opened for you yet. The Administration Section opens APARs at the start of each cycle.</p>
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card h-100">
            <div class="card-header"><strong>Pending with me as officer</strong></div>
            <div class="card-body">
                @if($asReporting->isEmpty() && $asReviewing->isEmpty())
                    <p class="mb-0 small-muted">Nothing pending.</p>
                @endif
                @foreach([['Reporting Officer', $asReporting], ['Reviewing Officer', $asReviewing]] as [$label, $rows])
                    @foreach($rows as $a)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                            <div>
                                <div><strong>{{ $a->employee->name }}</strong> · {{ $a->employee_designation }}</div>
                                <div class="small small-muted">As {{ $label }} · {{ $a->employee_office }} · due {{ $a->dueDate()?->format('d M Y') }}
                                    @if($a->isOverdue()) <span class="badge text-bg-danger">Overdue</span> @endif
                                    @if($a->pendingTransfer) <span class="badge text-bg-info">Transfer to {{ $a->pendingTransfer->toUser->name }} pending</span> @endif
                                </div>
                            </div>
                            <a class="btn btn-sm btn-primary" href="{{ route('apars.show', $a) }}">Open</a>
                        </div>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
</div>

@if($outgoing->isNotEmpty())
<div class="card mt-4">
    <div class="card-header"><strong>Transfer requests I sent</strong></div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Employee</th><th>To</th><th>Status</th><th>Reply</th><th></th></tr></thead>
            <tbody>
            @foreach($outgoing as $t)
                <tr>
                    <td>{{ $t->apar->employee->name }}</td>
                    <td>{{ $t->toUser->name }} ({{ $t->roleLabel() }})</td>
                    <td>{{ $t->status->label() }}</td>
                    <td class="small">{{ $t->response_remark }}</td>
                    <td class="text-end">
                        @if($t->status === \App\Enums\TransferStatus::Pending)
                            <form method="POST" action="{{ route('transfers.cancel', $t) }}">@csrf
                                <button class="btn btn-sm btn-outline-secondary" type="submit" data-confirm="Cancel this transfer request?">Cancel</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@if($completedAsOfficer->isNotEmpty())
<div class="card mt-4">
    <div class="card-header"><strong>APARs I have completed as officer</strong></div>
    <div class="table-responsive">
        <table class="table mb-0">
            <thead><tr><th>Employee</th><th>Cycle</th><th>Current stage</th><th></th></tr></thead>
            <tbody>
            @foreach($completedAsOfficer as $a)
                <tr>
                    <td>{{ $a->employee->name }}</td><td>{{ $a->cycle->name }}</td>
                    <td><span class="badge {{ $a->stage->badgeClass() }}">{{ $a->stage->label() }}</span></td>
                    <td class="text-end">@can('view', $a)<a class="btn btn-sm btn-outline-secondary" href="{{ route('apars.show', $a) }}">View</a>@endcan</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection
