@extends('layouts.app')
@section('title', 'Archive')
@section('content')
<h1 class="h3 mb-3">Year-wise APAR archive</h1>
<form method="GET" class="card mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-md-3"><label class="form-label small" for="cycle">Cycle</label>
        <select class="form-select form-select-sm" id="cycle" name="cycle"><option value="">All</option>@foreach($cycles as $c)<option value="{{ $c->id }}" @selected((string) ($filters['cycle'] ?? '') === (string) $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label small" for="q">Name or employee code</label><input class="form-control form-control-sm" id="q" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="100"></div>
    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100" type="submit">Search</button></div>
</div></form>
<div class="card"><div class="table-responsive">
<table class="table mb-0">
    <thead><tr><th>Cycle</th><th>Employee</th><th>Designation</th><th>Final grade</th><th>Finalised</th><th>SHA-256</th><th></th></tr></thead>
    <tbody>
    @forelse($list as $a)
        <tr>
            <td>{{ $a->cycle->name }}</td>
            <td><strong>{{ $a->employee->name }}</strong><div class="small-muted">{{ $a->employee->employee_code }}</div></td>
            <td class="small">{{ $a->employee_designation }}</td>
            <td>{{ $a->final_score }} · {{ $a->final_grade }}</td>
            <td class="small">{{ $a->finalised_at?->format('d M Y') }}</td>
            <td class="small text-break"><code>{{ \Illuminate\Support\Str::limit($a->pdf_sha256, 16, '…') }}</code></td>
            <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-secondary" href="{{ route('apars.show', $a) }}">View</a>
                <a class="btn btn-sm btn-outline-dark" href="{{ route('apars.pdf', $a) }}"><i class="bi bi-file-earmark-pdf"></i> PDF</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="text-center small-muted py-4">No finalised APARs yet.</td></tr>
    @endforelse
    </tbody>
</table>
</div></div>
<div class="mt-3">{{ $list->links() }}</div>
@endsection
