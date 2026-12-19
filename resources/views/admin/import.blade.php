@extends('layouts.app')
@section('title', 'Excel upload')
@section('content')
<h1 class="h3 mb-3">Upload employees from Excel</h1>
@if(session('import_errors'))
    <div class="alert alert-danger">
        <strong>Nothing was imported. Fix these {{ count(session('import_errors')) }} problem(s) and upload again:</strong>
        <ul class="mb-0 mt-2 small">@foreach(session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
<div class="row g-4">
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h2 class="h5">1. Download the template</h2>
        <p class="small-muted">The template lists the exact designation and office names currently active. Do not change the column headings.</p>
        <a class="btn btn-outline-primary" href="{{ route('admin.import.template') }}"><i class="bi bi-download"></i> Download template (.xlsx)</a>
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-body">
        <h2 class="h5">2. Upload the filled file</h2>
        <form method="POST" action="{{ route('admin.import.upload') }}" enctype="multipart/form-data" novalidate>@csrf
            <label class="form-label" for="file">Excel file (.xlsx, max 5 MB, up to 5,000 rows)</label>
            <input class="form-control mb-3" type="file" id="file" name="file" accept=".xlsx" required>
            <button class="btn btn-primary" type="submit" data-confirm="Upload and import this file?">Upload and import</button>
        </form>
    </div></div></div>
</div>
<div class="card mt-4"><div class="card-body small">
    <strong>How the upload works</strong>
    <ul class="mb-0">
        <li>Every row is checked first. If any row has a problem, <strong>nothing</strong> is saved and you get the full list of problems.</li>
        <li>New employee codes create new accounts and the employee gets an email to set their password.</li>
        <li>Existing employee codes update name, email, mobile, designation, office and default officers. Roles are never changed by upload.</li>
        <li>Reporting / Reviewing Officer codes can refer to employees already in the portal or in the same file, and must be senior to the employee.</li>
    </ul>
</div></div>
@endsection
