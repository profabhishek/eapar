<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>APAR {{ $apar->cycle->name }} – {{ $apar->employee->name }}</title>
<style>
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; color: #111; }
    h1 { font-size: 15pt; margin: 0 0 2pt; }
    h2 { font-size: 11.5pt; background: #e8edf5; padding: 4pt 6pt; margin: 14pt 0 6pt; }
    table { width: 100%; border-collapse: collapse; }
    td, th { border: 1px solid #999; padding: 4pt 6pt; vertical-align: top; text-align: left; }
    th { background: #f3f4f6; }
    .meta td { border: none; padding: 2pt 0; }
    .label { font-weight: bold; }
    .pre { white-space: pre-wrap; }
    .head { border-bottom: 2px solid #14213d; padding-bottom: 6pt; margin-bottom: 8pt; }
    .foot { position: fixed; bottom: -10pt; left: 0; right: 0; font-size: 8pt; color: #555; text-align: center; }
    .conf { color: #9a3412; font-weight: bold; font-size: 9pt; }
</style>
</head>
<body>
@php
    $fmtField = function ($field, $values) {
        $v = $values[$field['key']] ?? null;
        if (is_array($v)) { return implode(', ', $v); }
        if ($v === null || $v === '') { return '—'; }
        if ($field['type'] === 'date') { return \Carbon\Carbon::parse($v)->format('d M Y'); }
        return $v;
    };
    $ro = $apar->reporting_data ?? [];
    $rvo = $apar->reviewing_data ?? [];
@endphp
<div class="foot">ICCR e-APAR · Reference {{ $apar->reference }} · Generated {{ now()->format('d M Y H:i') }} IST · CONFIDENTIAL</div>

<div class="head">
    <div class="conf">CONFIDENTIAL</div>
    <h1>Annual Performance Assessment Report {{ $apar->cycle->name }}</h1>
    <div>{{ config('app.organisation') }}</div>
</div>

<table class="meta">
    <tr><td class="label" width="30%">Name</td><td>{{ $apar->employee->name }}</td></tr>
    <tr><td class="label">Employee code</td><td>{{ $apar->employee->employee_code }}</td></tr>
    <tr><td class="label">Designation</td><td>{{ $apar->employee_designation }}</td></tr>
    <tr><td class="label">Office</td><td>{{ $apar->employee_office }}</td></tr>
    <tr><td class="label">Period</td><td>{{ $apar->cycle->period_from->format('d M Y') }} to {{ $apar->cycle->period_to->format('d M Y') }}</td></tr>
    <tr><td class="label">Form</td><td>{{ $apar->form_snapshot['template_name'] }} (version {{ $apar->form_snapshot['version'] }})</td></tr>
    <tr><td class="label">Reporting Officer</td><td>{{ $apar->reportingOfficer?->name }}{{ $apar->reportingOfficer?->designation ? ', '.$apar->reportingOfficer->designation->name : '' }}</td></tr>
    @if($apar->reviewingOfficer)<tr><td class="label">Reviewing Officer</td><td>{{ $apar->reviewingOfficer->name }}{{ $apar->reviewingOfficer->designation ? ', '.$apar->reviewingOfficer->designation->name : '' }}</td></tr>@endif
</table>

<h2>Part 1 · Self-appraisal (submitted {{ $apar->self_submitted_at?->format('d M Y') }})</h2>
<table>
@foreach($apar->fieldsFor('employee') as $f)
    @if($f['type'] === 'heading')
        <tr><th colspan="2">{{ $f['label'] }}</th></tr>
    @else
        <tr><td class="label" width="38%">{{ $f['label'] }}</td><td class="pre">{{ $fmtField($f, $apar->employee_data ?? []) }}</td></tr>
    @endif
@endforeach
</table>

<h2>Part 2 · Assessment by Reporting Officer (submitted {{ $apar->reporting_submitted_at?->format('d M Y') }})</h2>
<table>
    <tr><th>Parameter</th><th width="14%">RO</th>@if($apar->reviewing_submitted_at)<th width="14%">RVO</th>@endif</tr>
    @foreach($apar->grading() as $s)
        <tr><th colspan="{{ $apar->reviewing_submitted_at ? 3 : 2 }}">{{ $s['name'] }} ({{ $s['weight'] }}%)</th></tr>
        @foreach($s['parameters'] as $p)
            <tr><td>{{ $p['name'] }}</td><td>{{ $apar->reporting_grades[(string) $p['id']] ?? '—' }}</td>@if($apar->reviewing_submitted_at)<td>{{ $apar->reviewing_grades[(string) $p['id']] ?? '—' }}</td>@endif</tr>
        @endforeach
    @endforeach
    <tr><th>Overall (weighted)</th><th>{{ $apar->reporting_score }}</th>@if($apar->reviewing_submitted_at)<th>{{ $apar->reviewing_score }}</th>@endif</tr>
</table>
<table style="margin-top:6pt">
    @foreach($apar->fieldsFor('reporting') as $f)
        @if($f['type'] !== 'heading')<tr><td class="label" width="38%">{{ $f['label'] }}</td><td class="pre">{{ $fmtField($f, $ro['custom'] ?? []) }}</td></tr>@endif
    @endforeach
    <tr><td class="label" width="38%">Integrity</td><td>{{ ['beyond_doubt' => 'Beyond doubt', 'doubtful' => 'Doubtful'][$ro['integrity'] ?? ''] ?? '—' }}</td></tr>
    @if(! empty($ro['integrity_note']))<tr><td class="label">Integrity details</td><td class="pre">{{ $ro['integrity_note'] }}</td></tr>@endif
    <tr><td class="label">Fitness for promotion</td><td>{{ ['fit' => 'Fit', 'not_yet_fit' => 'Not yet fit', 'not_applicable' => 'Not applicable'][$ro['fitness'] ?? ''] ?? '—' }}</td></tr>
    <tr><td class="label">Pen picture</td><td class="pre">{{ $ro['pen_picture'] ?? '—' }}</td></tr>
</table>

@if($apar->reviewing_submitted_at)
<h2>Part 3 · Review by Reviewing Officer (submitted {{ $apar->reviewing_submitted_at->format('d M Y') }})</h2>
<table>
    <tr><td class="label" width="38%">Agrees with Reporting Officer</td><td>{{ ($rvo['agree'] ?? null) === 'yes' ? 'Yes' : 'No – grades modified' }}</td></tr>
    @foreach($apar->fieldsFor('reviewing') as $f)
        @if($f['type'] !== 'heading')<tr><td class="label">{{ $f['label'] }}</td><td class="pre">{{ $fmtField($f, $rvo['custom'] ?? []) }}</td></tr>@endif
    @endforeach
    <tr><td class="label">Remarks</td><td class="pre">{{ $rvo['remarks'] ?? '—' }}</td></tr>
</table>
@endif

<h2>Part 4 · Acceptance, disclosure and final grade</h2>
<table>
    <tr><td class="label" width="38%">Accepted by Administration</td><td>{{ $apar->accepted_at?->format('d M Y') }}</td></tr>
    <tr><td class="label">Disclosed to employee</td><td>{{ $apar->disclosed_at?->format('d M Y') }}</td></tr>
    @if($apar->representation)
        <tr><td class="label">Representation</td><td class="pre">{{ $apar->representation->representation }}</td></tr>
        <tr><td class="label">Decision ({{ ucfirst($apar->representation->status) }})</td><td class="pre">{{ $apar->representation->decision }}</td></tr>
    @endif
    <tr><td class="label">FINAL SCORE / GRADE</td><td><strong>{{ $apar->final_score }} · {{ $apar->final_grade }}</strong></td></tr>
    <tr><td class="label">Finalised on</td><td>{{ $apar->finalised_at?->format('d M Y H:i') }}</td></tr>
</table>
<p style="font-size:8.5pt;color:#555;margin-top:10pt">This document was generated by the ICCR e-APAR system. Its authenticity can be verified by the Super Admin using the archived SHA-256 fingerprint. Electronic workflow approvals are recorded in the audit trail.</p>
</body>
</html>
